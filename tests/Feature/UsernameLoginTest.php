<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Login memakai username (bukan email) dan password. Akun nonaktif tidak bisa login.
class UsernameLoginTest extends TestCase
{
    use RefreshDatabase;

    private const GAGAL = 'Username atau password salah, atau akun nonaktif.';

    public function test_form_login_meminta_username(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Username')
            ->assertSee('name="username"', false)
            ->assertDontSee('name="email"', false);
    }

    public function test_akun_seeder_master_dan_admin_bisa_login(): void
    {
        $this->seed(\Database\Seeders\UserSeeder::class);

        foreach (['master', 'admin'] as $username) {
            $this->post('/login', ['username' => $username, 'password' => 'password'])
                ->assertRedirect('/dashboard');
            $this->assertAuthenticatedAs(User::where('username', $username)->first());
            $this->post('/logout');
        }
    }

    public function test_username_atau_password_salah_ditolak(): void
    {
        User::create(['name' => 'Master', 'username' => 'master', 'password' => 'password', 'role' => 'master']);

        $this->from('/login')->post('/login', ['username' => 'tidakada', 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username' => self::GAGAL]);

        $this->post('/login', ['username' => 'master', 'password' => 'salah'])
            ->assertSessionHasErrors(['username' => self::GAGAL]);

        $this->assertGuest();
    }

    public function test_email_tidak_bisa_dipakai_login(): void
    {
        User::create(['name' => 'Master', 'username' => 'master', 'email' => 'master@example.test', 'password' => 'password', 'role' => 'master']);

        $this->post('/login', ['username' => 'master@example.test', 'password' => 'password'])
            ->assertSessionHasErrors(['username' => self::GAGAL]);
        $this->assertGuest();
    }

    public function test_akun_nonaktif_ditolak(): void
    {
        User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'password', 'role' => 'admin', 'is_active' => false]);

        $this->post('/login', ['username' => 'admin', 'password' => 'password'])
            ->assertSessionHasErrors(['username' => self::GAGAL]);
        $this->assertGuest();
    }

    public function test_username_dan_password_wajib(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['username', 'password']);
    }
}
