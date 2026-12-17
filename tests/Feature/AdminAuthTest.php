<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_routes_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
        $this->get('/admin/profile')->assertRedirect(route('admin.login'));
        $this->put('/admin/profile', ['name' => 'X', 'email' => 'x@example.test'])
            ->assertRedirect(route('admin.login'));
        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_admin_is_redirected_from_admin_root_and_login_to_dashboard(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->get('/admin/login')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_public_registration_routes_do_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
        $this->get('/admin/register')->assertNotFound();
        $this->post('/admin/register', [])->assertNotFound();
    }

    public function test_admin_can_login_with_seeded_credentials_and_session_is_regenerated(): void
    {
        $this->seed(AdminUserSeeder::class);

        $loginPage = $this->get(route('admin.login'));
        $loginPage->assertOk();
        $loginPage->assertSee('Masuk ke Panel Admin', false);
        $loginPage->assertSee('name="robots" content="noindex, nofollow"', false);
        $loginPage->assertDontSee('admin-charts', false);

        $sessionIdBeforeLogin = session()->getId();

        $response = $this->post(route('admin.login.store'), [
            'email' => strtoupper(AdminUserSeeder::DEFAULT_EMAIL),
            'password' => AdminUserSeeder::DEFAULT_PASSWORD,
            'remember' => '1',
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        $admin = User::query()->where('email', AdminUserSeeder::DEFAULT_EMAIL)->firstOrFail();
        $this->assertAuthenticatedAs($admin);
        $this->assertNotSame($sessionIdBeforeLogin, session()->getId(), 'Session ID wajib di-regenerate setelah login.');
    }

    public function test_failed_login_returns_identical_generic_error_without_email_enumeration(): void
    {
        $this->seed(AdminUserSeeder::class);

        $unknownEmailResponse = $this->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => 'tidak-terdaftar@lapas-humas.local',
                'password' => 'SalahPassword123',
            ]);

        $unknownEmailResponse->assertRedirect(route('admin.login'));
        $unknownError = session('errors')->first('email');

        $wrongPasswordResponse = $this->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => AdminUserSeeder::DEFAULT_EMAIL,
                'password' => 'SalahPassword123',
            ]);

        $wrongPasswordResponse->assertRedirect(route('admin.login'));
        $wrongPasswordError = session('errors')->first('email');

        $this->assertSame(
            $unknownError,
            $wrongPasswordError,
            'Pesan error untuk email tidak terdaftar dan kata sandi salah wajib identik.'
        );
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts_and_recovers_after_decay(): void
    {
        $this->seed(AdminUserSeeder::class);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('admin.login'))
                ->post(route('admin.login.store'), [
                    'email' => AdminUserSeeder::DEFAULT_EMAIL,
                    'password' => 'SalahTerus#'.$attempt,
                ])
                ->assertRedirect(route('admin.login'))
                ->assertSessionHasErrors('email');
        }

        // Percobaan ke-6 (bahkan dengan password benar) wajib ditahan oleh rate limiter.
        $throttled = $this->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => AdminUserSeeder::DEFAULT_EMAIL,
                'password' => AdminUserSeeder::DEFAULT_PASSWORD,
            ]);

        $throttled->assertRedirect(route('admin.login'));
        $throttled->assertSessionHasErrors('email');
        $throttled->assertSessionHas('login_rate_limited_seconds');
        $this->assertStringContainsString('detik', (string) session('errors')->first('email'));
        $this->assertGuest();

        // Setelah jendela 60 detik berlalu, login dengan kredensial valid kembali diterima.
        $this->travel(61)->seconds();

        $recovered = $this->post(route('admin.login.store'), [
            'email' => AdminUserSeeder::DEFAULT_EMAIL,
            'password' => AdminUserSeeder::DEFAULT_PASSWORD,
        ]);

        $recovered->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_admin_can_logout_and_session_is_invalidated(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $sessionIdBeforeLogout = session()->getId();
        $csrfBeforeLogout = session()->token();

        $response = $this->actingAs($admin)->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHas('info');
        $this->assertGuest();
        $this->assertNotSame($sessionIdBeforeLogout, session()->getId());
        $this->assertNotSame($csrfBeforeLogout, session()->token());

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }
}
