<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Pengaturan > Pengguna: username wajib dan unik, email opsional, pencarian lewat nama atau username.
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $master;

    protected function setUp(): void
    {
        parent::setUp();

        $this->master = User::create(['name' => 'Master', 'username' => 'master', 'password' => 'password', 'role' => 'master']);
    }

    private function store(array $data)
    {
        return $this->actingAs($this->master)->post('/users', array_merge([
            'name' => 'Budi Santoso', 'username' => 'budi', 'email' => '', 'role' => 'admin',
            'password' => 'rahasia123', 'is_active' => 1,
        ], $data));
    }

    public function test_buat_user_tanpa_email_lalu_bisa_login(): void
    {
        $this->store([])->assertRedirect('/users')->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['username' => 'budi', 'email' => null, 'role' => 'admin']);

        $this->post('/logout');
        $this->post('/login', ['username' => 'budi', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
    }

    public function test_aturan_username(): void
    {
        $this->store(['username' => ''])->assertSessionHasErrors('username');
        $this->store(['username' => 'bd'])->assertSessionHasErrors('username');
        $this->store(['username' => str_repeat('a', 31)])->assertSessionHasErrors('username');
        $pesan = 'Username hanya boleh berisi huruf, tanpa angka, spasi, atau simbol.';
        foreach (['budi santoso', 'budi01', 'budi.s', 'budi_s', 'budi-s'] as $salah) {
            $this->store(['username' => $salah])->assertSessionHasErrors(['username' => $pesan]);
        }
        $this->store(['username' => 'master'])->assertSessionHasErrors(['username' => 'Username sudah dipakai pengguna lain.']);

        $this->store(['username' => 'budisantoso'])->assertSessionHasNoErrors();
        $this->store(['username' => 'BudiHartono'])->assertSessionHasNoErrors();
    }

    public function test_email_opsional_tapi_harus_valid_dan_unik(): void
    {
        $this->store(['email' => 'bukan-email'])->assertSessionHasErrors('email');
        $this->store(['username' => 'budi', 'email' => 'budi@example.test'])->assertSessionHasNoErrors();
        $this->store(['username' => 'budidua', 'email' => 'budi@example.test'])
            ->assertSessionHasErrors(['email' => 'Email sudah dipakai pengguna lain.']);
    }

    public function test_ubah_user_boleh_tetap_memakai_username_sendiri(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'password', 'role' => 'admin']);

        $this->actingAs($this->master)->put("/users/{$admin->id}", [
            'name' => 'Admin Gudang', 'username' => 'admin', 'email' => '', 'role' => 'admin', 'is_active' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect('/users');

        $this->assertSame('Admin Gudang', $admin->fresh()->name);
    }

    public function test_daftar_menampilkan_username_dan_bisa_dicari(): void
    {
        User::create(['name' => 'Siti Aminah', 'username' => 'kasirpagi', 'password' => 'password', 'role' => 'admin']);
        User::create(['name' => 'Joko', 'username' => 'gudang', 'password' => 'password', 'role' => 'admin']);

        $this->actingAs($this->master)->get('/users')
            ->assertSee('Username')
            ->assertSee('kasirpagi');

        $this->actingAs($this->master)->get('/users?q=kasir')
            ->assertSee('Siti Aminah')->assertDontSee('Joko');

        $this->actingAs($this->master)->get('/users?q=Joko')
            ->assertSee('gudang')->assertDontSee('Siti Aminah');
    }

    public function test_navbar_menampilkan_peran_bukan_email(): void
    {
        $this->master->update(['email' => 'pemilik@example.test']);

        $this->actingAs($this->master)->get('/dashboard')
            ->assertSee('<span class="user-role">Master</span>', false)
            ->assertDontSee('pemilik@example.test');
    }
}
