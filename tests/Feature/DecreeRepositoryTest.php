<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bureau;
use App\Models\Decree;
use App\Models\User;
use App\Support\DecreeStatus;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DecreeRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $roleName, ?Bureau $bureau = null): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);
        $user = User::factory()->create([
            'bureau_id' => $bureau?->id,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function fakePdf(string $name = 'sk-resmi.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 120, 'application/pdf');
    }

    public function test_staff_upload_publishes_decree_immediately_while_biro_upload_enters_review_queue(): void
    {
        Storage::fake('local');

        $staff = $this->userWithRole(Roles::STAFF);
        $bureauA = Bureau::create(['name' => 'Biro Akademik', 'code' => 'BAAK']);
        $bureauB = Bureau::create(['name' => 'Biro Keuangan', 'code' => 'KEU']);
        $biroA = $this->userWithRole(Roles::BIRO, $bureauA);
        $biroB = $this->userWithRole(Roles::BIRO, $bureauB);

        // 1. Staf mengunggah SK -> langsung Terbit (approved)
        $this->actingAs($staff)->post(route('decrees.store'), [
            'decree_number' => '001/SK-REK/XII/2026',
            'title' => 'Penetapan Kalender Akademik 2026/2027',
            'category' => 'SK Akademik',
            'signer_official' => 'Rektor',
            'issued_date' => '2026-12-01',
            'is_confidential' => '0',
            'file' => $this->fakePdf('kalender-akademik.pdf'),
        ])->assertRedirect();

        $staffDecree = Decree::where('decree_number', '001/SK-REK/XII/2026')->firstOrFail();
        $this->assertSame(DecreeStatus::APPROVAL_APPROVED, $staffDecree->approval_status);
        $this->assertCount(1, $staffDecree->histories);

        // Biro lain langsung bisa melihat SK terbit yang Open Public
        $this->actingAs($biroB)->get(route('decrees.index'))
            ->assertOk()
            ->assertSee('001/SK-REK/XII/2026');

        // 2. Biro A mengunggah SK -> masuk Menunggu Review (pending_review)
        $this->actingAs($biroA)->post(route('decrees.store'), [
            'decree_number' => '002/SK-BAAK/XII/2026',
            'title' => 'Pengangkatan Panitia Wisuda Periode Desember',
            'category' => 'SK Kepanitiaan',
            'issued_date' => '2026-12-02',
            'is_confidential' => '0',
            'file' => $this->fakePdf('panitia-wisuda.pdf'),
        ])->assertRedirect();

        $biroDecree = Decree::where('decree_number', '002/SK-BAAK/XII/2026')->firstOrFail();
        $this->assertSame(DecreeStatus::APPROVAL_PENDING, $biroDecree->approval_status);
        $this->assertSame($bureauA->id, $biroDecree->owner_bureau_id);

        // Biro A bisa melihat di tab Pengajuan Biro Saya (sekaligus mengonsumsi flash session)
        $this->actingAs($biroA)->get(route('decrees.index', ['tab' => 'my_submissions']))
            ->assertOk()
            ->assertSee('002/SK-BAAK/XII/2026');

        // Biro B BELUM boleh melihat SK Biro A yang masih pending_review
        $biroBCatalog = $this->actingAs($biroB)->get(route('decrees.index'))
            ->assertOk()
            ->assertDontSee('002/SK-BAAK/XII/2026');
        $this->assertFalse($biroBCatalog->viewData('decrees')->contains('id', $biroDecree->id));

        $this->actingAs($biroB)->get(route('decrees.show', $biroDecree))
            ->assertForbidden();

        // Biro tidak boleh menyetujui SK
        $this->actingAs($biroA)->post(route('decrees.approve', $biroDecree))
            ->assertForbidden();

        // Staf dapat meminta revisi lalu menyetujui setelah diperbaiki
        $this->actingAs($staff)->post(route('decrees.request-revision', $biroDecree), [
            'review_note' => 'Mohon lengkapi nama pejabat penandatangan.',
        ])->assertRedirect(route('decrees.show', $biroDecree));

        $biroDecree->refresh();
        $this->assertSame(DecreeStatus::APPROVAL_NEEDS_REVISION, $biroDecree->approval_status);
        $this->assertSame('Mohon lengkapi nama pejabat penandatangan.', $biroDecree->review_note);

        // Direksi juga berwenang menyetujui SK
        $master = $this->userWithRole(Roles::MASTER);
        $this->actingAs($master)->post(route('decrees.approve', $biroDecree), [
            'review_note' => 'Disetujui untuk seluruh kampus.',
        ])->assertRedirect(route('decrees.show', $biroDecree));

        $biroDecree->refresh();
        $this->assertSame(DecreeStatus::APPROVAL_APPROVED, $biroDecree->approval_status);

        // Sekarang Biro B sudah bisa melihat SK tersebut
        $this->actingAs($biroB)->get(route('decrees.show', $biroDecree))
            ->assertOk()
            ->assertSee('Pengangkatan Panitia Wisuda Periode Desember');
    }

    public function test_biro_editing_approved_decree_logs_change_history_and_requires_reapproval(): void
    {
        Storage::fake('local');

        $staff = $this->userWithRole(Roles::STAFF);
        $bureauA = Bureau::create(['name' => 'Biro SDM', 'code' => 'SDM']);
        $bureauB = Bureau::create(['name' => 'Biro Humas', 'code' => 'HUMAS']);
        $biroA = $this->userWithRole(Roles::BIRO, $bureauA);
        $biroB = $this->userWithRole(Roles::BIRO, $bureauB);

        // Biro A unggah SK lalu disetujui Staf
        $this->actingAs($biroA)->post(route('decrees.store'), [
            'decree_number' => '010/SK-SDM/XII/2026',
            'title' => 'Pedoman Cuti Pegawai v1',
            'category' => 'SK Kepegawaian / SDM',
            'issued_date' => '2026-12-03',
            'is_confidential' => '0',
            'file' => $this->fakePdf('cuti-v1.pdf'),
        ]);

        $decree = Decree::where('decree_number', '010/SK-SDM/XII/2026')->firstOrFail();
        $originalPath = $decree->file_path;

        $this->actingAs($staff)->post(route('decrees.approve', $decree))->assertRedirect();
        $this->assertSame(DecreeStatus::APPROVAL_APPROVED, $decree->fresh()->approval_status);

        // Biro B tidak boleh mengedit SK milik Biro A
        $this->actingAs($biroB)->get(route('decrees.edit', $decree))->assertForbidden();

        // Biro A mengedit SK miliknya yang sudah terbit (ganti judul & ganti PDF)
        $this->actingAs($biroA)->put(route('decrees.update', $decree), [
            'decree_number' => '010/SK-SDM/XII/2026',
            'title' => 'Pedoman Cuti Pegawai Revisi Final',
            'category' => 'SK Kepegawaian / SDM',
            'issued_date' => '2026-12-03',
            'is_confidential' => '0',
            'change_note' => 'Memperbaiki lampiran cuti tahunan dan mengunggah PDF baru.',
            'file' => $this->fakePdf('cuti-v2.pdf'),
        ])->assertRedirect(route('decrees.show', $decree));

        $decree->refresh();

        // Status wajib kembali ke Menunggu Review (pending_review)
        $this->assertSame(DecreeStatus::APPROVAL_PENDING, $decree->approval_status);
        $this->assertSame('Pedoman Cuti Pegawai Revisi Final', $decree->title);
        $this->assertNotSame($originalPath, $decree->file_path);

        // Riwayat perubahan wajib mencatat diff kolom + arsip PDF versi sebelumnya
        $latestHistory = $decree->histories()->first();
        $this->assertNotNull($latestHistory);
        $this->assertSame(DecreeStatus::ACTION_RESUBMITTED, $latestHistory->action);
        $this->assertSame($originalPath, $latestHistory->previous_file_path);
        $this->assertSame('cuti-v1.pdf', $latestHistory->previous_file_name);
        $this->assertSame('Pedoman Cuti Pegawai v1', $latestHistory->changes['title']['old']);
        $this->assertSame('Pedoman Cuti Pegawai Revisi Final', $latestHistory->changes['title']['new']);

        // Selama menunggu approval ulang, Biro B sementara tidak dapat melihat SK
        $this->actingAs($biroB)->get(route('decrees.show', $decree))->assertForbidden();

        // Staf tetap bisa membuka SK + mengunduh arsip PDF lama dari riwayat
        $this->actingAs($staff)->get(route('decrees.show', $decree))
            ->assertOk()
            ->assertSee('Pedoman Cuti Pegawai v1')
            ->assertSee('cuti-v1.pdf');

        $this->actingAs($staff)
            ->get(route('document.download', ['path' => $originalPath, 'inline' => 1]))
            ->assertOk();
    }

    public function test_confidential_decree_restricts_visibility_download_and_export_to_authorized_parties_only(): void
    {
        Storage::fake('local');

        $staff = $this->userWithRole(Roles::STAFF);
        $master = $this->userWithRole(Roles::MASTER);
        $ownerBureau = Bureau::create(['name' => 'Biro SDM', 'code' => 'SDM']);
        $allowedBureau = Bureau::create(['name' => 'Biro Keuangan', 'code' => 'KEU']);
        $blockedBureau = Bureau::create(['name' => 'Biro Perpustakaan', 'code' => 'PERPUS']);

        $ownerUser = $this->userWithRole(Roles::BIRO, $ownerBureau);
        $allowedUser = $this->userWithRole(Roles::BIRO, $allowedBureau);
        $blockedUser = $this->userWithRole(Roles::BIRO, $blockedBureau);

        // Staf membuat SK Confidential milik Biro SDM yang juga mengizinkan Biro Keuangan
        $this->actingAs($staff)->post(route('decrees.store'), [
            'decree_number' => '099/SK-CONF/XII/2026',
            'title' => 'Penetapan Skala Tunjangan Khusus Pegawai',
            'category' => 'SK Keuangan',
            'issued_date' => '2026-12-05',
            'is_confidential' => '1',
            'owner_bureau_id' => $ownerBureau->id,
            'allowed_bureau_ids' => [$allowedBureau->id],
            'file' => $this->fakePdf('sk-tunjangan-rahasia.pdf'),
        ])->assertRedirect();

        $confidential = Decree::where('decree_number', '099/SK-CONF/XII/2026')->firstOrFail();

        // Yang BERHAK melihat & mengunduh: Direksi, Staf, Biro Pemilik, Biro yang Diizinkan
        foreach ([$master, $staff, $ownerUser, $allowedUser] as $authorized) {
            $this->actingAs($authorized)->get(route('decrees.show', $confidential))->assertOk();
            $this->actingAs($authorized)->get(route('document.download', ['path' => $confidential->file_path]))->assertOk();
        }

        // Yang TIDAK BERHAK (Biro Perpustakaan): diblokir di katalog, detail, download PDF, dan export Excel!
        $this->actingAs($blockedUser)->get(route('decrees.index'))
            ->assertOk()
            ->assertDontSee('099/SK-CONF/XII/2026');

        $this->actingAs($blockedUser)->get(route('decrees.show', $confidential))
            ->assertForbidden();

        $this->actingAs($blockedUser)->get(route('document.download', ['path' => $confidential->file_path]))
            ->assertForbidden();

        // Verifikasi Export Excel oleh Biro Perpustakaan tidak membocorkan SK Confidential
        $exportResponse = $this->actingAs($blockedUser)->get(route('decrees.export'));
        $exportResponse->assertOk();

        $tmp = tempnam(sys_get_temp_dir(), 'sk_xlsx_');
        file_put_contents($tmp, $exportResponse->streamedContent());
        $sheet = IOFactory::load($tmp)->getActiveSheet();
        @unlink($tmp);

        $this->assertNotSame('099/SK-CONF/XII/2026', $sheet->getCell('B5')->getValue());

        // Verifikasi Export Excel oleh Biro Keuangan (diizinkan) memuat SK Confidential tersebut
        $allowedExport = $this->actingAs($allowedUser)->get(route('decrees.export', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
        ]));
        $allowedExport->assertOk();

        $tmpAllowed = tempnam(sys_get_temp_dir(), 'sk_xlsx_ok_');
        file_put_contents($tmpAllowed, $allowedExport->streamedContent());
        $allowedSheet = IOFactory::load($tmpAllowed)->getActiveSheet();
        @unlink($tmpAllowed);

        $this->assertSame('099/SK-CONF/XII/2026', $allowedSheet->getCell('B5')->getValue());
        $this->assertSame('Confidential (Rahasia)', $allowedSheet->getCell('I5')->getValue());
    }

    public function test_publishing_replacement_decree_automatically_supersedes_old_decree(): void
    {
        Storage::fake('local');

        $staff = $this->userWithRole(Roles::STAFF);
        $bureau = Bureau::create(['name' => 'Biro Keuangan', 'code' => 'KEU']);
        $biro = $this->userWithRole(Roles::BIRO, $bureau);

        // Terbitkan SK Lama (2024)
        $this->actingAs($staff)->post(route('decrees.store'), [
            'decree_number' => '010/SK-REK/2024',
            'title' => 'Tarif Biaya Wisuda Tahun 2024',
            'category' => 'SK Keuangan',
            'issued_date' => '2024-06-01',
            'is_confidential' => '0',
            'file' => $this->fakePdf('wisuda-2024.pdf'),
        ]);
        $oldDecree = Decree::where('decree_number', '010/SK-REK/2024')->firstOrFail();
        $this->assertSame(DecreeStatus::VALIDITY_ACTIVE, $oldDecree->validity_status);

        // Biro mengajukan SK Baru (2026) yang menggantikan SK 2024
        $this->actingAs($biro)->post(route('decrees.store'), [
            'decree_number' => '025/SK-REK/2026',
            'title' => 'Tarif Biaya Wisuda Tahun 2026',
            'category' => 'SK Keuangan',
            'issued_date' => '2026-12-01',
            'is_confidential' => '0',
            'replaces_decree_id' => $oldDecree->id,
            'file' => $this->fakePdf('wisuda-2026.pdf'),
        ]);
        $newDecree = Decree::where('decree_number', '025/SK-REK/2026')->firstOrFail();

        // Sebelum disetujui, SK lama masih aktif!
        $this->assertSame(DecreeStatus::VALIDITY_ACTIVE, $oldDecree->fresh()->validity_status);

        // Setelah SK baru disetujui oleh Staf, SK lama otomatis menjadi Tidak Berlaku (Digantikan)
        $this->actingAs($staff)->post(route('decrees.approve', $newDecree))->assertRedirect();

        $oldDecree->refresh();
        $this->assertSame(DecreeStatus::VALIDITY_SUPERSEDED, $oldDecree->validity_status);

        // Membuka SK lama menampilkan banner peringatan + tautan ke SK Pengganti Terbaru
        $this->actingAs($biro)->get(route('decrees.show', $oldDecree))
            ->assertOk()
            ->assertSee('Tidak Berlaku (Digantikan)')
            ->assertSee('025/SK-REK/2026')
            ->assertSee('Lihat SK Pengganti Terbaru');

        // Filter default katalog menyembunyikan SK lama dan menampilkan info jumlah SK lama tersembunyi
        $this->actingAs($biro)->get(route('decrees.index'))
            ->assertOk()
            ->assertSee('025/SK-REK/2026')
            ->assertDontSee('010/SK-REK/2024')
            ->assertSee('1 SK lama / tidak berlaku');
    }
}
