<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Decree;
use App\Models\User;
use App\Support\Roles;

/**
 * Aturan akses Repositori SK Kampus:
 * - Staf & Direksi: akses penuh, review, terbit langsung, edit, hapus.
 * - Biro:
 *   - Melihat semua SK terbit berstatus Open Public.
 *   - Melihat SK Confidential hanya jika miliknya atau bironya diizinkan.
 *   - Mengunggah SK baru (masuk status Menunggu Review).
 *   - Mengedit SK milik bironya sendiri (tercatat di riwayat & status kembali Menunggu Review).
 *   - Hanya boleh menghapus pengajuannya sendiri yang belum pernah terbit.
 */
class DecreePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(Roles::all());
    }

    public function view(User $user, Decree $decree): bool
    {
        if ($user->hasAnyRole(Roles::internal())) {
            return true;
        }

        if (! $user->hasRole(Roles::BIRO)) {
            return false;
        }

        if ($decree->isOwnedByUser($user)) {
            return true;
        }

        if (! $decree->isApproved()) {
            return false;
        }

        if (! $decree->is_confidential) {
            return true;
        }

        if ($user->bureau_id === null) {
            return false;
        }

        if ($decree->relationLoaded('allowedBureaus')) {
            return $decree->allowedBureaus->contains('id', $user->bureau_id);
        }

        return $decree->allowedBureaus()->where('bureaus.id', $user->bureau_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(Roles::all());
    }

    public function propose(User $user): bool
    {
        return $user->hasRole(Roles::BIRO);
    }

    public function update(User $user, Decree $decree): bool
    {
        if ($user->hasAnyRole(Roles::internal())) {
            return true;
        }

        return $user->hasRole(Roles::BIRO) && $decree->isOwnedByUser($user);
    }

    public function review(User $user, Decree $decree): bool
    {
        return $user->hasAnyRole(Roles::internal());
    }

    public function delete(User $user, Decree $decree): bool
    {
        if ($user->hasAnyRole(Roles::internal())) {
            return true;
        }

        return $user->hasRole(Roles::BIRO)
            && $decree->isOwnedByUser($user)
            && ! $decree->isApproved();
    }

    public function export(User $user): bool
    {
        return $user->hasAnyRole(Roles::all());
    }
}
