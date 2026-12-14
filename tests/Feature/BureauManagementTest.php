<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bureau;
use App\Models\Decree;
use App\Models\User;
use App\Support\DecreeStatus;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BureauManagementTest extends TestCase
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

    public function test_staff_and_master_can_manage_bureaus_and_create_biro_accounts(): void
    {
        $staff = $this->userWithRole(Roles::STAFF);
        $master = $this->userWithRole(Roles::MASTER);

        // Staf dapat membuka halaman Master Biro dan menambah unit Biro baru
        $this->actingAs($staff)->get(route('bureaus.index'))->assertOk();

        $this->actingAs($staff)->post(route('bureaus.store'), [
            'name' => 'Biro Administrasi Akademik',
            'code' => 'baak',
            'description' => 'Mengelola urusan akademik kampus',
        ])->assertRedirect(route('bureaus.index'));

        $bureau = Bureau::where('name', 'Biro Administrasi Akademik')->firstOrFail();
        $this->assertSame('BAAK', $bureau->code);

        // Staf dapat membuat akun login Biro untuk biro tersebut
        $this->actingAs($staff)->post(route('bureaus.accounts.store'), [
            'name' => 'Admin BAAK',
            'email' => 'baak@kampus.ac.id',
            'password' => 'password123',
            'bureau_id' => $bureau->id,
        ])->assertRedirect(route('bureaus.index'));

        $biroAccount = User::where('email', 'baak@kampus.ac.id')->firstOrFail();
        $this->assertTrue($biroAccount->hasRole(Roles::BIRO));
        $this->assertSame($bureau->id, $biroAccount->bureau_id);

        // Direksi dapat membuat akun Biro sekaligus membuat unit Biro baru on-the-fly
        $this->actingAs($master)->post(route('bureaus.accounts.store'), [
            'name' => 'Admin Keuangan',
            'email' => 'keuangan@kampus.ac.id',
            'password' => 'password123',
            'new_bureau_name' => 'Biro Keuangan',
            'new_bureau_code' => 'KEU',
        ])->assertRedirect(route('bureaus.index'));

        $keuanganBureau = Bureau::where('name', 'Biro Keuangan')->firstOrFail();
        $keuanganUser = User::where('email', 'keuangan@kampus.ac.id')->firstOrFail();
        $this->assertSame($keuanganBureau->id, $keuanganUser->bureau_id);
        $this->assertTrue($keuanganUser->hasRole(Roles::BIRO));

        // Staf dapat mengedit akun Biro
        $this->actingAs($staff)->put(route('bureaus.accounts.update', $biroAccount), [
            'name' => 'Admin BAAK Updated',
            'email' => 'baak@kampus.ac.id',
            'bureau_id' => $keuanganBureau->id,
        ])->assertRedirect(route('bureaus.index'));

        $biroAccount->refresh();
        $this->assertSame('Admin BAAK Updated', $biroAccount->name);
        $this->assertSame($keuanganBureau->id, $biroAccount->bureau_id);
    }

    public function test_staff_cannot_modify_or_delete_master_or_staff_accounts_via_bureau_endpoint(): void
    {
        $staff = $this->userWithRole(Roles::STAFF);
        $master = $this->userWithRole(Roles::MASTER);
        $bureau = Bureau::create(['name' => 'Biro SDM', 'code' => 'SDM']);

        $this->actingAs($staff)->put(route('bureaus.accounts.update', $master), [
            'name' => 'Hijacked Direksi',
            'email' => $master->email,
            'bureau_id' => $bureau->id,
        ])->assertForbidden();

        $this->actingAs($staff)->delete(route('bureaus.accounts.destroy', $master))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $master->id, 'name' => $master->name]);
    }

    public function test_bureau_with_existing_accounts_cannot_be_deleted(): void
    {
        $staff = $this->userWithRole(Roles::STAFF);
        $bureau = Bureau::create(['name' => 'Biro Kemahasiswaan', 'code' => 'BKM']);
        $this->userWithRole(Roles::BIRO, $bureau);

        $this->actingAs($staff)->delete(route('bureaus.destroy', $bureau))
            ->assertRedirect(route('bureaus.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('bureaus', ['id' => $bureau->id]);
    }

    public function test_biro_role_is_strictly_isolated_to_decree_repository_and_redirected_on_login(): void
    {
        $bureau = Bureau::create(['name' => 'Biro Umum', 'code' => 'UMUM']);
        $biro = $this->userWithRole(Roles::BIRO, $bureau);

        // Login akun Biro langsung diarahkan ke Repositori SK
        $this->post('/login', [
            'email' => $biro->email,
            'password' => 'password',
        ])->assertRedirect(route('decrees.index'));

        // Root URL juga mengarahkan Biro ke Repositori SK
        $this->actingAs($biro)->get('/')->assertRedirect(route('decrees.index'));

        // Biro bisa mengakses Repositori SK & Profil Saya
        $this->actingAs($biro)->get(route('decrees.index'))->assertOk();
        $this->actingAs($biro)->get(route('profile.show'))->assertOk();

        // Biro diblokir dari seluruh modul internal sekretariat & manajemen
        $this->actingAs($biro)->get(route('incoming-mails.index'))->assertForbidden();
        $this->actingAs($biro)->get(route('outgoing-mails.index'))->assertForbidden();
        $this->actingAs($biro)->get(route('repository.index'))->assertForbidden();
        $this->actingAs($biro)->get(route('repository.export'))->assertForbidden();
        $this->actingAs($biro)->get(route('bureaus.index'))->assertForbidden();
        $this->actingAs($biro)->get(route('users.index'))->assertForbidden();
        $this->actingAs($biro)->get(route('audit-logs.index'))->assertForbidden();
        $this->actingAs($biro)->get(route('broadcast-emails.index'))->assertForbidden();
    }

    public function test_bureaus_page_renders_cards_with_yearly_decree_counts_live_search_and_clean_layout(): void
    {
        $staff = $this->userWithRole(Roles::STAFF);
        $bureauA = Bureau::create(['name' => 'Biro Administrasi Akademik', 'code' => 'BAAK']);
        $bureauB = Bureau::create(['name' => 'Biro Keuangan', 'code' => 'KEU']);

        $this->userWithRole(Roles::BIRO, $bureauA);

        // Buat 2 SK tahun 2023 dan 1 SK tahun 2025 untuk Biro A
        foreach (['2023-02-15', '2023-09-20', '2025-04-10'] as $index => $issuedDate) {
            Decree::create([
                'decree_number' => "00{$index}/SK-BAAK/{$issuedDate}",
                'title' => "SK Akademik {$issuedDate}",
                'category' => 'SK Akademik',
                'signer_official' => 'Rektor',
                'issued_date' => $issuedDate,
                'file_path' => "decrees/sample-{$index}.pdf",
                'file_name' => "sample-{$index}.pdf",
                'file_size' => 1024,
                'mime_type' => 'application/pdf',
                'approval_status' => DecreeStatus::APPROVAL_APPROVED,
                'validity_status' => DecreeStatus::VALIDITY_ACTIVE,
                'is_confidential' => false,
                'owner_bureau_id' => $bureauA->id,
                'created_by' => $staff->id,
                'updated_by' => $staff->id,
            ]);
        }

        $response = $this->actingAs($staff)->get(route('bureaus.index'));
        $response->assertOk()
            ->assertSee('Biro Administrasi Akademik')
            ->assertSee('SK 2023')
            ->assertSee('SK 2025')
            ->assertSee(route('decrees.catalog', ['bureauKey' => $bureauA->id, 'year' => '2023', 'validity' => 'all']), false)
            ->assertSee(route('decrees.catalog', ['bureauKey' => $bureauA->id, 'validity' => 'all']), false)
            ->assertDontSee('SK 2024')
            ->assertDontSee('Kembali ke Repositori SK')
            ->assertDontSee('Daftar Akun Biro')
            ->assertDontSee('Pilih Biro Terdaftar')
            ->assertDontSee('Sekaligus Buat Biro Baru')
            ->assertDontSee('+ Buat Akun Login Biro')
            ->assertDontSee('>Aktif<', false);

        $yearly = $response->viewData('decreesByBureauYear');
        $this->assertSame(['2023' => 2, '2025' => 1], $yearly[$bureauA->id] ?? []);
        $this->assertArrayNotHasKey($bureauB->id, $yearly);

        // Live search AJAX tanpa tombol Cari
        $ajaxResponse = $this->actingAs($staff)
            ->getJson(route('bureaus.index', ['search' => 'KEU']));

        $ajaxResponse->assertOk()
            ->assertJsonPath('total', 1);
        $this->assertStringContainsString('Biro Keuangan', (string) $ajaxResponse->json('html'));
        $this->assertStringNotContainsString('Biro Administrasi Akademik', (string) $ajaxResponse->json('html'));
    }
}
