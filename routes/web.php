<?php

declare(strict_types=1);

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BroadcastEmailController;
use App\Http\Controllers\BureauController;
use App\Http\Controllers\DecreeController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\IncomingMailController;
use App\Http\Controllers\IncomingMailReturnController;
use App\Http\Controllers\MailDispositionController;
use App\Http\Controllers\MailOptionController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\OutgoingMailController;
use App\Http\Controllers\OutgoingMailReturnController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RepositoryController;
use App\Http\Controllers\UserController;
use App\Support\Roles;
use Illuminate\Support\Facades\Route;

// Halaman Status Pemeliharaan (Public / Non-Master)
Route::get('/maintenance', [MaintenanceController::class, 'show'])->name('maintenance');

// Autentikasi
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/', function () {
    $user = auth()->user();
    if ($user && $user->hasRole(Roles::BIRO) && ! $user->hasAnyRole(Roles::internal())) {
        return redirect()->route('decrees.index');
    }

    return redirect()->route('incoming-mails.index');
});

Route::middleware(['auth'])->group(function () {
    // Unduh Dokumen Internal (Disk Local)
    Route::get('/download-document', [DocumentDownloadController::class, 'download'])->name('document.download');

    // Repositori Dokumen (Card Per Bulan — Khusus Staf & Direksi)
    Route::get('/repository', [RepositoryController::class, 'index'])->name('repository.index');
    Route::get('/repository/export', [RepositoryController::class, 'export'])->name('repository.export');

    // Repositori SK Kampus (Staf, Direksi, & Biro)
    Route::get('/decrees/export', [DecreeController::class, 'export'])->name('decrees.export');
    Route::get('/decrees/propose', [DecreeController::class, 'propose'])->name('decrees.propose');
    Route::get('/decrees/replaceable-search', [DecreeController::class, 'searchReplaceable'])
        ->name('decrees.replaceable-search');
    Route::get('/decrees/catalog/{bureauKey}/{year?}', [DecreeController::class, 'catalog'])
        ->where('year', '[0-9]{4}')
        ->name('decrees.catalog');
    Route::post('/decrees/{decree}/approve', [DecreeController::class, 'approve'])->name('decrees.approve');
    Route::post('/decrees/{decree}/request-revision', [DecreeController::class, 'requestRevision'])->name('decrees.request-revision');
    Route::delete('/decrees/{decree}/attachments/{attachment}', [DecreeController::class, 'destroyAttachment'])->name('decrees.attachments.destroy');
    Route::resource('decrees', DecreeController::class);

    // Master Biro & Akun Biro (Khusus Staf & Direksi)
    Route::get('/bureaus', [BureauController::class, 'index'])->name('bureaus.index');
    Route::post('/bureaus', [BureauController::class, 'store'])->name('bureaus.store');
    Route::post('/bureaus/accounts', [BureauController::class, 'storeAccount'])->name('bureaus.accounts.store');
    Route::put('/bureaus/accounts/{user}', [BureauController::class, 'updateAccount'])->name('bureaus.accounts.update');
    Route::delete('/bureaus/accounts/{user}', [BureauController::class, 'destroyAccount'])->name('bureaus.accounts.destroy');
    Route::put('/bureaus/{bureau}', [BureauController::class, 'update'])->name('bureaus.update');
    Route::delete('/bureaus/{bureau}', [BureauController::class, 'destroy'])->name('bureaus.destroy');

    // Daftar riwayat combobox registrasi on-the-fly (hapus / daftarkan ulang secara permanen)
    Route::post('/mail-options/remove', [MailOptionController::class, 'destroy'])->name('mail-options.destroy');
    Route::post('/mail-options/restore', [MailOptionController::class, 'restore'])->name('mail-options.restore');

    // Alur Status & Pengembalian Surat Masuk.
    // Catatan disposisi kini dikumpulkan di dalam alur pengembalian (return-workflow).
    Route::post('/incoming-mails/{incomingMail}/dispositions', [MailDispositionController::class, 'store'])->name('incoming-mails.dispositions.store');
    Route::post('/incoming-mails/bulk-update-status', [IncomingMailController::class, 'bulkUpdateStatus'])->name('incoming-mails.bulk-update-status');
    Route::get('/incoming-mails/{incomingMail}/return-recipients', [IncomingMailReturnController::class, 'show'])->name('incoming-mails.return-recipients.show');
    Route::post('/incoming-mails/return-workflow', [IncomingMailReturnController::class, 'store'])->name('incoming-mails.return-workflow.store');
    Route::put('/incoming-mails/batch-update/{batch_id}', [IncomingMailController::class, 'updateBatch'])->name('incoming-mails.batch-update');
    Route::get('/incoming-mails/{incomingMail}/attachments', [IncomingMailController::class, 'getAttachments'])->name('incoming-mails.attachments.index');
    Route::post('/incoming-mails/{incomingMail}/attachments', [IncomingMailController::class, 'storeAttachments'])->name('incoming-mails.attachments.store');
    Route::delete('/incoming-mails/{incomingMail}/attachments/{attachment}', [IncomingMailController::class, 'destroyAttachment'])->name('incoming-mails.attachments.destroy');
    Route::get('/incoming-mails/export', [IncomingMailController::class, 'export'])->name('incoming-mails.export');
    Route::resource('incoming-mails', IncomingMailController::class);

    // Alur Status & Penerimaan Surat Keluar
    Route::post('/outgoing-mails/bulk-update-status', [OutgoingMailController::class, 'bulkUpdateStatus'])->name('outgoing-mails.bulk-update-status');
    Route::get('/outgoing-mails/{outgoingMail}/return-recipients', [OutgoingMailReturnController::class, 'show'])->name('outgoing-mails.return-recipients.show');
    Route::post('/outgoing-mails/return-workflow', [OutgoingMailReturnController::class, 'store'])->name('outgoing-mails.return-workflow.store');
    Route::get('/outgoing-mails/{outgoingMail}/attachments', [OutgoingMailController::class, 'getAttachments'])->name('outgoing-mails.attachments.index');
    Route::post('/outgoing-mails/{outgoingMail}/attachments', [OutgoingMailController::class, 'storeAttachments'])->name('outgoing-mails.attachments.store');
    Route::delete('/outgoing-mails/{outgoingMail}/attachments/{attachment}', [OutgoingMailController::class, 'destroyAttachment'])->name('outgoing-mails.attachments.destroy');
    Route::get('/outgoing-mails/export', [OutgoingMailController::class, 'export'])->name('outgoing-mails.export');
    Route::resource('outgoing-mails', OutgoingMailController::class);

    // Jejak Audit
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
    Route::get('/audit-logs/export-trash', [AuditLogController::class, 'exportTrash'])->name('audit-logs.export-trash');

    // Profil Pengguna & Pengaturan Akun
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile/name', [ProfileController::class, 'updateName'])->name('profile.update-name');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.update-password');
    // Broadcast Email (Khusus Direksi)
    Route::get('/broadcast-emails', [BroadcastEmailController::class, 'index'])->name('broadcast-emails.index');
    Route::get('/broadcast-emails/history', [BroadcastEmailController::class, 'history'])->name('broadcast-emails.history');
    Route::post('/broadcast-emails/send', [BroadcastEmailController::class, 'send'])->name('broadcast-emails.send');
    Route::get('/broadcast-emails/{broadcast}/attachments/{index}', [BroadcastEmailController::class, 'downloadAttachment'])->name('broadcast-emails.download-attachment');

    // Manajemen User (Khusus Direksi)
    Route::resource('users', UserController::class);

    // Pengaturan Pemeliharaan Sistem / Maintenance Mode (Khusus Direksi / Master)
    Route::get('/settings/maintenance', [MaintenanceController::class, 'settings'])->name('maintenance.settings');
    Route::post('/settings/maintenance', [MaintenanceController::class, 'update'])->name('maintenance.update');
    Route::post('/settings/maintenance/toggle', [MaintenanceController::class, 'toggle'])->name('maintenance.toggle');
    Route::get('/settings/maintenance/preview', [MaintenanceController::class, 'preview'])->name('maintenance.preview');
});
