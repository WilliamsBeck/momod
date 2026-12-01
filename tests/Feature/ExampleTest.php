<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    // Halaman utama (/) diarahkan ke dashboard (lihat routes/web.php).
    public function test_halaman_utama_diarahkan_ke_dashboard(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/dashboard');
    }
}
