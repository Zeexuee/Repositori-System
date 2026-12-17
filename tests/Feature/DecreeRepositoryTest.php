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
        $this->assertSame(DecreeStatus::DEFAULT_CATEGORY, $staffDecree->category);
        $this->assertNull($staffDecree->signer_official);
        $this->assertCount(1, $staffDecree->histories);

        // Konsumsi flash session milik Staf terlebih dahulu sebelum berganti user pada test
        $this->actingAs($staff)->get(route('decrees.show', $staffDecree))
            ->assertOk()
            ->assertDontSee('Pejabat Penandatangan')
            ->assertDontSee('SK Lainnya');

        // Biro lain langsung bisa melihat kartu Katalog SK Pusat/Sekretariat (SK 2026)
        // dan melihat daftar SK tersebut pada halaman terpisah /decrees/catalog/pusat/2026
        $this->actingAs($biroB)->get(route('decrees.index'))
            ->assertOk()
            ->assertSee('Pusat / Sekretariat')
            ->assertSee('SK 2026')
            ->assertDontSee('001/SK-REK/XII/2026');

        $this->actingAs($biroB)->get(route('decrees.catalog', ['bureauKey' => 'pusat', 'year' => '2026']))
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

        // Biro B BELUM boleh melihat SK Biro A yang masih pending_review baik di kartu Katalog maupun halaman Katalog Biro A
        $biroBCatalog = $this->actingAs($biroB)->get(route('decrees.index'))
            ->assertOk()
            ->assertDontSee('002/SK-BAAK/XII/2026')
            ->assertDontSee('Biro Akademik');
        $this->assertFalse(collect($biroBCatalog->viewData('catalogCards'))->contains('key', $bureauA->id));

        $biroAByBiroB = $this->actingAs($biroB)->get(route('decrees.catalog', ['bureauKey' => $bureauA->id]))
            ->assertOk()
            ->assertDontSee('002/SK-BAAK/XII/2026');
        $this->assertFalse($biroAByBiroB->viewData('decrees')->contains('id', $biroDecree->id));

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

    public function test_biro_editing_decree_logs_history_resubmits_before_acc_and_stays_approved_after_acc(): void
    {
        Storage::fake('local');

        $staff = $this->userWithRole(Roles::STAFF);
        $bureauA = Bureau::create(['name' => 'Biro SDM', 'code' => 'SDM']);
        $bureauB = Bureau::create(['name' => 'Biro Humas', 'code' => 'HUMAS']);
        $biroA = $this->userWithRole(Roles::BIRO, $bureauA);
        $biroB = $this->userWithRole(Roles::BIRO, $bureauB);

        // Biro A mengajukan SK baru -> diminta revisi oleh Staf -> Biro A memperbaiki -> kembali ke pending_review
        $this->actingAs($biroA)->post(route('decrees.store'), [
            'submission_type' => DecreeStatus::SUBMISSION_NEW_PROPOSAL,
            'title' => 'Pedoman Cuti Pegawai Draft',
            'file' => $this->fakePdf('cuti-draft.pdf'),
        ])->assertRedirect();

        $decree = Decree::where('title', 'Pedoman Cuti Pegawai Draft')->firstOrFail();
        $draftPath = $decree->file_path;

        $this->actingAs($staff)->post(route('decrees.request-revision', $decree), [
            'review_note' => 'Sesuaikan susunan judul draf.',
        ])->assertRedirect();

        $this->actingAs($biroA)->put(route('decrees.update', $decree), [
            'decree_number' => $decree->decree_number,
            'title' => 'Pedoman Cuti Pegawai v1',
            'issued_date' => '2026-12-03',
            'is_confidential' => '0',
            'file' => $this->fakePdf('cuti-v1.pdf'),
        ])->assertRedirect(route('decrees.show', $decree));

        $decree->refresh();
        $this->assertSame(DecreeStatus::APPROVAL_PENDING, $decree->approval_status);
        $this->assertSame(DecreeStatus::ACTION_RESUBMITTED, $decree->histories()->first()?->action);
        $this->assertSame($draftPath, $decree->histories()->first()?->previous_file_path);

        // Selama belum di-ACC, Biro B belum dapat mengakses pengajuan tersebut
        $this->actingAs($biroB)->get(route('decrees.show', $decree))->assertForbidden();

        $originalPath = $decree->file_path;

        // Staf meng-ACC pengajuan tersebut
        $this->actingAs($staff)->post(route('decrees.approve', $decree))->assertRedirect();
        $this->assertSame(DecreeStatus::APPROVAL_APPROVED, $decree->fresh()->approval_status);

        // Biro B tidak boleh mengedit SK milik Biro A
        $this->actingAs($biroB)->get(route('decrees.edit', $decree))->assertForbidden();

        // Setelah ACC, Biro A dapat melengkapi metadata & mengganti PDF resmi tanpa review ulang
        $this->actingAs($biroA)->put(route('decrees.update', $decree), [
            'decree_number' => '010/SK-SDM/XII/2026',
            'title' => 'Pedoman Cuti Pegawai Revisi Final',
            'issued_date' => '2026-12-03',
            'is_confidential' => '0',
            'change_note' => 'Melengkapi nomor resmi dan mengunggah PDF bertanda tangan.',
            'file' => $this->fakePdf('cuti-v2.pdf'),
        ])->assertRedirect(route('decrees.show', $decree));

        $decree->refresh();

        // Status tetap Terbit (approved) tanpa review ulang
        $this->assertSame(DecreeStatus::APPROVAL_APPROVED, $decree->approval_status);
        $this->assertSame('010/SK-SDM/XII/2026', $decree->decree_number);
        $this->assertSame('Pedoman Cuti Pegawai Revisi Final', $decree->title);
        $this->assertNotSame($originalPath, $decree->file_path);

        // Riwayat perubahan wajib mencatat diff kolom + arsip PDF versi sebelumnya
        $latestHistory = $decree->histories()->first();
        $this->assertNotNull($latestHistory);
        $this->assertSame(DecreeStatus::ACTION_UPDATED, $latestHistory->action);
        $this->assertSame($originalPath, $latestHistory->previous_file_path);
        $this->assertSame('cuti-v1.pdf', $latestHistory->previous_file_name);
        $this->assertSame('Pedoman Cuti Pegawai v1', $latestHistory->changes['title']['old']);
        $this->assertSame('Pedoman Cuti Pegawai Revisi Final', $latestHistory->changes['title']['new']);

        // Biro B tetap bisa melihat SK terbit, dan Staf tetap bisa mengunduh arsip PDF versi lama dari riwayat
        $this->actingAs($biroB)->get(route('decrees.show', $decree))->assertOk();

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

        // Yang TIDAK BERHAK (Biro Perpustakaan): diblokir di kartu katalog, halaman katalog biro, detail, download PDF, dan export Excel!
        $this->actingAs($blockedUser)->get(route('decrees.index'))
            ->assertOk()
            ->assertDontSee('099/SK-CONF/XII/2026')
            ->assertDontSee('Biro SDM');

        $this->actingAs($blockedUser)->get(route('decrees.catalog', ['bureauKey' => $ownerBureau->id]))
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
        $this->assertSame('Tanggal Ditetapkan', $allowedSheet->getCell('D4')->getValue());
        $this->assertSame('Confidential (Rahasia)', $allowedSheet->getCell('G5')->getValue());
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

        // Filter default halaman katalog terpisah menyembunyikan SK lama dan menampilkan info jumlah SK lama tersembunyi
        $this->actingAs($biro)->get(route('decrees.catalog', ['bureauKey' => $bureau->id]))
            ->assertOk()
            ->assertSee('025/SK-REK/2026')
            ->assertDontSee('010/SK-REK/2024');

        $this->actingAs($biro)->get(route('decrees.catalog', ['bureauKey' => 'pusat']))
            ->assertOk()
            ->assertDontSee('010/SK-REK/2024')
            ->assertSee('1 SK lama / tidak berlaku');
    }

    public function test_internal_decree_tabs_order_and_separate_bureau_year_catalog_pages(): void
    {
        Storage::fake('local');

        $staff = $this->userWithRole(Roles::STAFF);
        $bureauA = Bureau::create(['name' => 'Biro Akademik', 'code' => 'BAAK']);
        $bureauB = Bureau::create(['name' => 'Biro Keuangan', 'code' => 'KEU']);

        // Buat 2 SK Terbit untuk Biro Akademik (2023 & 2025) dan 1 SK Terbit untuk Biro Keuangan (2024)
        foreach ([
            ['number' => '001/SK-BAAK/2023', 'title' => 'Pedoman Akademik 2023', 'date' => '2023-03-10', 'bureau' => $bureauA->id],
            ['number' => '002/SK-BAAK/2025', 'title' => 'Pedoman Akademik 2025', 'date' => '2025-07-12', 'bureau' => $bureauA->id],
            ['number' => '003/SK-KEU/2024', 'title' => 'Standar Biaya 2024', 'date' => '2024-05-01', 'bureau' => $bureauB->id],
        ] as $item) {
            $this->actingAs($staff)->post(route('decrees.store'), [
                'decree_number' => $item['number'],
                'title' => $item['title'],
                'category' => 'SK Akademik',
                'issued_date' => $item['date'],
                'owner_bureau_id' => $item['bureau'],
                'is_confidential' => '0',
                'file' => $this->fakePdf(),
            ])->assertRedirect();
        }

        // 1. Default tab Staf adalah Menunggu Review dengan urutan tab: Menunggu Review -> Perlu Revisi -> Katalog SK Terbit
        $defaultResponse = $this->actingAs($staff)->get(route('decrees.index'));
        $defaultResponse->assertOk()
            ->assertSeeInOrder(['Menunggu Review', 'Perlu Revisi', 'Katalog SK Terbit']);
        $this->assertSame('pending', $defaultResponse->viewData('tab'));

        // 2. Tab Katalog SK menampilkan card per biro & per tahun, bukan daftar mentah semua SK
        $catalogTab = $this->actingAs($staff)->get(route('decrees.index', ['tab' => 'catalog']));
        $catalogTab->assertOk()
            ->assertSee('Biro Akademik')
            ->assertSee('Biro Keuangan')
            ->assertSee('SK 2023')
            ->assertSee('SK 2025')
            ->assertSee('SK 2024')
            ->assertDontSee('001/SK-BAAK/2023')
            ->assertDontSee('003/SK-KEU/2024');

        // 3. Halaman terpisah per biro & tahun hanya menampilkan data pilihan tersebut
        $this->actingAs($staff)
            ->get(route('decrees.catalog', ['bureauKey' => $bureauA->id, 'year' => '2023']))
            ->assertOk()
            ->assertSee('001/SK-BAAK/2023')
            ->assertDontSee('002/SK-BAAK/2025')
            ->assertDontSee('003/SK-KEU/2024');

        // 4. Halaman terpisah per biro (semua tahun) menampilkan semua SK biro tersebut saja
        $this->actingAs($staff)
            ->get(route('decrees.catalog', ['bureauKey' => $bureauA->id]))
            ->assertOk()
            ->assertSee('001/SK-BAAK/2023')
            ->assertSee('002/SK-BAAK/2025')
            ->assertDontSee('003/SK-KEU/2024');

        // 5. Bureau key tidak valid -> 404
        $this->actingAs($staff)
            ->get('/decrees/catalog/bukan-uuid-valid')
            ->assertNotFound();
    }

    public function test_my_submissions_tab_only_shows_unapproved_decrees_unless_searched_and_hides_filters(): void
    {
        Storage::fake('local');

        $staff = $this->userWithRole(Roles::STAFF);
        $bureau = Bureau::create(['name' => 'Biro SDM', 'code' => 'SDM']);
        $biro = $this->userWithRole(Roles::BIRO, $bureau);

        foreach ([
            ['number' => '101/SK-SDM/2026', 'title' => 'SK Menunggu Review'],
            ['number' => '102/SK-SDM/2026', 'title' => 'SK Perlu Revisi'],
            ['number' => '103/SK-SDM/2026', 'title' => 'SK Sudah Terbit Disetujui'],
        ] as $item) {
            $this->actingAs($biro)->post(route('decrees.store'), [
                'decree_number' => $item['number'],
                'title' => $item['title'],
                'category' => 'SK Kepegawaian / SDM',
                'issued_date' => '2026-12-10',
                'is_confidential' => '0',
                'file' => $this->fakePdf(),
            ])->assertRedirect();
        }

        $revisionDecree = Decree::where('decree_number', '102/SK-SDM/2026')->firstOrFail();
        $this->actingAs($staff)->post(route('decrees.request-revision', $revisionDecree), [
            'review_note' => 'Lengkapi lampiran.',
        ])->assertRedirect();

        $approvedDecree = Decree::where('decree_number', '103/SK-SDM/2026')->firstOrFail();
        $this->actingAs($staff)->post(route('decrees.approve', $approvedDecree))->assertRedirect();

        // SK bertanda tangan (signed_upload) tidak masuk daftar Pengajuan Biro Saya, baik default maupun saat dicari
        $this->actingAs($biro)->post(route('decrees.store'), [
            'submission_type' => DecreeStatus::SUBMISSION_SIGNED_UPLOAD,
            'decree_number' => '104/SK-SDM-TTD/2026',
            'title' => 'SK Resmi Langsung Terbit',
            'issued_date' => '2026-12-12',
            'is_confidential' => '0',
            'file' => $this->fakePdf(),
        ])->assertRedirect();

        // Konsumsi flash session milik Staf sebelum berganti ke akun Biro
        $this->actingAs($staff)->get(route('decrees.show', $approvedDecree))->assertOk();

        // Tanpa pencarian: hanya pengajuan SK baru (pending_review dan needs_revision) yang tampil; yang sudah di-ACC disembunyikan; filter dropdown tidak dirender
        $this->actingAs($biro)->get(route('decrees.index', ['tab' => 'my_submissions']))
            ->assertOk()
            ->assertSee('101/SK-SDM/2026')
            ->assertSee('102/SK-SDM/2026')
            ->assertDontSee('103/SK-SDM/2026')
            ->assertDontSee('104/SK-SDM-TTD/2026')
            ->assertDontSee('id="filter_year"', false)
            ->assertDontSee('id="filter_category"', false)
            ->assertDontSee('id="filter_bureau"', false)
            ->assertDontSee('id="filter_validity"', false)
            ->assertDontSee('id="filter_confidentiality"', false);

        // Dengan pencarian di search bar: pengajuan baru yang sudah di-ACC tetap ditemukan, sedangkan signed_upload tidak masuk tab pengajuan
        $this->actingAs($biro)->get(route('decrees.index', ['tab' => 'my_submissions', 'search' => '103/SK-SDM/2026']))
            ->assertOk()
            ->assertSee('103/SK-SDM/2026')
            ->assertDontSee('101/SK-SDM/2026');

        $signedDirectResponse = $this->actingAs($biro)
            ->get(route('decrees.index', ['tab' => 'my_submissions', 'search' => '104/SK-SDM-TTD/2026']))
            ->assertOk()
            ->assertDontSee('SK Resmi Langsung Terbit');

        $this->assertSame(0, $signedDirectResponse->viewData('decrees')->total());
    }

    public function test_replaceable_decree_search_endpoint_filters_and_respects_visibility_and_renders_on_create_and_edit(): void
    {
        Storage::fake('local');

        $staff = $this->userWithRole(Roles::STAFF);
        $bureauA = Bureau::create(['name' => 'Biro SDM', 'code' => 'SDM']);
        $bureauB = Bureau::create(['name' => 'Biro Perpustakaan', 'code' => 'PERPUS']);
        $biroA = $this->userWithRole(Roles::BIRO, $bureauA);
        $biroB = $this->userWithRole(Roles::BIRO, $bureauB);

        // 1. SK Terbit publik milik Biro SDM
        $this->actingAs($staff)->post(route('decrees.store'), [
            'decree_number' => '201/SK-SDM/2026',
            'title' => 'Pedoman Rekrutmen Pegawai',
            'category' => 'SK Kepegawaian / SDM',
            'issued_date' => '2026-11-01',
            'owner_bureau_id' => $bureauA->id,
            'is_confidential' => '0',
            'file' => $this->fakePdf(),
        ])->assertRedirect();

        // 2. SK Terbit confidential milik Biro SDM (tidak mengizinkan Biro Perpustakaan)
        $this->actingAs($staff)->post(route('decrees.store'), [
            'decree_number' => '202/SK-SDM-CONF/2026',
            'title' => 'Skala Gaji Internal Khusus',
            'category' => 'SK Keuangan',
            'issued_date' => '2026-11-05',
            'owner_bureau_id' => $bureauA->id,
            'is_confidential' => '1',
            'file' => $this->fakePdf(),
        ])->assertRedirect();

        // 3. SK Pending milik Biro SDM (belum terbit)
        $this->actingAs($biroA)->post(route('decrees.store'), [
            'decree_number' => '203/SK-SDM-PEND/2026',
            'title' => 'Draft Pengajuan Pending',
            'category' => 'SK Kepegawaian / SDM',
            'issued_date' => '2026-11-10',
            'is_confidential' => '0',
            'file' => $this->fakePdf(),
        ])->assertRedirect();

        $publicSdm = Decree::where('decree_number', '201/SK-SDM/2026')->firstOrFail();

        // Biro Perpustakaan mencari "201" -> ketemu SK publik; mencari "202" / "203" -> kosong (confidential & pending tidak bocor)
        $this->actingAs($biroB)
            ->getJson(route('decrees.replaceable-search', ['q' => 'Rekrutmen']))
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $publicSdm->id)
            ->assertJsonPath('items.0.decree_number', '201/SK-SDM/2026');

        $this->actingAs($biroB)
            ->getJson(route('decrees.replaceable-search', ['q' => '202/SK-SDM-CONF']))
            ->assertOk()
            ->assertJsonCount(0, 'items');

        $this->actingAs($biroB)
            ->getJson(route('decrees.replaceable-search', ['q' => '203/SK-SDM-PEND']))
            ->assertOk()
            ->assertJsonCount(0, 'items');

        // Staf bisa mencari SK confidential dan parameter exclude mengecualikan SK yang sedang diedit
        $this->actingAs($staff)
            ->getJson(route('decrees.replaceable-search', ['q' => '202/SK-SDM-CONF']))
            ->assertOk()
            ->assertJsonCount(1, 'items');

        $this->actingAs($staff)
            ->getJson(route('decrees.replaceable-search', ['q' => '201/SK-SDM', 'exclude' => $publicSdm->id]))
            ->assertOk()
            ->assertJsonCount(0, 'items');

        // Form create & edit merender combobox pencarian tanpa error
        $this->actingAs($staff)->get(route('decrees.create'))
            ->assertOk()
            ->assertSee('id="replaces_decree_search"', false)
            ->assertSee('name="replaces_decree_id"', false)
            ->assertSee('decrees\/replaceable-search', false);

        $this->actingAs($staff)->get(route('decrees.edit', $publicSdm))
            ->assertOk()
            ->assertSee('id="replaces_decree_search"', false)
            ->assertSee('name="replaces_decree_id"', false)
            ->assertDontSee('name="category"', false)
            ->assertDontSee('name="signer_official"', false);
    }

    public function test_biro_signed_upload_publishes_directly_for_own_bureau_and_edits_stay_approved(): void
    {
        Storage::fake('local');

        $bureauA = Bureau::create(['name' => 'Biro Akademik', 'code' => 'BAAK']);
        $bureauB = Bureau::create(['name' => 'Biro Keuangan', 'code' => 'KEU']);
        $biroA = $this->userWithRole(Roles::BIRO, $bureauA);
        $biroB = $this->userWithRole(Roles::BIRO, $bureauB);

        // Biro A langsung mengunggah SK resmi bertanda tangan tanpa mengisi kategori opsional
        // serta mencoba mengisi owner_bureau_id milik Biro B (harus dipaksa ke biro sendiri)
        $this->actingAs($biroA)->post(route('decrees.store'), [
            'submission_type' => DecreeStatus::SUBMISSION_SIGNED_UPLOAD,
            'decree_number' => '777/SK-BAAK/XII/2026',
            'title' => 'SK Resmi Langsung Terbit Biro',
            'issued_date' => '2026-12-10',
            'owner_bureau_id' => $bureauB->id,
            'is_confidential' => '0',
            'file' => $this->fakePdf('sk-ttd-baak.pdf'),
            'attachments' => [
                UploadedFile::fake()->create('lampiran-baak.pdf', 50, 'application/pdf'),
            ],
        ])->assertRedirect();

        $decree = Decree::where('decree_number', '777/SK-BAAK/XII/2026')->firstOrFail();

        $this->assertSame(DecreeStatus::SUBMISSION_SIGNED_UPLOAD, $decree->submission_type);
        $this->assertSame(DecreeStatus::APPROVAL_APPROVED, $decree->approval_status);
        $this->assertSame($bureauA->id, $decree->owner_bureau_id);
        $this->assertSame(DecreeStatus::DEFAULT_CATEGORY, $decree->category);
        $this->assertNull($decree->reviewed_by);
        $this->assertCount(1, $decree->attachments);

        // Biro lain langsung dapat mengakses SK tersebut di repositori
        $this->actingAs($biroB)->get(route('decrees.show', $decree))
            ->assertOk()
            ->assertSee('777/SK-BAAK/XII/2026');

        // Ketika Biro A mengedit SK bertanda tangan miliknya (termasuk ganti PDF), status tetap Terbit dan riwayat tercatat
        $originalPath = $decree->file_path;
        $this->actingAs($biroA)->put(route('decrees.update', $decree), [
            'decree_number' => '777/SK-BAAK/XII/2026',
            'title' => 'SK Resmi Langsung Terbit Biro (Revisi Metadata)',
            'issued_date' => '2026-12-10',
            'is_confidential' => '0',
            'file' => $this->fakePdf('sk-ttd-baak-v2.pdf'),
        ])->assertRedirect();

        $decree->refresh();
        $this->assertSame(DecreeStatus::APPROVAL_APPROVED, $decree->approval_status);
        $this->assertSame('SK Resmi Langsung Terbit Biro (Revisi Metadata)', $decree->title);

        $updateHistory = $decree->histories()->where('action', DecreeStatus::ACTION_UPDATED)->first();
        $this->assertNotNull($updateHistory);
        $this->assertSame($originalPath, $updateHistory->previous_file_path);

        // Menghapus lampiran oleh Biro A pada signed_upload juga tetap mempertahankan status Terbit
        $attachment = $decree->attachments()->firstOrFail();
        $this->actingAs($biroA)
            ->delete(route('decrees.attachments.destroy', [$decree, $attachment]))
            ->assertRedirect();

        $decree->refresh();
        $this->assertSame(DecreeStatus::APPROVAL_APPROVED, $decree->approval_status);
        $this->assertCount(0, $decree->attachments);
    }

    public function test_signed_upload_requires_decree_number(): void
    {
        Storage::fake('local');

        $bureau = Bureau::create(['name' => 'Biro Akademik', 'code' => 'BAAK']);
        $biro = $this->userWithRole(Roles::BIRO, $bureau);

        $this->actingAs($biro)->post(route('decrees.store'), [
            'submission_type' => DecreeStatus::SUBMISSION_SIGNED_UPLOAD,
            'decree_number' => '',
            'title' => 'SK Tanpa Nomor Seharusnya Ditolak',
            'issued_date' => '2026-12-10',
            'is_confidential' => '0',
            'file' => $this->fakePdf(),
        ])->assertSessionHasErrors('decree_number');
    }

    public function test_new_proposal_allows_optional_number_and_approve_can_finalize_number_and_final_file(): void
    {
        Storage::fake('local');

        $staff = $this->userWithRole(Roles::STAFF);
        $bureau = Bureau::create(['name' => 'Biro Kemahasiswaan', 'code' => 'BKM']);
        $biro = $this->userWithRole(Roles::BIRO, $bureau);

        // Pengajuan SK baru pertama tanpa mengisi Nomor SK -> kode USULAN-2026-0001
        $this->actingAs($biro)->post(route('decrees.store'), [
            'submission_type' => DecreeStatus::SUBMISSION_NEW_PROPOSAL,
            'decree_number' => '',
            'title' => 'Usulan Kebijakan Beasiswa Prestasi',
            'issued_date' => '2026-12-15',
            'is_confidential' => '0',
            'file' => $this->fakePdf('draf-usulan-1.pdf'),
        ])->assertRedirect();

        $proposal1 = Decree::where('title', 'Usulan Kebijakan Beasiswa Prestasi')->firstOrFail();
        $this->assertSame(DecreeStatus::SUBMISSION_NEW_PROPOSAL, $proposal1->submission_type);
        $this->assertSame(DecreeStatus::APPROVAL_PENDING, $proposal1->approval_status);
        $this->assertTrue($proposal1->hasTemporaryProposalNumber());
        $this->assertSame('USULAN-2026-0001', $proposal1->decree_number);
        $this->assertSame(DecreeStatus::DEFAULT_CATEGORY, $proposal1->category);

        // Pengajuan kedua tanpa Nomor SK mendapatkan nomor urut berikutnya
        $this->actingAs($biro)->post(route('decrees.store'), [
            'submission_type' => DecreeStatus::SUBMISSION_NEW_PROPOSAL,
            'decree_number' => '',
            'title' => 'Usulan Tata Tertib Wisuda',
            'issued_date' => '2026-12-16',
            'is_confidential' => '0',
            'file' => $this->fakePdf('draf-usulan-2.pdf'),
        ])->assertRedirect();

        $proposal2 = Decree::where('title', 'Usulan Tata Tertib Wisuda')->firstOrFail();
        $this->assertSame('USULAN-2026-0002', $proposal2->decree_number);

        $draftPath = $proposal1->file_path;

        // Staf menyetujui pengajuan SK baru sambil menetapkan nomor resmi dan mengunggah PDF final bertanda tangan
        $this->actingAs($staff)->post(route('decrees.approve', $proposal1), [
            'decree_number' => '888/SK-REK/XII/2026',
            'final_file' => $this->fakePdf('sk-final-ttd.pdf'),
            'review_note' => 'Disetujui dengan penetapan nomor resmi dan berkas bertanda tangan.',
        ])->assertRedirect();

        $proposal1->refresh();
        $this->assertSame(DecreeStatus::APPROVAL_APPROVED, $proposal1->approval_status);
        $this->assertSame('888/SK-REK/XII/2026', $proposal1->decree_number);
        $this->assertFalse($proposal1->hasTemporaryProposalNumber());
        $this->assertSame('sk-final-ttd.pdf', $proposal1->file_name);

        $approveHistory = $proposal1->histories()->where('action', DecreeStatus::ACTION_APPROVED)->first();
        $this->assertNotNull($approveHistory);
        $this->assertSame($draftPath, $approveHistory->previous_file_path);
        $this->assertSame('draf-usulan-1.pdf', $approveHistory->previous_file_name);
        $this->assertSame('USULAN-2026-0001', $approveHistory->changes['decree_number']['old'] ?? null);
        $this->assertSame('888/SK-REK/XII/2026', $approveHistory->changes['decree_number']['new'] ?? null);
    }

    public function test_upload_and_proposal_forms_render_as_separate_dedicated_pages(): void
    {
        $bureau = Bureau::create(['name' => 'Biro Umum', 'code' => 'UMUM']);
        $biro = $this->userWithRole(Roles::BIRO, $bureau);

        // Halaman khusus Upload SK Bertanda Tangan (/decrees/create)
        $this->actingAs($biro)
            ->get(route('decrees.create'))
            ->assertOk()
            ->assertSee('Upload SK Bertanda Tangan')
            ->assertSee('name="submission_type" value="signed_upload"', false)
            ->assertDontSee('Kirim Pengajuan SK Baru')
            ->assertDontSee('name="category"', false)
            ->assertDontSee('name="signer_official"', false);

        // Halaman khusus Ajukan SK Baru (/decrees/propose) — hanya input ringkas nama & PDF draf
        $this->actingAs($biro)
            ->get(route('decrees.propose'))
            ->assertOk()
            ->assertSee('Ajukan SK Baru')
            ->assertSee('name="submission_type" value="new_proposal"', false)
            ->assertSee('name="title"', false)
            ->assertSee('name="file"', false)
            ->assertDontSee('name="decree_number"', false)
            ->assertDontSee('name="issued_date"', false)
            ->assertDontSee('name="replaces_decree_id"', false)
            ->assertDontSee('name="summary"', false)
            ->assertDontSee('Upload &amp; Terbitkan SK', false)
            ->assertDontSee('name="category"', false)
            ->assertDontSee('name="signer_official"', false);

        // Tautan lama ?mode=new_proposal diarahkan ke halaman terpisah /decrees/propose
        $this->actingAs($biro)
            ->get(route('decrees.create', ['mode' => 'new_proposal']))
            ->assertRedirect(route('decrees.propose'));
    }

    public function test_simple_new_proposal_prompts_and_allows_metadata_completion_after_acc(): void
    {
        Storage::fake('local');

        $staff = $this->userWithRole(Roles::STAFF);
        $bureau = Bureau::create(['name' => 'Biro Penjaminan Mutu', 'code' => 'BPM']);
        $biro = $this->userWithRole(Roles::BIRO, $bureau);

        // 1. Biro mengirim pengajuan SK baru hanya dengan nama dan berkas PDF draf
        $this->actingAs($biro)->post(route('decrees.store'), [
            'submission_type' => DecreeStatus::SUBMISSION_NEW_PROPOSAL,
            'title' => 'Usulan Standar Mutu Pembelajaran',
            'file' => $this->fakePdf('draf-mutu.pdf'),
        ])->assertRedirect();

        $proposal = Decree::where('title', 'Usulan Standar Mutu Pembelajaran')->firstOrFail();
        $this->assertSame(DecreeStatus::APPROVAL_PENDING, $proposal->approval_status);
        $this->assertTrue($proposal->hasTemporaryProposalNumber());

        // 2. Staf menyetujui (ACC) langsung tanpa mengisi nomor resmi
        $this->actingAs($staff)->post(route('decrees.approve', $proposal))
            ->assertRedirect(route('decrees.show', $proposal));

        // 3. Halaman detail & edit menampilkan panduan melengkapi metadata setelah ACC
        $this->actingAs($biro)->get(route('decrees.show', $proposal))
            ->assertOk()
            ->assertSee('Lengkapi Metadata SK');

        $this->actingAs($biro)->get(route('decrees.edit', $proposal))
            ->assertOk()
            ->assertSee('Pengajuan SK Ini Sudah Di-ACC')
            ->assertSee('Simpan Metadata SK');

        // 4. Biro melengkapi metadata lengkap, nomor resmi, dan PDF bertanda tangan tanpa mengulang review
        $this->actingAs($biro)->put(route('decrees.update', $proposal), [
            'decree_number' => '901/SK-BPM/XII/2026',
            'title' => 'Standar Mutu Pembelajaran Kampus',
            'issued_date' => '2026-12-17',
            'effective_date' => '2027-01-01',
            'summary' => 'Standar mutu resmi yang telah disahkan.',
            'is_confidential' => '0',
            'file' => $this->fakePdf('mutu-final-ttd.pdf'),
        ])->assertRedirect(route('decrees.show', $proposal));

        $proposal->refresh();
        $this->assertSame(DecreeStatus::APPROVAL_APPROVED, $proposal->approval_status);
        $this->assertSame('901/SK-BPM/XII/2026', $proposal->decree_number);
        $this->assertFalse($proposal->hasTemporaryProposalNumber());
        $this->assertSame('Standar mutu resmi yang telah disahkan.', $proposal->summary);
        $this->assertSame('mutu-final-ttd.pdf', $proposal->file_name);
    }

    public function test_pending_and_revision_tabs_hide_filters_and_never_display_approved_decrees(): void
    {
        Storage::fake('local');

        $staff = $this->userWithRole(Roles::STAFF);
        $bureau = Bureau::create(['name' => 'Biro Operasional', 'code' => 'OPS']);
        $biro = $this->userWithRole(Roles::BIRO, $bureau);

        // 1. Pengajuan masih Menunggu Review
        $this->actingAs($biro)->post(route('decrees.store'), [
            'submission_type' => DecreeStatus::SUBMISSION_NEW_PROPOSAL,
            'title' => 'Usulan Pending Antrean',
            'file' => $this->fakePdf('pending.pdf'),
        ])->assertRedirect();

        // 2. Pengajuan perlu Revisi
        $this->actingAs($biro)->post(route('decrees.store'), [
            'submission_type' => DecreeStatus::SUBMISSION_NEW_PROPOSAL,
            'title' => 'Usulan Perlu Revisi',
            'file' => $this->fakePdf('revisi.pdf'),
        ])->assertRedirect();
        $revDecree = Decree::where('title', 'Usulan Perlu Revisi')->firstOrFail();
        $this->actingAs($staff)->post(route('decrees.request-revision', $revDecree), [
            'review_note' => 'Mohon perbaiki redaksi judul.',
        ])->assertRedirect();

        // 3. Pengajuan baru yang sudah ACC + 4. SK bertanda tangan langsung Terbit
        $this->actingAs($biro)->post(route('decrees.store'), [
            'submission_type' => DecreeStatus::SUBMISSION_NEW_PROPOSAL,
            'title' => 'Usulan Sudah ACC Terbit',
            'file' => $this->fakePdf('acc-proposal.pdf'),
        ])->assertRedirect();
        $approvedProposal = Decree::where('title', 'Usulan Sudah ACC Terbit')->firstOrFail();
        $this->actingAs($staff)->post(route('decrees.approve', $approvedProposal))->assertRedirect();

        $this->actingAs($biro)->post(route('decrees.store'), [
            'submission_type' => DecreeStatus::SUBMISSION_SIGNED_UPLOAD,
            'decree_number' => '321/SK-OPS/XII/2026',
            'title' => 'SK Bertanda Tangan Terbit',
            'issued_date' => '2026-12-17',
            'file' => $this->fakePdf('signed-terbit.pdf'),
        ])->assertRedirect();

        // Tab pending: tidak menampilkan dropdown filter dan tidak pernah menampilkan dokumen ACC
        $this->actingAs($staff)->get(route('decrees.index', ['tab' => 'pending']))
            ->assertOk()
            ->assertSee('Usulan Pending Antrean')
            ->assertDontSee('Usulan Perlu Revisi')
            ->assertDontSee('Usulan Sudah ACC Terbit')
            ->assertDontSee('SK Bertanda Tangan Terbit')
            ->assertDontSee('id="filter_year"', false)
            ->assertDontSee('id="filter_bureau"', false)
            ->assertDontSee('id="filter_validity"', false)
            ->assertDontSee('id="filter_confidentiality"', false);

        // Pencarian pada tab pending tetap mengecualikan dokumen yang sudah ACC
        $pendingSearch = $this->actingAs($staff)
            ->get(route('decrees.index', ['tab' => 'pending', 'search' => 'Terbit']))
            ->assertOk()
            ->assertDontSee('Usulan Sudah ACC Terbit')
            ->assertDontSee('SK Bertanda Tangan Terbit');
        $this->assertSame(0, $pendingSearch->viewData('decrees')->total());

        // Tab revision: tidak menampilkan dropdown filter dan tidak pernah menampilkan dokumen ACC
        $this->actingAs($staff)->get(route('decrees.index', ['tab' => 'revision']))
            ->assertOk()
            ->assertSee('Usulan Perlu Revisi')
            ->assertDontSee('Usulan Pending Antrean')
            ->assertDontSee('Usulan Sudah ACC Terbit')
            ->assertDontSee('SK Bertanda Tangan Terbit')
            ->assertDontSee('id="filter_year"', false)
            ->assertDontSee('id="filter_bureau"', false)
            ->assertDontSee('id="filter_validity"', false)
            ->assertDontSee('id="filter_confidentiality"', false);

        // Pencarian pada tab revision tetap mengecualikan dokumen yang sudah ACC
        $revisionSearch = $this->actingAs($staff)
            ->get(route('decrees.index', ['tab' => 'revision', 'search' => 'Terbit']))
            ->assertOk()
            ->assertDontSee('Usulan Sudah ACC Terbit')
            ->assertDontSee('SK Bertanda Tangan Terbit');
        $this->assertSame(0, $revisionSearch->viewData('decrees')->total());
    }

    public function test_propose_button_and_page_are_only_visible_to_biro_and_hidden_for_staff_and_master(): void
    {
        $staff = $this->userWithRole(Roles::STAFF);
        $master = $this->userWithRole(Roles::MASTER);
        $bureau = Bureau::create(['name' => 'Biro Layanan', 'code' => 'LAY']);
        $biro = $this->userWithRole(Roles::BIRO, $bureau);

        // Staf & Direksi hanya melihat "+ Upload SK", tidak melihat "+ Ajukan SK Baru" dan dilarang akses /decrees/propose
        foreach ([$staff, $master] as $internalUser) {
            $this->actingAs($internalUser)->get(route('decrees.index'))
                ->assertOk()
                ->assertSee('+ Upload SK')
                ->assertDontSee('+ Ajukan SK Baru');

            $this->actingAs($internalUser)->get(route('decrees.catalog', ['bureauKey' => $bureau->id]))
                ->assertOk()
                ->assertSee('+ Upload SK')
                ->assertDontSee('+ Ajukan SK Baru');

            $this->actingAs($internalUser)->get(route('decrees.propose'))
                ->assertForbidden();
        }

        // Akun Biro melihat kedua tombol "+ Upload SK" dan "+ Ajukan SK Baru", serta dapat membuka /decrees/propose
        $this->actingAs($biro)->get(route('decrees.index'))
            ->assertOk()
            ->assertSee('+ Upload SK')
            ->assertSee('+ Ajukan SK Baru');

        $this->actingAs($biro)->get(route('decrees.catalog', ['bureauKey' => $bureau->id]))
            ->assertOk()
            ->assertSee('+ Upload SK')
            ->assertSee('+ Ajukan SK Baru');

        $this->actingAs($biro)->get(route('decrees.propose'))
            ->assertOk();
    }
}
