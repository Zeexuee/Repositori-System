<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Support\MaintenanceManager;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => Roles::STAFF]);
        Role::firstOrCreate(['name' => Roles::MASTER]);

        // Always ensure clean maintenance state before each test
        MaintenanceManager::disable();
        if (file_exists(MaintenanceManager::stateFilePath())) {
            @unlink(MaintenanceManager::stateFilePath());
        }
    }

    protected function tearDown(): void
    {
        // Cleanup state file after tests
        MaintenanceManager::disable();
        if (file_exists(MaintenanceManager::stateFilePath())) {
            @unlink(MaintenanceManager::stateFilePath());
        }

        parent::tearDown();
    }

    public function test_normal_access_when_maintenance_is_disabled(): void
    {
        $this->assertFalse(MaintenanceManager::isEnabled());

        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertDontSee('Mode Pemeliharaan Aktif');
    }

    public function test_guest_is_blocked_with_503_when_maintenance_is_enabled(): void
    {
        MaintenanceManager::enable(
            message: 'Sedang ada maintenance database',
            title: 'Sistem Maintenance',
            endTime: '16:00 WIB'
        );

        $this->assertTrue(MaintenanceManager::isEnabled());

        // Any protected/general route should return 503
        $response = $this->get('/repository');
        $response->assertStatus(503);
        $response->assertSee('Sistem Maintenance');
        $response->assertSee('Sedang ada maintenance database');
        $response->assertSee('16:00 WIB');
        $response->assertSee('images/maintenance-cat.jpg');
    }

    public function test_json_request_receives_503_json_when_maintenance_is_enabled(): void
    {
        MaintenanceManager::enable(message: 'JSON test message');

        $response = $this->getJson('/repository');
        $response->assertStatus(503);
        $response->assertJson([
            'maintenance' => true,
            'message' => 'JSON test message',
        ]);
    }

    public function test_login_page_remains_accessible_during_maintenance(): void
    {
        MaintenanceManager::enable();

        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Mode Pemeliharaan Aktif');
    }

    public function test_staff_login_is_rejected_during_maintenance(): void
    {
        MaintenanceManager::enable();

        /** @var User $staff */
        $staff = User::factory()->create();
        $staff->assignRole(Roles::STAFF);

        $response = $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_master_login_is_allowed_during_maintenance(): void
    {
        MaintenanceManager::enable();

        /** @var User $master */
        $master = User::factory()->create();
        $master->assignRole(Roles::MASTER);

        $response = $this->post('/login', [
            'email' => $master->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($master);
        $response->assertRedirect(route('incoming-mails.index'));
    }

    public function test_logged_in_staff_is_blocked_during_maintenance(): void
    {
        /** @var User $staff */
        $staff = User::factory()->create();
        $staff->assignRole(Roles::STAFF);

        MaintenanceManager::enable();

        $response = $this->actingAs($staff)->get('/incoming-mails');
        $response->assertStatus(503);
        $response->assertSee('Mode Pemeliharaan Sedang Aktif');
    }

    public function test_logged_in_master_can_access_all_pages_during_maintenance(): void
    {
        /** @var User $master */
        $master = User::factory()->create();
        $master->assignRole(Roles::MASTER);

        MaintenanceManager::enable();

        $response = $this->actingAs($master)->get('/incoming-mails');
        $response->assertStatus(200);
        $response->assertSee('Mode Pemeliharaan Sedang Aktif'); // Banner for master
    }

    public function test_master_can_update_maintenance_settings(): void
    {
        /** @var User $master */
        $master = User::factory()->create();
        $master->assignRole(Roles::MASTER);

        $response = $this->actingAs($master)->post(route('maintenance.update'), [
            'is_enabled' => '1',
            'title' => 'Pemeliharaan Rutin Server',
            'message' => 'Kami sedang mengoptimasi server aplikasi.',
            'end_time' => '17:30 WIB',
        ]);

        $response->assertRedirect(route('maintenance.settings'));
        $this->assertTrue(MaintenanceManager::isEnabled());

        $status = MaintenanceManager::status();
        $this->assertSame('Pemeliharaan Rutin Server', $status['title']);
        $this->assertSame('Kami sedang mengoptimasi server aplikasi.', $status['message']);
        $this->assertSame('17:30 WIB', $status['end_time']);
    }

    public function test_master_can_quick_toggle_maintenance(): void
    {
        /** @var User $master */
        $master = User::factory()->create();
        $master->assignRole(Roles::MASTER);

        $this->assertFalse(MaintenanceManager::isEnabled());

        // Toggle ON
        $response = $this->actingAs($master)->post(route('maintenance.toggle'));
        $response->assertStatus(302);
        $this->assertTrue(MaintenanceManager::isEnabled());

        // Toggle OFF
        $response = $this->actingAs($master)->post(route('maintenance.toggle'));
        $response->assertStatus(302);
        $this->assertFalse(MaintenanceManager::isEnabled());
    }

    public function test_artisan_commands_toggle_maintenance_mode(): void
    {
        $this->assertFalse(MaintenanceManager::isEnabled());

        $this->artisan('maintenance:on', [
            '--message' => 'Artisan testing message',
            '--title' => 'Artisan Title',
            '--end' => '18:00 WIB',
        ])->assertSuccessful();

        $this->assertTrue(MaintenanceManager::isEnabled());
        $status = MaintenanceManager::status();
        $this->assertSame('Artisan Title', $status['title']);
        $this->assertSame('Artisan testing message', $status['message']);
        $this->assertSame('18:00 WIB', $status['end_time']);

        $this->artisan('maintenance:status')->assertSuccessful();

        $this->artisan('maintenance:off')->assertSuccessful();
        $this->assertFalse(MaintenanceManager::isEnabled());
    }
}
