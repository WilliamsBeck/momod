<?php

namespace Tests\Unit;

use App\Models\StockOpname;
use App\Models\User;
use App\Support\PeriodLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

// BR-19: tanggal sebelum atau sama dengan finalisasi opname terakhir terkunci.
// Memakai Tests\TestCase (bukan PHPUnit murni) karena PeriodLock membaca tabel stock_opnames.
class PeriodLockTest extends TestCase
{
    use RefreshDatabase;

    private function opname(string $status, ?string $finalizedAt): StockOpname
    {
        $user = User::firstOrCreate(
            ['username' => 'master', 'email' => 'master@example.test'],
            ['name' => 'Master Toko', 'password' => 'password', 'role' => 'master']
        );

        return StockOpname::create([
            'code' => 'SO-' . uniqid(),
            'user_id' => $user->id,
            'status' => $status,
            'finalized_by' => $finalizedAt ? $user->id : null,
            'finalized_at' => $finalizedAt,
        ]);
    }

    public function test_tanpa_opname_final_tidak_ada_yang_terkunci(): void
    {
        $this->opname('draft', null);   // draft tidak mengunci apa pun

        $this->assertNull(PeriodLock::lockedUntil());
        $this->assertFalse(PeriodLock::isLocked(Carbon::parse('2020-01-01')));

        PeriodLock::ensureOpen(Carbon::parse('2020-01-01'), 'Pembelian');   // tidak melempar apa pun
    }

    public function test_tanggal_sebelum_opname_final_terkunci(): void
    {
        $this->opname('final', '2026-11-20 19:30:00');
        $this->opname('final', '2026-11-26 19:30:00');   // yang terbaru yang dipakai

        $this->assertEquals('2026-11-26 19:30:00', PeriodLock::lockedUntil()->toDateTimeString());
        $this->assertTrue(PeriodLock::isLocked(Carbon::parse('2026-11-25 10:00:00')));
        $this->assertTrue(PeriodLock::isLocked(Carbon::parse('2026-11-26 19:30:00')));   // sama dengan kunci ikut terkunci

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Pembelian tanggal 25/11/2026 sudah terkunci oleh stock opname 26/11/2026. Buat penyesuaian stok untuk koreksi.');
        PeriodLock::ensureOpen(Carbon::parse('2026-11-25 10:00:00'), 'Pembelian');
    }

    public function test_tanggal_sesudah_opname_final_terbuka(): void
    {
        $this->opname('final', '2026-11-26 19:30:00');

        $this->assertFalse(PeriodLock::isLocked(Carbon::parse('2026-11-26 19:31:00')));
        $this->assertFalse(PeriodLock::isLocked(Carbon::parse('2026-11-27 08:00:00')));
    }
}
