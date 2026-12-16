<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Single source of truth for SK (Decree) approval statuses, validity statuses,
 * history action labels, and default categories.
 */
final class DecreeStatus
{
    public const SUBMISSION_SIGNED_UPLOAD = 'signed_upload';

    public const SUBMISSION_NEW_PROPOSAL = 'new_proposal';

    public const DEFAULT_CATEGORY = 'SK Lainnya';

    public const APPROVAL_PENDING = 'pending_review';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_NEEDS_REVISION = 'needs_revision';

    public const VALIDITY_ACTIVE = 'active';

    public const VALIDITY_SUPERSEDED = 'superseded';

    public const VALIDITY_REVOKED = 'revoked';

    public const ACTION_CREATED = 'created';

    public const ACTION_UPDATED = 'updated';

    public const ACTION_RESUBMITTED = 'resubmitted';

    public const ACTION_APPROVED = 'approved';

    public const ACTION_REVISION_REQUESTED = 'revision_requested';

    public const ACTION_SUPERSEDED = 'superseded';

    public const ACTION_REVOKED = 'revoked';

    /**
     * @return array<int, string>
     */
    public static function defaultCategories(): array
    {
        return [
            'SK Rektor',
            'SK Yayasan / Direksi',
            'SK Akademik',
            'SK Kepegawaian / SDM',
            'SK Keuangan',
            'SK Kemahasiswaan',
            'SK Kepanitiaan',
            'SK Lainnya',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function submissionTypes(): array
    {
        return [
            self::SUBMISSION_SIGNED_UPLOAD,
            self::SUBMISSION_NEW_PROPOSAL,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function submissionLabels(): array
    {
        return [
            self::SUBMISSION_SIGNED_UPLOAD => 'Upload SK Bertanda Tangan',
            self::SUBMISSION_NEW_PROPOSAL => 'Pengajuan SK Baru',
        ];
    }

    public static function submissionLabel(?string $type): string
    {
        return self::submissionLabels()[$type ?? ''] ?? 'Upload SK Bertanda Tangan';
    }

    /**
     * @return array<string, string>
     */
    public static function submissionShortLabels(): array
    {
        return [
            self::SUBMISSION_SIGNED_UPLOAD => 'Arsip TTD',
            self::SUBMISSION_NEW_PROPOSAL => 'Pengajuan Baru',
        ];
    }

    public static function submissionShortLabel(?string $type): string
    {
        return self::submissionShortLabels()[$type ?? ''] ?? 'Arsip TTD';
    }

    /**
     * @return array<string, string>
     */
    public static function approvalLabels(): array
    {
        return [
            self::APPROVAL_PENDING => 'Menunggu Review',
            self::APPROVAL_APPROVED => 'Terbit',
            self::APPROVAL_NEEDS_REVISION => 'Perlu Revisi',
        ];
    }

    public static function approvalLabel(?string $status): string
    {
        return self::approvalLabels()[$status ?? ''] ?? (string) $status;
    }

    /**
     * @return array<string, string>
     */
    public static function validityLabels(): array
    {
        return [
            self::VALIDITY_ACTIVE => 'Masih Berlaku',
            self::VALIDITY_SUPERSEDED => 'Tidak Berlaku (Digantikan)',
            self::VALIDITY_REVOKED => 'Tidak Berlaku (Dicabut)',
        ];
    }

    public static function validityLabel(?string $status): string
    {
        return self::validityLabels()[$status ?? ''] ?? (string) $status;
    }

    /**
     * @return array<string, string>
     */
    public static function actionLabels(): array
    {
        return [
            self::ACTION_CREATED => 'Diunggah',
            self::ACTION_UPDATED => 'Diperbarui',
            self::ACTION_RESUBMITTED => 'Diajukan Ulang untuk Review',
            self::ACTION_APPROVED => 'Disetujui & Diterbitkan',
            self::ACTION_REVISION_REQUESTED => 'Diminta Revisi',
            self::ACTION_SUPERSEDED => 'Digantikan oleh SK Baru',
            self::ACTION_REVOKED => 'Dicabut',
        ];
    }

    public static function actionLabel(?string $action): string
    {
        return self::actionLabels()[$action ?? ''] ?? (string) $action;
    }

    /**
     * Human readable field labels for change diff history.
     *
     * @return array<string, string>
     */
    public static function fieldLabels(): array
    {
        return [
            'decree_number' => 'Nomor SK',
            'title' => 'Tentang / Judul SK',
            'category' => 'Kategori SK',
            'signer_official' => 'Pejabat Penandatangan',
            'issued_date' => 'Tanggal Ditetapkan',
            'effective_date' => 'Tanggal Mulai Berlaku',
            'expired_date' => 'Tanggal Berakhir',
            'summary' => 'Ringkasan / Kata Kunci',
            'file_name' => 'Berkas PDF Utama',
            'validity_status' => 'Status Masa Berlaku',
            'replaces_decree_id' => 'SK Lama yang Digantikan',
            'is_confidential' => 'Sifat Dokumen',
            'owner_bureau_id' => 'Biro Pemilik',
            'allowed_bureaus' => 'Biro yang Diizinkan',
        ];
    }
}
