<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\MaintenanceManager;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    /**
     * Display the public maintenance page (for direct visits / preview).
     */
    public function show(): View
    {
        return view('errors.maintenance', [
            'maintenance' => MaintenanceManager::status(),
            'currentUser' => auth()->user(),
        ]);
    }

    /**
     * Preview the maintenance page (Master only).
     */
    public function preview(): View
    {
        $this->authorizeMaster();

        return view('errors.maintenance', [
            'maintenance' => MaintenanceManager::status(),
            'currentUser' => auth()->user(),
            'isPreview' => true,
        ]);
    }

    /**
     * Display the maintenance management page for Master.
     */
    public function settings(): View
    {
        $this->authorizeMaster();

        $status = MaintenanceManager::status();

        return view('maintenance.settings', compact('status'));
    }

    /**
     * Update maintenance settings (Master only).
     */
    public function update(Request $request): RedirectResponse
    {
        $this->authorizeMaster();

        $validated = $request->validate([
            'is_enabled' => ['required', 'boolean'],
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:1000'],
            'end_time' => ['nullable', 'string', 'max:100'],
        ]);

        MaintenanceManager::updateSettings(
            isEnabled: (bool) $validated['is_enabled'],
            title: $validated['title'],
            message: $validated['message'],
            endTime: $validated['end_time'] ?: null,
            by: auth()->user()?->name ?? 'Direksi'
        );

        $stateText = $validated['is_enabled'] ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('maintenance.settings')
            ->with('success', "Mode pemeliharaan berhasil {$stateText} dan pengaturan telah disimpan.");
    }

    /**
     * Quick toggle maintenance mode (Master only).
     */
    public function toggle(Request $request): RedirectResponse
    {
        $this->authorizeMaster();

        $current = MaintenanceManager::isEnabled();

        if ($current) {
            MaintenanceManager::disable();
            $msg = 'Mode pemeliharaan berhasil dinonaktifkan. Sistem kembali normal untuk semua pengguna.';
        } else {
            MaintenanceManager::enable(
                by: auth()->user()?->name ?? 'Direksi'
            );
            $msg = 'Mode pemeliharaan berhasil diaktifkan. Akses sekarang hanya dibuka untuk Master/Direksi.';
        }

        return back()->with('success', $msg);
    }

    /**
     * Authorize that the current user has Master role.
     */
    protected function authorizeMaster(): void
    {
        if (! auth()->user()?->hasRole(Roles::MASTER)) {
            abort(403, 'Akses dibatasi hanya untuk akun Direksi (Master).');
        }
    }
}
