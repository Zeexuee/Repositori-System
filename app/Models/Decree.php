<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\DecreeStatus;
use App\Support\Roles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Decree extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'decree_number',
        'title',
        'category',
        'signer_official',
        'issued_date',
        'effective_date',
        'expired_date',
        'summary',
        'file_path',
        'file_name',
        'file_size',
        'mime_type',
        'submission_type',
        'approval_status',
        'review_note',
        'reviewed_by',
        'reviewed_at',
        'validity_status',
        'replaces_decree_id',
        'is_confidential',
        'owner_bureau_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'effective_date' => 'date',
            'expired_date' => 'date',
            'reviewed_at' => 'datetime',
            'is_confidential' => 'boolean',
            'file_size' => 'integer',
        ];
    }

    /**
     * Filter SK yang berhak dilihat oleh pengguna tertentu.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(Roles::internal())) {
            return $query;
        }

        if (! $user->hasRole(Roles::BIRO)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $q) use ($user): void {
            // 1. SK milik biro pengunggah / dibuat oleh user sendiri (termasuk pending & revisi)
            $q->where('created_by', $user->id);

            if ($user->bureau_id !== null) {
                $q->orWhere('owner_bureau_id', $user->bureau_id);
            }

            // 2. SK yang sudah terbit (Approved): terbuka untuk umum atau confidential yang mengizinkan biro user
            $q->orWhere(function (Builder $published) use ($user): void {
                $published->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
                    ->where(function (Builder $visibility) use ($user): void {
                        $visibility->where('is_confidential', false);

                        if ($user->bureau_id !== null) {
                            $visibility->orWhereHas('allowedBureaus', function (Builder $bureauQuery) use ($user): void {
                                $bureauQuery->where('bureaus.id', $user->bureau_id);
                            });
                        }
                    });
            });
        });
    }

    public function scopePendingReview(Builder $query): Builder
    {
        return $query->where('approval_status', DecreeStatus::APPROVAL_PENDING);
    }

    public function ownerBureau(): BelongsTo
    {
        return $this->belongsTo(Bureau::class, 'owner_bureau_id');
    }

    public function allowedBureaus(): BelongsToMany
    {
        return $this->belongsToMany(Bureau::class, 'decree_allowed_bureaus', 'decree_id', 'bureau_id')
            ->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * SK lama yang digantikan / dicabut oleh SK ini.
     */
    public function replacedDecree(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_decree_id');
    }

    /**
     * SK baru yang menggantikan SK ini (hanya yang sudah terbit untuk rujukan aktif).
     */
    public function supersededByDecrees(): HasMany
    {
        return $this->hasMany(self::class, 'replaces_decree_id')
            ->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
            ->latest('issued_date');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(DecreeAttachment::class, 'decree_id')->oldest();
    }

    public function histories(): HasMany
    {
        return $this->hasMany(DecreeHistory::class, 'decree_id')
            ->latest('created_at')
            ->orderByDesc('id');
    }

    public function isApproved(): bool
    {
        return $this->approval_status === DecreeStatus::APPROVAL_APPROVED;
    }

    public function isSignedUpload(): bool
    {
        return $this->submission_type === DecreeStatus::SUBMISSION_SIGNED_UPLOAD;
    }

    public function isNewProposal(): bool
    {
        return ($this->submission_type ?? DecreeStatus::SUBMISSION_NEW_PROPOSAL) === DecreeStatus::SUBMISSION_NEW_PROPOSAL;
    }

    public function hasTemporaryProposalNumber(): bool
    {
        return str_starts_with((string) $this->decree_number, 'USULAN-');
    }

    /**
     * Hasilkan nomor pengajuan sementara yang unik untuk usulan SK baru tanpa nomor resmi.
     */
    public static function nextProposalNumber(?string $year = null): string
    {
        $targetYear = ($year !== null && preg_match('/^\d{4}$/', $year)) ? $year : now()->format('Y');
        $prefix = "USULAN-{$targetYear}-";

        $highest = self::withTrashed()
            ->where('decree_number', 'like', $prefix.'%')
            ->pluck('decree_number')
            ->reduce(static function (int $max, string $number) use ($prefix): int {
                $suffix = substr($number, strlen($prefix));
                if (ctype_digit($suffix)) {
                    return max($max, (int) $suffix);
                }

                return $max;
            }, 0);

        return sprintf('%s%04d', $prefix, $highest + 1);
    }

    public function isPendingReview(): bool
    {
        return $this->approval_status === DecreeStatus::APPROVAL_PENDING;
    }

    public function needsRevision(): bool
    {
        return $this->approval_status === DecreeStatus::APPROVAL_NEEDS_REVISION;
    }

    public function isValidityActive(): bool
    {
        if ($this->validity_status !== DecreeStatus::VALIDITY_ACTIVE) {
            return false;
        }

        if ($this->expired_date !== null && $this->expired_date->isPast()) {
            return false;
        }

        return true;
    }

    public function isExpiredByDate(): bool
    {
        return $this->validity_status === DecreeStatus::VALIDITY_ACTIVE
            && $this->expired_date !== null
            && $this->expired_date->isPast();
    }

    public function getEffectiveValidityLabelAttribute(): string
    {
        if ($this->isExpiredByDate()) {
            return 'Tidak Berlaku (Kedaluwarsa)';
        }

        return DecreeStatus::validityLabel($this->validity_status);
    }

    /**
     * Cek apakah user dari suatu biro merupakan pemilik/pengunggah SK ini.
     */
    public function isOwnedByUser(User $user): bool
    {
        if ((int) $this->created_by === (int) $user->id) {
            return true;
        }

        return $user->bureau_id !== null
            && $this->owner_bureau_id !== null
            && (string) $this->owner_bureau_id === (string) $user->bureau_id;
    }
}
