<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bureau;
use App\Models\Decree;
use App\Models\DecreeAttachment;
use App\Models\User;
use App\Support\DecreeStatus;
use App\Support\MaintenanceManager;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PublicDecreeApiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY_PRIMARY = 'sk_portal_primary_test_key_1234567890';

    private const KEY_SECONDARY = 'sk_node_worker_secondary_key_0987654321';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'decree_api.keys' => [self::KEY_PRIMARY, self::KEY_SECONDARY],
            'decree_api.signed_url_ttl_minutes' => 30,
            'decree_api.rate_limit_per_minute' => 120,
            'decree_api.file_rate_limit_per_minute' => 60,
        ]);

        MaintenanceManager::disable();
        if (file_exists(MaintenanceManager::stateFilePath())) {
            @unlink(MaintenanceManager::stateFilePath());
        }
    }

    protected function tearDown(): void
    {
        MaintenanceManager::disable();
        if (file_exists(MaintenanceManager::stateFilePath())) {
            @unlink(MaintenanceManager::stateFilePath());
        }

        parent::tearDown();
    }

    private function createStaffUser(): User
    {
        $role = Role::firstOrCreate(['name' => Roles::STAFF]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createDecreeRecord(User $creator, array $overrides = []): Decree
    {
        $path = $overrides['file_path'] ?? 'decrees/2026/12/sk-sample-'.uniqid().'.pdf';
        if (! Storage::disk('local')->exists($path)) {
            Storage::disk('local')->put($path, '%PDF-1.4 dummy decree pdf content');
        }

        return Decree::create(array_merge([
            'decree_number' => '001/SK-REK/XII/2026-'.uniqid(),
            'title' => 'Penetapan Pedoman Akademik Kampus',
            'category' => 'SK Akademik',
            'signer_official' => 'Rektor',
            'issued_date' => '2026-12-01',
            'effective_date' => '2026-12-02',
            'expired_date' => null,
            'summary' => 'Ringkasan publik SK kampus.',
            'file_path' => $path,
            'file_name' => 'pedoman-akademik.pdf',
            'file_size' => 2048,
            'mime_type' => 'application/pdf',
            'approval_status' => DecreeStatus::APPROVAL_APPROVED,
            'review_note' => 'Catatan internal reviewer tidak boleh bocor.',
            'reviewed_by' => $creator->id,
            'reviewed_at' => now(),
            'validity_status' => DecreeStatus::VALIDITY_ACTIVE,
            'is_confidential' => false,
            'owner_bureau_id' => null,
            'created_by' => $creator->id,
            'updated_by' => $creator->id,
        ], $overrides));
    }

    public function test_api_fails_closed_when_unconfigured_and_supports_multi_key_headers(): void
    {
        config(['decree_api.keys' => []]);

        $this->getJson('/api/v1/status')
            ->assertStatus(503)
            ->assertJson([
                'success' => false,
                'error' => 'api_not_configured',
            ]);

        config(['decree_api.keys' => [self::KEY_PRIMARY, self::KEY_SECONDARY]]);

        // Tanpa API Key -> 401
        $this->getJson('/api/v1/status')
            ->assertStatus(401)
            ->assertJson([
                'success' => false,
                'error' => 'unauthorized',
            ]);

        // Key salah -> 401
        $this->getJson('/api/v1/status', ['X-API-Key' => 'invalid_key'])
            ->assertStatus(401);

        // Key pertama via X-API-Key -> 200
        $this->getJson('/api/v1/status', ['X-API-Key' => self::KEY_PRIMARY])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'online',
                'maintenance' => false,
            ]);

        // Key kedua via Authorization Bearer -> 200
        $this->getJson('/api/v1/status', ['Authorization' => 'Bearer '.self::KEY_SECONDARY])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'online',
            ]);
    }

    public function test_status_and_filters_only_expose_approved_non_confidential_metadata(): void
    {
        Storage::fake('local');
        $staff = $this->createStaffUser();

        $activeBureau = Bureau::create(['name' => 'Biro Akademik', 'code' => 'BAAK', 'is_active' => true]);
        Bureau::create(['name' => 'Biro Nonaktif Lama', 'code' => 'OLD', 'is_active' => false]);

        // 1. SK Publik Terbit (Satu-satunya yang boleh dihitung)
        $this->createDecreeRecord($staff, [
            'decree_number' => '100/SK-PUB/2026',
            'category' => 'SK Akademik',
            'issued_date' => '2026-05-10',
            'owner_bureau_id' => $activeBureau->id,
            'approval_status' => DecreeStatus::APPROVAL_APPROVED,
            'is_confidential' => false,
        ]);

        // 2. SK Confidential Terbit (Harus tersembunyi)
        $this->createDecreeRecord($staff, [
            'decree_number' => '101/SK-CONF/2025',
            'category' => 'SK Rahasia SDM',
            'issued_date' => '2025-04-10',
            'approval_status' => DecreeStatus::APPROVAL_APPROVED,
            'is_confidential' => true,
        ]);

        // 3. SK Pending Review (Harus tersembunyi)
        $this->createDecreeRecord($staff, [
            'decree_number' => '102/SK-PEND/2024',
            'category' => 'SK Draft Biro',
            'issued_date' => '2024-03-10',
            'approval_status' => DecreeStatus::APPROVAL_PENDING,
            'is_confidential' => false,
        ]);

        // 4. SK Needs Revision (Harus tersembunyi)
        $this->createDecreeRecord($staff, [
            'decree_number' => '103/SK-REV/2023',
            'category' => 'SK Revisi',
            'issued_date' => '2023-02-10',
            'approval_status' => DecreeStatus::APPROVAL_NEEDS_REVISION,
            'is_confidential' => false,
        ]);

        // 5. SK Soft-Deleted (Harus tersembunyi)
        $deleted = $this->createDecreeRecord($staff, [
            'decree_number' => '104/SK-DEL/2022',
            'category' => 'SK Terhapus',
            'issued_date' => '2022-01-10',
            'approval_status' => DecreeStatus::APPROVAL_APPROVED,
            'is_confidential' => false,
        ]);
        $deleted->delete();

        $headers = ['X-API-Key' => self::KEY_PRIMARY];

        $this->getJson('/api/v1/status', $headers)
            ->assertOk()
            ->assertJsonPath('total_public_decrees', 1)
            ->assertJsonPath('status', 'online')
            ->assertJsonPath('maintenance', false);

        $filtersResponse = $this->getJson('/api/v1/decrees/filters', $headers)
            ->assertOk();

        $this->assertSame([2026], $filtersResponse->json('data.years'));
        $this->assertArrayNotHasKey('categories', $filtersResponse->json('data'));
        $this->assertCount(1, $filtersResponse->json('data.bureaus'));
        $this->assertSame('BAAK', $filtersResponse->json('data.bureaus.0.code'));
    }

    public function test_catalog_and_detail_strictly_hide_non_public_decrees_and_internal_fields(): void
    {
        Storage::fake('local');
        $staff = $this->createStaffUser();
        $bureau = Bureau::create(['name' => 'Biro Umum', 'code' => 'BUK']);

        $confidentialOld = $this->createDecreeRecord($staff, [
            'decree_number' => '010/SK-CONF/2025',
            'title' => 'SK Rahasia Lama',
            'is_confidential' => true,
            'approval_status' => DecreeStatus::APPROVAL_APPROVED,
        ]);

        $publicDecree = $this->createDecreeRecord($staff, [
            'decree_number' => '020/SK-PUB/2026',
            'title' => 'SK Publik Pengganti',
            'owner_bureau_id' => $bureau->id,
            'replaces_decree_id' => $confidentialOld->id,
            'is_confidential' => false,
            'approval_status' => DecreeStatus::APPROVAL_APPROVED,
        ]);

        $pendingDecree = $this->createDecreeRecord($staff, [
            'decree_number' => '021/SK-PENDING/2026',
            'title' => 'SK Menunggu Persetujuan',
            'is_confidential' => false,
            'approval_status' => DecreeStatus::APPROVAL_PENDING,
        ]);

        $headers = ['X-API-Key' => self::KEY_PRIMARY];

        // Katalog hanya menampilkan 1 SK publik terbit
        $list = $this->getJson('/api/v1/decrees?validity=all', $headers)
            ->assertOk();

        $this->assertSame(1, $list->json('meta.total'));
        $this->assertSame($publicDecree->id, $list->json('data.0.id'));

        // Akses langsung UUID SK Confidential & Pending harus 404
        $this->getJson("/api/v1/decrees/{$confidentialOld->id}", $headers)->assertNotFound();
        $this->getJson("/api/v1/decrees/{$pendingDecree->id}", $headers)->assertNotFound();

        // Detail SK Publik berhasil, menyembunyikan kolom internal & menyembunyikan rujukan ke SK Confidential
        $detail = $this->getJson("/api/v1/decrees/{$publicDecree->id}", $headers)
            ->assertOk();

        $payload = $detail->json('data');
        $this->assertSame('020/SK-PUB/2026', $payload['decree_number']);
        $this->assertSame('BUK', $payload['owner_bureau']['code']);
        $this->assertNull($payload['replaced_decree'], 'Relasi ke SK Confidential tidak boleh bocor di API publik.');

        $forbiddenKeys = [
            'category',
            'signer_official',
            'file_path',
            'review_note',
            'created_by',
            'updated_by',
            'reviewed_by',
            'reviewed_at',
            'is_confidential',
            'approval_status',
            'histories',
        ];

        foreach ($forbiddenKeys as $forbiddenKey) {
            $this->assertArrayNotHasKey($forbiddenKey, $payload);
        }
    }

    public function test_filtering_search_and_validity_with_inactive_matching_count(): void
    {
        Storage::fake('local');
        $staff = $this->createStaffUser();
        $bureauA = Bureau::create(['name' => 'Biro Akademik', 'code' => 'BAAK']);
        $bureauB = Bureau::create(['name' => 'Biro Kemahasiswaan', 'code' => 'BKM']);

        $supersededOld = $this->createDecreeRecord($staff, [
            'decree_number' => '001/SK-BEA/2024',
            'title' => 'Pedoman Beasiswa Prestasi 2024',
            'category' => 'SK Kemahasiswaan',
            'issued_date' => '2024-06-01',
            'validity_status' => DecreeStatus::VALIDITY_SUPERSEDED,
            'owner_bureau_id' => $bureauB->id,
        ]);

        $activeNew = $this->createDecreeRecord($staff, [
            'decree_number' => '002/SK-BEA/2026',
            'title' => 'Pedoman Beasiswa Prestasi 2026',
            'category' => 'SK Kemahasiswaan',
            'issued_date' => '2026-06-01',
            'validity_status' => DecreeStatus::VALIDITY_ACTIVE,
            'replaces_decree_id' => $supersededOld->id,
            'owner_bureau_id' => $bureauB->id,
        ]);

        $expiredByDate = $this->createDecreeRecord($staff, [
            'decree_number' => '003/SK-PAN/2025',
            'title' => 'Panitia Beasiswa Sementara',
            'category' => 'SK Kepanitiaan',
            'issued_date' => '2025-01-10',
            'expired_date' => now()->subDays(5)->toDateString(),
            'validity_status' => DecreeStatus::VALIDITY_ACTIVE,
            'owner_bureau_id' => $bureauA->id,
        ]);

        $headers = ['X-API-Key' => self::KEY_PRIMARY];

        // Default validity = active -> hanya mengembalikan $activeNew, tetapi menghitung 2 SK tidak berlaku yang cocok pencarian "Beasiswa"
        $activeSearch = $this->getJson('/api/v1/decrees?search=Beasiswa', $headers)
            ->assertOk();

        $this->assertSame(1, $activeSearch->json('meta.total'));
        $this->assertSame($activeNew->id, $activeSearch->json('data.0.id'));
        $this->assertSame(2, $activeSearch->json('meta.inactive_matching_count'));

        // validity = inactive -> mengembalikan 2 SK (superseded + expired_date lewat)
        $inactiveRes = $this->getJson('/api/v1/decrees?search=Beasiswa&validity=inactive', $headers)
            ->assertOk();
        $this->assertSame(2, $inactiveRes->json('meta.total'));

        // Cek relasi superseded_by pada SK lama yang terbit publik
        $oldDetail = $this->getJson("/api/v1/decrees/{$supersededOld->id}", $headers)
            ->assertOk();
        $this->assertSame($activeNew->id, $oldDetail->json('data.superseded_by.id'));
        $this->assertSame($supersededOld->id, $this->getJson("/api/v1/decrees/{$activeNew->id}", $headers)->json('data.replaced_decree.id'));

        // Filter spesifik year & bureau_id
        $filtered = $this->getJson("/api/v1/decrees?validity=all&year=2025&bureau_id={$bureauA->id}", $headers)
            ->assertOk();
        $this->assertSame(1, $filtered->json('meta.total'));
        $this->assertSame($expiredByDate->id, $filtered->json('data.0.id'));
    }

    public function test_dual_mode_file_and_attachment_streaming_plus_instant_revocation(): void
    {
        Storage::fake('local');
        $staff = $this->createStaffUser();

        $mainPath = 'decrees/2026/12/sk-utama.pdf';
        Storage::disk('local')->put($mainPath, '%PDF-1.4 main public decree content');

        $attPath = 'decrees/attachments/2026/12/lampiran-tabel.pdf';
        Storage::disk('local')->put($attPath, '%PDF-1.4 attachment public content');

        $decree = $this->createDecreeRecord($staff, [
            'file_path' => $mainPath,
            'file_name' => 'SK-Utama-2026.pdf',
        ]);

        $attachment = DecreeAttachment::create([
            'decree_id' => $decree->id,
            'file_path' => $attPath,
            'file_name' => 'Lampiran-Daftar-Penerima.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
            'uploaded_by' => $staff->id,
        ]);

        $detail = $this->getJson("/api/v1/decrees/{$decree->id}", ['X-API-Key' => self::KEY_PRIMARY])
            ->assertOk();

        $previewUrl = (string) $detail->json('data.file.preview_url');
        $downloadUrl = (string) $detail->json('data.file.download_url');
        $directPath = (string) $detail->json('data.file.direct_stream_path');

        $attDownloadUrl = (string) $detail->json('data.attachments.0.download_url');
        $attDirectPath = (string) $detail->json('data.attachments.0.direct_stream_path');

        // 1. Mode A: Temporary Signed URL TANPA header X-API-Key (untuk iframe / unduh browser langsung)
        $previewResp = $this->get($previewUrl);
        $previewResp->assertOk();
        $this->assertStringContainsString('inline', (string) $previewResp->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $previewResp->headers->get('X-Content-Type-Options'));

        $downloadResp = $this->get($downloadUrl);
        $downloadResp->assertOk();
        $this->assertStringContainsString('attachment', (string) $downloadResp->headers->get('Content-Disposition'));

        $this->get($attDownloadUrl)->assertOk();

        // 2. Mode B: Direct Stream Path tanpa signature -> gagal 401 jika tanpa API Key, sukses 200 dengan API Key / Bearer
        $this->getJson($directPath)->assertStatus(401);
        $this->get($directPath, ['X-API-Key' => self::KEY_PRIMARY])->assertOk();
        $this->get($attDirectPath, ['Authorization' => 'Bearer '.self::KEY_SECONDARY])->assertOk();

        // Lampiran milik SK lain atau UUID acak harus 404
        $this->get("/api/v1/decrees/{$decree->id}/attachments/00000000-0000-0000-0000-000000000000/file", [
            'X-API-Key' => self::KEY_PRIMARY,
        ])->assertNotFound();

        // 3. Pencabutan seketika: jika SK diedit (masuk pending_review) atau diubah menjadi Confidential,
        // Signed URL yang belum expired sekalipun WAJIB langsung ditolak 404!
        $decree->update(['is_confidential' => true]);
        $this->get($previewUrl)->assertNotFound();
        $this->get($attDownloadUrl)->assertNotFound();

        $decree->update([
            'is_confidential' => false,
            'approval_status' => DecreeStatus::APPROVAL_PENDING,
        ]);
        $this->get($previewUrl)->assertNotFound();
        $this->get("/api/v1/decrees/{$decree->id}/attachments/{$attachment->id}/file", [
            'X-API-Key' => self::KEY_PRIMARY,
        ])->assertNotFound();
    }

    public function test_maintenance_mode_impacts_all_public_api_and_signed_file_endpoints(): void
    {
        Storage::fake('local');
        $staff = $this->createStaffUser();
        $decree = $this->createDecreeRecord($staff);

        $headers = ['X-API-Key' => self::KEY_PRIMARY];

        $detail = $this->getJson("/api/v1/decrees/{$decree->id}", $headers)->assertOk();
        $signedPreviewUrl = (string) $detail->json('data.file.preview_url');

        MaintenanceManager::enable(
            message: 'Sinkronisasi penyimpanan S3 sedang berlangsung.',
            title: 'Pemeliharaan Repositori',
            endTime: '21:00 WIB'
        );

        foreach ([
            '/api/v1/status',
            '/api/v1/decrees/filters',
            '/api/v1/decrees',
            "/api/v1/decrees/{$decree->id}",
        ] as $endpoint) {
            $this->getJson($endpoint, $headers)
                ->assertStatus(503)
                ->assertJson([
                    'maintenance' => true,
                    'title' => 'Pemeliharaan Repositori',
                    'message' => 'Sinkronisasi penyimpanan S3 sedang berlangsung.',
                    'end_time' => '21:00 WIB',
                ]);
        }

        // Signed URL unduhan berkas juga wajib terdampak Maintenance 503 JSON
        $this->get($signedPreviewUrl)
            ->assertStatus(503)
            ->assertJson([
                'maintenance' => true,
                'title' => 'Pemeliharaan Repositori',
            ]);

        // Pemanggil tanpa API Key pada endpoint metadata tetap ditolak 401 terlebih dahulu
        $this->getJson('/api/v1/decrees')->assertStatus(401);
    }

    public function test_generate_decree_api_key_command_outputs_prefixed_token(): void
    {
        $exitCode = Artisan::call('decree:generate-api-key', [
            '--prefix' => 'sk_portal_publik',
        ]);

        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertMatchesRegularExpression('/sk_portal_publik_[A-Za-z0-9]{48}/', $output);
    }
}
