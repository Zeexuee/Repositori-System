<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Decree;
use App\Models\DecreeAttachment;
use App\Models\DecreeHistory;
use App\Models\IncomingMail;
use App\Models\IncomingMailAttachment;
use App\Models\IncomingMailDispositionRecipient;
use App\Models\IncomingMailReturnRecipient;
use App\Models\OutgoingMail;
use App\Models\OutgoingMailAttachment;
use App\Models\OutgoingMailFileHistory;
use App\Models\OutgoingMailReturnRecipient;
use App\Support\DocumentStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    /**
     * Download or stream a secure document from configured storage (local or S3/RustFS).
     *
     * A path is only served when it belongs to a document the user may view.
     * Unknown paths are rejected even for privileged roles, so this endpoint
     * cannot be used as a generic file reader.
     */
    public function download(Request $request): StreamedResponse|Response
    {
        $path = (string) $request->query('path');

        if ($path === '') {
            abort(404, 'Path dokumen tidak valid.');
        }

        $incomingMail = $this->findIncomingMail($path);
        $outgoingMail = $incomingMail === null ? $this->findOutgoingMail($path) : null;
        $decree = ($incomingMail === null && $outgoingMail === null) ? $this->findDecree($path) : null;

        if ($incomingMail !== null) {
            Gate::authorize('view', $incomingMail);
        } elseif ($outgoingMail !== null) {
            Gate::authorize('view', $outgoingMail);
        } elseif ($decree !== null) {
            Gate::authorize('view', $decree);
        } else {
            abort(404, 'Dokumen tidak ditemukan.');
        }

        $disk = DocumentStorage::resolveDiskForPath($path);
        if ($disk === null) {
            abort(404, 'Berkas dokumen tidak ditemukan pada penyimpanan.');
        }

        $storage = Storage::disk($disk);

        if ($request->boolean('inline')) {
            $mimeType = $storage->mimeType($path) ?: 'application/octet-stream';

            return $storage->response($path, basename($path), [
                'Content-Type' => $mimeType,
            ]);
        }

        return $storage->download($path, basename($path));
    }

    private function findIncomingMail(string $path): ?IncomingMail
    {
        $mail = IncomingMail::query()
            ->where('file_path', $path)
            ->orWhere('document_photo_path', $path)
            ->orWhere('receipt_signature_path', $path)
            ->first();

        if ($mail !== null) {
            return $mail;
        }

        $attachment = IncomingMailAttachment::where('file_path', $path)->first();

        if ($attachment !== null) {
            return $attachment->incomingMail;
        }

        $returnRecipient = IncomingMailReturnRecipient::where('signature_path', $path)->first();

        if ($returnRecipient !== null) {
            return $returnRecipient->incomingMail;
        }

        return IncomingMailDispositionRecipient::where('signature_path', $path)
            ->first()
            ?->incomingMail;
    }

    private function findOutgoingMail(string $path): ?OutgoingMail
    {
        $mail = OutgoingMail::where('file_path', $path)->first();

        if ($mail !== null) {
            return $mail;
        }

        $attachment = OutgoingMailAttachment::where('file_path', $path)->first();

        if ($attachment !== null) {
            return $attachment->outgoingMail;
        }

        $returnRecipient = OutgoingMailReturnRecipient::where('signature_path', $path)->first();

        if ($returnRecipient !== null) {
            return $returnRecipient->outgoingMail;
        }

        return OutgoingMailFileHistory::where('file_path', $path)->first()?->outgoingMail;
    }

    private function findDecree(string $path): ?Decree
    {
        $decree = Decree::where('file_path', $path)->first();

        if ($decree !== null) {
            return $decree;
        }

        $attachment = DecreeAttachment::where('file_path', $path)->first();

        if ($attachment !== null) {
            return $attachment->decree;
        }

        return DecreeHistory::where('previous_file_path', $path)->first()?->decree;
    }
}
