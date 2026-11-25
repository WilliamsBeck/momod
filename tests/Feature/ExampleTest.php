<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    // Halaman utama (/) sementara diarahkan ke halaman Barang (lihat routes/web.php).
    // Kalau nanti / diarahkan ke dashboard, ganti '/items' di bawah.
    public function test_halaman_utama_diarahkan_ke_barang(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/items');
    }
}
