<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicDecreeResource;
use App\Models\Bureau;
use App\Models\Decree;
use App\Support\DecreeStatus;
use App\Support\DocumentStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * REST API v1 Read-Only untuk Portal Pencarian SK Publik Eksternal.
 *
 * Seluruh query pada controller ini dikunci secara hard-coded hanya pada SK
 * berstatus `approved` (Terbit) dan `is_confidential = false` (Open Public).
 */
class PublicDecreeController extends Controller
{
    /**
     * GET /api/v1/status
     *
     * Cek kesehatan layanan, status online, jumlah SK publik, dan timestamp pembaruan terakhir
     * untuk membantu invalidasi cache pada proyek Laravel/Node eksternal.
     */
    public function status(): JsonResponse
    {
        $baseQuery = $this->publicQuery();
        $totalPublic = (clone $baseQuery)->count();
        $lastUpdatedRaw = (clone $baseQuery)->max('updated_at');
        $lastUpdatedAt = $lastUpdatedRaw ? Carbon::parse((string) $lastUpdatedRaw)->toIso8601String() : null;

        return response()->json([
            'success' => true,
            'status' => 'online',
            'maintenance' => false,
            'server_time' => now()->toIso8601String(),
            'total_public_decrees' => $totalPublic,
            'last_updated_at' => $lastUpdatedAt,
        ]);
    }

    /**
     * GET /api/v1/decrees/filters
     *
     * Daftar opsi Tahun, Kategori SK, Unit Biro, dan Status Berlaku untuk dropdown portal eksternal.
     */
    public function filters(): JsonResponse
    {
        $publicDecrees = $this->publicQuery()
            ->get(['issued_date', 'category', 'updated_at']);

        $years = $publicDecrees
            ->map(fn (Decree $d) => $d->issued_date ? (int) $d->issued_date->format('Y') : null)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $categories = $publicDecrees
            ->pluck('category')
            ->map(fn ($cat) => trim((string) $cat))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $bureaus = Bureau::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code'])
            ->map(fn (Bureau $b): array => [
                'id' => (string) $b->id,
                'name' => $b->name,
                'code' => $b->code,
                'display_name' => $b->display_name,
            ])
            ->values()
            ->all();

        $lastUpdated = $publicDecrees->max('updated_at');

        return response()->json([
            'success' => true,
            'data' => [
                'years' => $years,
                'categories' => $categories,
                'bureaus' => $bureaus,
                'validity_options' => [
                    ['value' => 'active', 'label' => 'Masih Berlaku'],
                    ['value' => 'all', 'label' => 'Semua Status Berlaku'],
                    ['value' => 'inactive', 'label' => 'Tidak Berlaku / Dicabut'],
                ],
            ],
            'meta' => [
                'last_updated_at' => $lastUpdated ? Carbon::parse((string) $lastUpdated)->toIso8601String() : null,
            ],
        ]);
    }

    /**
     * GET /api/v1/decrees
     *
     * Pencarian, penyaringan, dan paginasi katalog SK Publik.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'category' => ['nullable', 'string', 'max:120'],
            'bureau_id' => ['nullable', 'uuid'],
            'validity' => ['nullable', 'string', 'in:active,all,inactive'],
            'sort' => ['nullable', 'string', 'in:newest,oldest,title_asc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $year = isset($validated['year']) ? (string) $validated['year'] : '';
        $category = trim((string) ($validated['category'] ?? ''));
        $bureauId = trim((string) ($validated['bureau_id'] ?? ''));
        $validity = (string) ($validated['validity'] ?? 'active');
        $sort = (string) ($validated['sort'] ?? 'newest');
        $perPage = (int) ($validated['per_page'] ?? 15);

        $query = $this->publicQuery();
        $this->applyPublicFilters($query, $search, $year, $category, $bureauId, $validity);

        if ($sort === 'oldest') {
            $query->oldest('issued_date')->oldest('created_at');
        } elseif ($sort === 'title_asc') {
            $query->orderBy('title')->latest('issued_date');
        } else {
            $query->latest('issued_date')->latest('created_at');
        }

        $paginator = $query->with([
            'ownerBureau',
            'supersededByDecrees' => fn ($q) => $q
                ->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
                ->where('is_confidential', false)
                ->latest('issued_date'),
        ])
            ->withCount('attachments')
            ->paginate($perPage);

        $inactiveMatchingCount = 0;
        if ($validity === 'active') {
            $inactiveQuery = $this->publicQuery();
            $this->applyPublicFilters($inactiveQuery, $search, $year, $category, $bureauId, 'inactive');
            $inactiveMatchingCount = $inactiveQuery->count();
        }

        $items = collect($paginator->items())
            ->map(fn (Decree $d) => (new PublicDecreeResource($d, false))->resolve($request))
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'has_more_pages' => $paginator->hasMorePages(),
                'inactive_matching_count' => $inactiveMatchingCount,
                'applied_filters' => [
                    'search' => $search !== '' ? $search : null,
                    'year' => $year !== '' ? (int) $year : null,
                    'category' => $category !== '' ? $category : null,
                    'bureau_id' => $bureauId !== '' ? $bureauId : null,
                    'validity' => $validity,
                    'sort' => $sort,
                ],
            ],
        ]);
    }

    /**
     * GET /api/v1/decrees/{decree}
     *
     * Detail lengkap satu SK Publik beserta lampiran dan Temporary Signed URL berkas.
     */
    public function show(Request $request, string $decree): JsonResponse
    {
        $model = $this->publicQuery()
            ->with([
                'ownerBureau',
                'attachments',
                'replacedDecree' => fn ($q) => $q
                    ->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
                    ->where('is_confidential', false),
                'supersededByDecrees' => fn ($q) => $q
                    ->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
                    ->where('is_confidential', false)
                    ->latest('issued_date'),
            ])
            ->whereKey($decree)
            ->first();

        if ($model === null) {
            return $this->notFoundResponse();
        }

        return response()->json([
            'success' => true,
            'data' => (new PublicDecreeResource($model, true))->resolve($request),
        ]);
    }

    /**
     * GET /api/v1/decrees/{decree}/file
     *
     * Streaming / unduh berkas PDF utama SK Publik (mendukung Temporary Signed URL maupun X-API-Key).
     */
    public function streamMainFile(Request $request, string $decree): StreamedResponse|Response|JsonResponse
    {
        $model = $this->publicQuery()->whereKey($decree)->first();

        if ($model === null) {
            return $this->notFoundResponse();
        }

        return $this->streamStoredFile(
            $model->file_path,
            $model->file_name,
            $model->mime_type ?: 'application/pdf',
            $request->boolean('inline')
        );
    }

    /**
     * GET /api/v1/decrees/{decree}/attachments/{attachment}/file
     *
     * Streaming / unduh berkas lampiran pendukung SK Publik.
     */
    public function streamAttachment(Request $request, string $decree, string $attachment): StreamedResponse|Response|JsonResponse
    {
        $model = $this->publicQuery()->whereKey($decree)->first();

        if ($model === null) {
            return $this->notFoundResponse();
        }

        $attachmentModel = $model->attachments()->whereKey($attachment)->first();

        if ($attachmentModel === null) {
            return $this->notFoundResponse('Lampiran SK tidak ditemukan.');
        }

        return $this->streamStoredFile(
            $attachmentModel->file_path,
            $attachmentModel->file_name,
            $attachmentModel->mime_type ?: 'application/octet-stream',
            $request->boolean('inline')
        );
    }

    /**
     * Query dasar yang dikunci khusus untuk SK Terbit & Open Public.
     */
    private function publicQuery(): Builder
    {
        return Decree::query()
            ->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
            ->where('is_confidential', false);
    }

    private function applyPublicFilters(
        Builder $query,
        string $search,
        string $year,
        string $category,
        string $bureauId,
        string $validity
    ): void {
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('decree_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('signer_official', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhereHas('ownerBureau', fn (Builder $bq) => $bq
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%"));
            });
        }

        if ($year !== '') {
            $query->whereYear('issued_date', (int) $year);
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($bureauId !== '') {
            $query->where('owner_bureau_id', $bureauId);
        }

        if ($validity === 'active') {
            $today = now()->toDateString();
            $query->where('validity_status', DecreeStatus::VALIDITY_ACTIVE)
                ->where(function (Builder $q) use ($today): void {
                    $q->whereNull('expired_date')
                        ->orWhereDate('expired_date', '>=', $today);
                });
        } elseif ($validity === 'inactive') {
            $today = now()->toDateString();
            $query->where(function (Builder $q) use ($today): void {
                $q->where('validity_status', '!=', DecreeStatus::VALIDITY_ACTIVE)
                    ->orWhere(function (Builder $exp) use ($today): void {
                        $exp->whereNotNull('expired_date')
                            ->whereDate('expired_date', '<', $today);
                    });
            });
        }
    }

    private function streamStoredFile(
        string $path,
        string $originalName,
        string $fallbackMime,
        bool $inline
    ): StreamedResponse|Response|JsonResponse {
        $disk = DocumentStorage::resolveDiskForPath($path);

        if ($disk === null) {
            return $this->notFoundResponse('Berkas dokumen tidak ditemukan pada media penyimpanan.');
        }

        $storage = Storage::disk($disk);
        $safeName = $this->sanitizeDownloadFilename($originalName, basename($path));

        if ($inline) {
            $mimeType = $storage->mimeType($path) ?: $fallbackMime;

            return $storage->response($path, $safeName, [
                'Content-Type' => $mimeType,
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $storage->download($path, $safeName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function sanitizeDownloadFilename(string $name, string $fallback): string
    {
        $cleaned = preg_replace('/[\r\n"\\\\\/]+/', '_', trim($name)) ?: '';

        return $cleaned !== '' ? $cleaned : $fallback;
    }

    private function notFoundResponse(string $message = 'Dokumen SK tidak ditemukan atau tidak tersedia untuk akses publik.'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => 'not_found',
            'message' => $message,
        ], 404);
    }
}
