<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kota;
use App\Models\Periode;
use App\Models\Sekolah;
use App\Models\SekolahPeriode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_angka_beranda_diambil_dari_database(): void
    {
        $kota = Kota::create(['nama' => 'Kota Ambon']);
        Kota::create(['nama' => 'Kota Tual']);

        foreach (['2', '2', '1'] as $i => $status) {
            $sekolah = Sekolah::create([
                'npsn' => "6010000{$i}",
                'nama' => "Sekolah {$i}",
                'kota_id' => $kota->id,
            ]);
            SekolahPeriode::create(['sekolah_id' => $sekolah->id, 'status_verifikasi' => $status]);
        }

        Guru::insert(array_fill(0, 1234, ['nama' => 'Guru', 'sekolah_id' => $sekolah->id, 'periode_id' => Periode::aktif()->id]));

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                '<h3>2</h3>', 'Kab/Kota Terintegrasi',
                '<h3>3</h3>', 'Sekolah Terdaftar',
                '<h3>1.234</h3>', 'Guru Terdata',
                '<h3>66%</h3>', 'Sekolah Terverifikasi',
            ], false);
    }

    public function test_beranda_tetap_tampil_saat_database_kosong(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Sekolah Terverifikasi');
    }

    public function test_login_gagal_menampilkan_pesan_dan_npsn_yang_diketik(): void
    {
        $this->from('/login')
            ->followingRedirects()
            ->post('/login', ['email' => '60100001', 'password' => 'salah'])
            ->assertOk()
            ->assertSee('NPSN/email atau password salah.')
            ->assertSee('value="60100001"', false);
    }
}
