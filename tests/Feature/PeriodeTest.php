<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kecamatan;
use App\Models\Kota;
use App\Models\Periode;
use App\Models\Sekolah;
use App\Models\SekolahPeriode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PeriodeTest extends TestCase
{
    use RefreshDatabase;

    private Sekolah $sekolah;

    private User $admin;

    private User $operator;

    private User $verifikator;

    private User $kabalai;

    private Periode $lama;

    protected function setUp(): void
    {
        parent::setUp();
        $kota = Kota::create(['nama' => 'Ambon']);
        $kecamatan = Kecamatan::create(['nama' => 'Sirimau', 'kota_id' => $kota->id]);
        $this->sekolah = Sekolah::create([
            'npsn' => '60100001', 'nama' => 'SMA Uji', 'tingkatan' => 'SMA', 'alamat' => 'Jl. Pattimura',
            'kota_id' => $kota->id, 'kecamatan_id' => $kecamatan->id,
        ]);
        $this->admin = User::factory()->create(['role' => 1]);
        $this->verifikator = User::factory()->create(['role' => 2]);
        $this->operator = User::factory()->create(['role' => 3, 'sekolah_id' => $this->sekolah->id]);
        $this->kabalai = User::factory()->create(['role' => 4]);
        $this->lama = Periode::aktif();
    }

    private function isiSemua(string $penanda): void
    {
        $this->actingAs($this->operator->fresh());
        $this->put('/identitas-sekolah', [
            'npsn' => '60100001', 'tingkatan' => 'SMA', 'nama' => 'SMA Uji', 'alamat' => 'Jl. Pattimura',
            'kepsek_nama' => "Kepsek $penanda", 'kepsek_hp' => '0811', 'status_sekolah' => 'Negeri',
            'status_akreditasi' => 'Terakreditasi A', 'status_tanah' => 'Tanah Negara',
            'kecamatan_id' => $this->sekolah->kecamatan_id,
        ])->assertSessionHasNoErrors();
        $this->put('/identitas-sosekbud', [
            'kondisi_geografis' => "Geografis $penanda", 'kondisi_sosekbud' => 'x', 'akses_transportasi' => 'x',
        ])->assertSessionHasNoErrors();
        $this->post('/bantuan-sekolah', [
            'status' => 'ya', 'nama_lembaga' => ["Lembaga $penanda"], 'keterangan_bantuan' => ['x'],
        ])->assertSessionHasNoErrors();
        $this->post('/fasilitas', [
            'listrik_status' => 'ada', 'listrik_durasi' => "Durasi $penanda", 'labkom_status' => 'ada',
            'internet_status' => 'ada', 'internet_kesesuaian' => 'Sesuai',
            'labkom_nama' => ["Lab $penanda"], 'labkom_jumlah_pc' => [5],
        ])->assertSessionHasNoErrors();
        $this->post('/data-guru', [
            'nama' => "Guru $penanda", 'status' => 'PNS', 'pendidikan_terakhir' => 'S2', 'sertifikasi_status' => 'Ya',
            'pelatihan_kebutuhan' => 'Ya', 'nama_kebutuhan' => ['Excel'],
        ])->assertRedirect();
        $this->post('/sekolah/ajukan-verifikasi')->assertSessionHas('success');

        $this->actingAs($this->verifikator);
        $this->put("/verifikasi-sekolah/{$this->sekolah->id}", ['status_verifikasi' => 'Disetujui'])->assertRedirect();
        $guru = Guru::where('nama', "Guru $penanda")->firstOrFail();
        $this->put("/verifikasi-guru/{$guru->id}", ['status_verifikasi' => 'disetujui'])->assertRedirect();
    }

    private function aktifkanPeriodeBaru(int $tahun = 2026): Periode
    {
        $this->actingAs($this->admin);
        $this->post('/periode', ['tahun' => $tahun])->assertSessionHasNoErrors();
        $periode = Periode::where('tahun', $tahun)->firstOrFail();
        $this->put("/periode/{$periode->id}/set-aktif")->assertSessionHas('success');

        return $periode;
    }

    private function halamanOperatorMelihat(?string $ada, ?string $tidakAda): void
    {
        $this->actingAs($this->operator->fresh());
        foreach (['/identitas-sekolah' => 'Kepsek', '/identitas-sosekbud' => 'Geografis', '/bantuan-sekolah' => 'Lembaga',
            '/fasilitas' => 'Lab', '/data-guru' => 'Guru'] as $url => $kata) {
            $res = $this->get($url)->assertOk();
            $ada && $res->assertSee("$kata $ada");
            $tidakAda && $res->assertDontSee("$kata $tidakAda");
        }
    }

    private function statistik(): array
    {
        $this->actingAs($this->kabalai);

        return array_map(fn ($url) => $this->getJson($url)->assertOk()->json(), [
            'akreditasi' => '/api/akreditasi-data',
            'akreditasi-detail' => '/api/sekolah-detail?akreditasi=Terakreditasi A',
            'bantuan' => '/datastatusbantuan-chart',
            'bantuan-detail' => '/datastatusbantuan-detail?status=ya',
            'internet' => '/sort/internet/data',
            'internet-detail' => '/sort/internet/detail?status=Sesuai',
            'listrik' => '/sort/listrik/get',
            'listrik-detail' => '/sort/listrik/detail?status=Ada',
            'lab' => '/datastatuslabkomputer-chart',
            'lab-detail' => '/datastatuslabkomputer-detail?status=Ada',
            'status' => '/sort-gurustatus/get',
            'status-detail' => '/sort-gurustatus/detail?status=PNS',
            'pendidikan' => '/sort-gurupendidikan/get',
            'pendidikan-detail' => '/sort-gurupendidikan/detail?level=S2',
            'sertifikasi' => '/sort-gurusertifikasi/get',
            'sertifikasi-detail' => '/sort-gurusertifikasi/detail?status=Ya',
            'pelatihan' => '/sort-gurupelatihan/get',
        ]);
    }

    private function beranda(int $guru, int $persen): void
    {
        $res = $this->get('/')->assertOk()->assertSeeInOrder(['<h3>1</h3>', 'Sekolah Terdaftar', "<h3>$guru</h3>"], false);
        // Persentase disembunyikan selama belum ada sekolah yang terverifikasi
        $persen ? $res->assertSee("<h3>$persen%</h3>", false) : $res->assertDontSee('Sekolah Terverifikasi');
    }

    public function test_periode_baru_mulai_kosong_dan_periode_lama_tetap_utuh(): void
    {
        $this->isiSemua('2025');
        $statistikLama = $this->statistik();
        $this->assertSame([1, 0], $statistikLama['lab']['series']);
        $this->beranda(1, 100);

        $baru = $this->aktifkanPeriodeBaru();
        $this->halamanOperatorMelihat(null, '2025');
        $this->beranda(0, 0);
        $kosong = $this->statistik();
        $this->assertSame([null], $kosong['akreditasi']['labels']);
        $this->assertSame([0, 1], $kosong['lab']['series']);
        $this->assertSame([0, 0, 0], $kosong['status']['series']);
        foreach ($kosong as $nama => $isi) {
            str_ends_with($nama, '-detail') && $this->assertSame([], $isi, $nama);
        }

        // Sekolah yang belum mengisi tidak bisa diajukan atau disetujui
        $this->actingAs($this->operator->fresh())->post('/sekolah/ajukan-verifikasi')->assertSessionHas('error');
        $this->actingAs($this->verifikator)->get("/verifikasi-sekolah/{$this->sekolah->id}")->assertOk()->assertDontSee('Kepsek 2025');
        $this->put("/verifikasi-sekolah/{$this->sekolah->id}", ['status_verifikasi' => 'Disetujui'])->assertNotFound();
        $guruLama = DB::table('guru')->value('id');
        $this->actingAs($this->operator->fresh())->put("/data-guru/$guruLama", ['nama' => 'X'])->assertNotFound();
        $this->get('/dashboard-operator')->assertSee('Menunggu Inputan');

        $this->isiSemua('2026');
        $this->halamanOperatorMelihat('2026', '2025');

        // Arsip 2025
        $this->post('/lihat-periode', ['periode_id' => $this->lama->id])->assertRedirect('/dashboard');
        $this->halamanOperatorMelihat('2025', '2026');
        $this->assertEquals($statistikLama, $this->statistik());
        $this->beranda(1, 100);
        $this->assertSame(1, DB::table('guru')->where('periode_id', $this->lama->id)->count());
        $this->assertSame(1, DB::table('guru')->where('periode_id', $baru->id)->count());
    }

    public function test_beranda_selalu_memakai_periode_aktif(): void
    {
        $this->isiSemua('2025');
        $this->aktifkanPeriodeBaru();
        $this->post('/lihat-periode', ['periode_id' => $this->lama->id]);

        $this->get('/dashboard')->assertOk()->assertSee('Hanya lihat');
        $this->beranda(0, 0);
    }

    public function test_arsip_tidak_bisa_diubah(): void
    {
        $this->isiSemua('2025');
        $this->aktifkanPeriodeBaru();
        $guru = DB::table('guru')->value('id');

        $this->actingAs($this->operator->fresh())->post('/lihat-periode', ['periode_id' => $this->lama->id]);
        $this->put('/identitas-sosekbud', ['kondisi_geografis' => 'a', 'kondisi_sosekbud' => 'b', 'akses_transportasi' => 'c'])
            ->assertSessionHas('periode_error');
        $this->deleteJson("/data-guru/$guru")->assertStatus(409);
        $this->actingAs($this->verifikator)->put("/verifikasi-guru/$guru", ['status_verifikasi' => 'ditolak'])
            ->assertSessionHas('periode_error');
        $this->assertDatabaseHas('guru', ['id' => $guru, 'status_verifikasi' => 1]);
        $this->assertDatabaseMissing('sekolah_sosekbud', ['kondisi_geografis' => 'a']);

        // Kembali ke periode aktif
        $this->actingAs($this->operator->fresh())->post('/lihat-periode', ['periode_id' => Periode::where('tahun', 2026)->value('id')]);
        $this->put('/identitas-sosekbud', ['kondisi_geografis' => 'a', 'kondisi_sosekbud' => 'b', 'akses_transportasi' => 'c'])
            ->assertSessionHas('success');
    }

    public function test_tahun_ganda_dan_penghapusan_dicegah(): void
    {
        $this->isiSemua('2025');
        $baru = $this->aktifkanPeriodeBaru();

        $this->post('/periode', ['tahun' => 2026])->assertSessionHasErrors('tahun');
        $this->put("/periode/{$this->lama->id}", ['tahun' => 2026])->assertSessionHasErrors('tahun');
        $this->put("/periode/{$this->lama->id}", ['tahun' => 2025])->assertSessionHasNoErrors();
        $this->delete("/periode/{$baru->id}")->assertSessionHas('error');
        $this->delete("/periode/{$this->lama->id}")->assertSessionHas('error');
        $this->assertSame(2, Periode::count());

        $this->post('/periode', ['tahun' => 2030]);
        $this->delete('/periode/'.Periode::where('tahun', 2030)->value('id'))->assertSessionHas('success');
        $this->put('/periode/999/set-aktif')->assertNotFound();
        $this->assertSame([2026], Periode::where('status', 1)->pluck('tahun')->map(intval(...))->all());
    }

    public function test_tanpa_periode_aktif_isian_ditolak(): void
    {
        Periode::query()->update(['status' => 0]);
        $this->actingAs($this->operator->fresh())->get('/dashboard-operator')->assertOk();
        $this->put('/identitas-sosekbud', ['kondisi_geografis' => 'a', 'kondisi_sosekbud' => 'b', 'akses_transportasi' => 'c'])
            ->assertSessionHas('periode_error');
        $this->get('/')->assertOk();
    }

    public function test_jumlah_belum_input_mencakup_sekolah_yang_belum_mengisi(): void
    {
        Sekolah::create(['npsn' => '2', 'nama' => 'Dua']);
        SekolahPeriode::create(['sekolah_id' => $this->sekolah->id, 'status_verifikasi' => 0]);

        $this->actingAs($this->kabalai)->get('/kabalai-dashboard')->assertOk()->assertViewHas('jumlahSekolahNotInput', 2);
        $this->actingAs($this->verifikator)->get('/dashboard-verifikator')->assertViewHas('jumlahSekolahNotInput', 2);
    }
}
