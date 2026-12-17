<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProfileAndRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_renders_for_authenticated_admin_without_admin_charts_bundle(): void
    {
        $admin = User::factory()->create([
            'name' => 'Administrator Humas',
            'email' => 'admin@lapas-humas.local',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.profile.edit'));

        $response->assertOk();
        $response->assertSee('Profil Admin', false);
        $response->assertSee('Administrator Humas', false);
        $response->assertSee('admin@lapas-humas.local', false);
        $response->assertSee('php artisan admin:reset-password', false);
        $response->assertDontSee('admin-charts', false);
    }

    public function test_admin_can_update_profile_and_unique_email_ignores_current_user(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Lama',
            'email' => 'admin@lapas-humas.local',
        ]);
        $otherUser = User::factory()->create([
            'email' => 'operator@lapas-humas.local',
        ]);

        // Menyimpan ulang dengan email milik sendiri harus berhasil.
        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Humas Baru',
                'email' => 'ADMIN@LAPAS-HUMAS.LOCAL',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('Admin Humas Baru', $admin->name);
        $this->assertSame('admin@lapas-humas.local', $admin->email);

        // Mengubah email ke alamat baru yang belum terpakai harus berhasil.
        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Humas Baru',
                'email' => 'humas.baru@lapas-humas.local',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('success');

        $this->assertSame('humas.baru@lapas-humas.local', $admin->fresh()->email);

        // Mengubah email ke alamat milik akun lain wajib ditolak.
        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Humas Baru',
                'email' => $otherUser->email,
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHasErrors('email');
    }

    public function test_admin_password_update_validates_strictly_and_rotates_session(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@lapas-humas.local',
            'password' => 'PasswordLama#2026',
            'remember_token' => 'old-remember-token-12345',
        ]);

        // 1. Kata sandi saat ini salah -> gagal.
        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'SalahBanget#2026',
                'password' => 'PasswordBaru#2026',
                'password_confirmation' => 'PasswordBaru#2026',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHasErrors('current_password');

        // 2. Kata sandi baru kurang dari 8 karakter -> gagal.
        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'PasswordLama#2026',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHasErrors('password');

        // 3. Konfirmasi tidak cocok -> gagal.
        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'PasswordLama#2026',
                'password' => 'PasswordBaru#2026',
                'password_confirmation' => 'PasswordBeda#2026',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHasErrors('password');

        // 4. Kata sandi baru sama dengan kata sandi saat ini -> gagal.
        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'PasswordLama#2026',
                'password' => 'PasswordLama#2026',
                'password_confirmation' => 'PasswordLama#2026',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHasErrors('password');

        // 5. Permintaan valid -> berhasil, hash tersimpan, remember_token & session ID dirotasi.
        $this->actingAs($admin)->get(route('admin.profile.edit'))->assertOk();
        $sessionIdBefore = session()->getId();

        $this->actingAs($admin)
            ->put(route('admin.profile.password.update'), [
                'current_password' => 'PasswordLama#2026',
                'password' => 'PasswordBaru#2026',
                'password_confirmation' => 'PasswordBaru#2026',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertTrue(Hash::check('PasswordBaru#2026', (string) $admin->password));
        $this->assertNotSame('old-remember-token-12345', $admin->remember_token);
        $this->assertNotSame($sessionIdBefore, session()->getId());
    }

    public function test_artisan_admin_reset_password_command_resets_password_interactively(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@lapas-humas.local',
            'password' => 'PasswordLama#2026',
            'remember_token' => 'token-awal',
        ]);

        $this->artisan('admin:reset-password')
            ->expectsQuestion('Masukkan alamat email admin', 'ADMIN@lapas-humas.local')
            ->expectsQuestion('Masukkan kata sandi baru (minimal 8 karakter)', 'RecoveryBaru#2026')
            ->expectsQuestion('Konfirmasi kata sandi baru', 'RecoveryBaru#2026')
            ->expectsOutputToContain('berhasil diperbarui')
            ->assertSuccessful();

        $admin->refresh();
        $this->assertTrue(Hash::check('RecoveryBaru#2026', (string) $admin->password));
        $this->assertNotSame('token-awal', $admin->remember_token);

        // Pastikan kata sandi hasil recovery langsung bisa dipakai masuk melalui form login.
        $this->post(route('admin.login.store'), [
            'email' => 'admin@lapas-humas.local',
            'password' => 'RecoveryBaru#2026',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_artisan_admin_reset_password_command_rejects_unknown_email_and_invalid_passwords(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@lapas-humas.local',
            'password' => 'PasswordTetap#2026',
        ]);

        // Email tidak ditemukan.
        $this->artisan('admin:reset-password', ['email' => 'tidak-ada@lapas-humas.local'])
            ->expectsOutputToContain('tidak ditemukan')
            ->assertFailed();

        // Kata sandi terlalu pendek (< 8 karakter).
        $this->artisan('admin:reset-password', ['email' => $admin->email])
            ->expectsQuestion('Masukkan kata sandi baru (minimal 8 karakter)', '1234567')
            ->expectsQuestion('Konfirmasi kata sandi baru', '1234567')
            ->expectsOutputToContain('minimal 8 karakter')
            ->assertFailed();

        // Konfirmasi tidak cocok.
        $this->artisan('admin:reset-password', ['email' => $admin->email])
            ->expectsQuestion('Masukkan kata sandi baru (minimal 8 karakter)', 'PasswordValid#2026')
            ->expectsQuestion('Konfirmasi kata sandi baru', 'KonfirmasiBeda#2026')
            ->expectsOutputToContain('tidak cocok')
            ->assertFailed();

        // Pastikan kata sandi asli tetap tidak berubah.
        $this->assertTrue(Hash::check('PasswordTetap#2026', (string) $admin->fresh()->password));
    }
}
