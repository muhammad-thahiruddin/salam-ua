<?php

namespace Tests\Unit;

use App\Models\StatusAkreditasi;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StatusAkreditasiTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_level_peringatan_dan_sisa_bulan_sesuai_masa_berlaku(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 22));

        $kadaluarsa = new StatusAkreditasi(['berlaku_sampai' => '2026-12-01']);
        $this->assertSame('abu', $kadaluarsa->level_peringatan);
        $this->assertSame('gray', $kadaluarsa->warnaPeringatan());
        $this->assertLessThan(0, $kadaluarsa->sisa_bulan);

        $merah = new StatusAkreditasi(['berlaku_sampai' => '2027-06-22']);
        $this->assertSame('merah', $merah->level_peringatan);
        $this->assertSame('danger', $merah->warnaPeringatan());
        $this->assertSame(6, $merah->sisa_bulan);

        $kuning = new StatusAkreditasi(['berlaku_sampai' => '2028-06-22']);
        $this->assertSame('kuning', $kuning->level_peringatan);
        $this->assertSame('warning', $kuning->warnaPeringatan());
        $this->assertSame(18, $kuning->sisa_bulan);

        $hijau = new StatusAkreditasi(['berlaku_sampai' => '2029-06-22']);
        $this->assertSame('hijau', $hijau->level_peringatan);
        $this->assertSame('success', $hijau->warnaPeringatan());
        $this->assertSame(30, $hijau->sisa_bulan);
    }
}
