<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Decree;
use App\Models\DecreeAttachment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * Transformasi JSON aman untuk SK Publik pada REST API (/api/v1/*).
 *
 * Menyembunyikan seluruh kolom internal (raw file_path, user IDs, catatan review,
 * dan relasi ke dokumen Confidential).
 *
 * @mixin Decree
 */
class PublicDecreeResource extends JsonResource
{
    private bool $includeDetailRelations;

    public function __construct($resource, bool $includeDetailRelations = false)
    {
        parent::__construct($resource);
        $this->includeDetailRelations = $includeDetailRelations;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Decree $decree */
        $decree = $this->resource;

        $ttlMinutes = max(1, (int) config('decree_api.signed_url_ttl_minutes', 30));
        $expiresAt = now()->addMinutes($ttlMinutes);

        $latestReplacement = $decree->relationLoaded('supersededByDecrees')
            ? $decree->supersededByDecrees
                ->first(fn (Decree $d): bool => $d->isApproved() && ! $d->is_confidential)
            : null;

        $replacedDecree = ($this->includeDetailRelations && $decree->relationLoaded('replacedDecree') && $decree->replacedDecree)
            ? (($decree->replacedDecree->isApproved() && ! $decree->replacedDecree->is_confidential)
                ? $decree->replacedDecree
                : null)
            : null;

        $attachmentsCount = $decree->relationLoaded('attachments')
            ? $decree->attachments->count()
            : (int) ($decree->attachments_count ?? 0);

        $payload = [
            'id' => (string) $decree->id,
            'decree_number' => $decree->decree_number,
            'title' => $decree->title,
            'category' => $decree->category,
            'signer_official' => $decree->signer_official,
            'issued_date' => $decree->issued_date?->format('Y-m-d'),
            'effective_date' => $decree->effective_date?->format('Y-m-d'),
            'expired_date' => $decree->expired_date?->format('Y-m-d'),
            'year' => $decree->issued_date ? (int) $decree->issued_date->format('Y') : null,
            'summary' => $decree->summary,
            'validity' => [
                'status' => $decree->validity_status,
                'is_active' => $decree->isValidityActive(),
                'is_expired_by_date' => $decree->isExpiredByDate(),
                'label' => $decree->effective_validity_label,
            ],
            'owner_bureau' => $decree->ownerBureau ? [
                'id' => (string) $decree->ownerBureau->id,
                'name' => $decree->ownerBureau->name,
                'code' => $decree->ownerBureau->code,
                'display_name' => $decree->ownerBureau->display_name,
            ] : null,
            'superseded_by' => $latestReplacement ? [
                'id' => (string) $latestReplacement->id,
                'decree_number' => $latestReplacement->decree_number,
                'title' => $latestReplacement->title,
                'issued_date' => $latestReplacement->issued_date?->format('Y-m-d'),
            ] : null,
            'file' => [
                'file_name' => $decree->file_name,
                'file_size' => $decree->file_size,
                'mime_type' => $decree->mime_type ?: 'application/pdf',
                'preview_url' => URL::temporarySignedRoute('api.v1.decrees.file', $expiresAt, [
                    'decree' => $decree->id,
                    'inline' => 1,
                ]),
                'download_url' => URL::temporarySignedRoute('api.v1.decrees.file', $expiresAt, [
                    'decree' => $decree->id,
                ]),
                'direct_stream_path' => route('api.v1.decrees.file', ['decree' => $decree->id], false),
                'signed_expires_at' => $expiresAt->toIso8601String(),
            ],
            'attachments_count' => $attachmentsCount,
            'updated_at' => $decree->updated_at?->toIso8601String(),
        ];

        if ($this->includeDetailRelations) {
            $payload['replaced_decree'] = $replacedDecree ? [
                'id' => (string) $replacedDecree->id,
                'decree_number' => $replacedDecree->decree_number,
                'title' => $replacedDecree->title,
                'issued_date' => $replacedDecree->issued_date?->format('Y-m-d'),
                'validity_label' => $replacedDecree->effective_validity_label,
            ] : null;

            $attachments = $decree->relationLoaded('attachments')
                ? $decree->attachments
                : $decree->attachments()->get();

            $payload['attachments'] = $attachments->map(fn (DecreeAttachment $att): array => [
                'id' => (string) $att->id,
                'file_name' => $att->file_name,
                'file_size' => $att->file_size,
                'mime_type' => $att->mime_type ?: 'application/octet-stream',
                'preview_url' => URL::temporarySignedRoute('api.v1.decrees.attachments.file', $expiresAt, [
                    'decree' => $decree->id,
                    'attachment' => $att->id,
                    'inline' => 1,
                ]),
                'download_url' => URL::temporarySignedRoute('api.v1.decrees.attachments.file', $expiresAt, [
                    'decree' => $decree->id,
                    'attachment' => $att->id,
                ]),
                'direct_stream_path' => route('api.v1.decrees.attachments.file', [
                    'decree' => $decree->id,
                    'attachment' => $att->id,
                ], false),
                'signed_expires_at' => $expiresAt->toIso8601String(),
            ])->values()->all();
        }

        return $payload;
    }
}
