<?php

namespace Tests\Feature;

use App\Models\Kecamatan;
use App\Models\Kota;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoSekolahTest extends TestCase
{
    use RefreshDatabase;

    private Sekolah $sekolah;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        // Kolom yang dipakai aplikasi tetapi belum punya migrasi
        foreach (['unbk_status', 'unbk_tahun'] as $kolom) {
            if (! Schema::hasColumn('sekolah', $kolom)) {
                Schema::table('sekolah', fn (Blueprint $table) => $table->string($kolom)->nullable());
            }
        }

        $kota = Kota::create(['nama' => 'Ambon']);
        $kecamatan = Kecamatan::create(['nama' => 'Sirimau', 'kota_id' => $kota->id]);
        $this->sekolah = Sekolah::create([
            'npsn' => '60100001', 'nama' => 'SMA 1', 'tingkatan' => 'SMA',
            'kecamatan_id' => $kecamatan->id, 'kota_id' => $kota->id,
        ]);
        $this->actingAs(User::factory()->create(['role' => 3, 'sekolah_id' => $this->sekolah->id]));
    }

    private function simpan(array $foto)
    {
        return $this->from('/identitas-sekolah')->put('/identitas-sekolah', $foto + [
            'npsn' => '60100001', 'tingkatan' => 'SMA', 'nama' => 'SMA 1', 'alamat' => 'Jl. Pattimura',
            'kepsek_nama' => 'Kepala', 'kepsek_hp' => '0811', 'status_sekolah' => 'Negeri',
            'status_akreditasi' => 'Terakreditasi A', 'status_tanah' => 'Tanah Negara',
            'kecamatan_id' => $this->sekolah->kecamatan_id,
        ]);
    }

    /** JPEG 40x20, kiri merah dan kanan biru, dengan tag EXIF Orientation. */
    private function jpegBerorientasi(int $orientasi): UploadedFile
    {
        $g = imagecreatetruecolor(40, 20);
        imagefilledrectangle($g, 0, 0, 19, 19, 0xFF0000);
        imagefilledrectangle($g, 20, 0, 39, 19, 0x0000FF);
        ob_start();
        imagejpeg($g, null, 95);
        $jpeg = ob_get_clean();
        $exif = "Exif\0\0MM\0*".pack('N', 8).pack('n', 1).pack('nnNnn', 0x0112, 3, 1, $orientasi, 0).pack('N', 0);

        return UploadedFile::fake()->createWithContent(
            'hp.jpg',
            substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2)
        );
    }

    public function test_kedua_foto_disimpan_sebagai_webp_dan_foto_lama_dihapus(): void
    {
        Storage::disk('public')->put('foto_sekolah/lama.jpg', 'x');
        $this->sekolah->update(['foto_sekolah' => 'foto_sekolah/lama.jpg']);

        $this->simpan([
            'foto_sekolah' => UploadedFile::fake()->image('a.jpg', 60, 40),
            'kepsek_foto' => UploadedFile::fake()->image('b.png', 30, 30),
        ])->assertRedirect('/identitas-sekolah')->assertSessionHasNoErrors();

        $this->sekolah->refresh();
        foreach (['foto_sekolah', 'kepsek_foto'] as $field) {
            $this->assertStringEndsWith('.webp', $this->sekolah->$field);
            $info = getimagesizefromstring(Storage::disk('public')->get($this->sekolah->$field));
            $this->assertSame('image/webp', $info['mime']);
        }
        Storage::disk('public')->assertMissing('foto_sekolah/lama.jpg');
    }

    public function test_batas_ukuran_5_mb(): void
    {
        $this->simpan(['foto_sekolah' => UploadedFile::fake()->image('a.jpg')->size(5121)])
            ->assertSessionHasErrors(['foto_sekolah' => 'Foto sekolah maksimal 5 MB.']);
        $this->assertNull($this->sekolah->refresh()->foto_sekolah);

        $this->simpan(['foto_sekolah' => UploadedFile::fake()->image('a.jpg')->size(5120)])
            ->assertRedirect('/identitas-sekolah')->assertSessionHasNoErrors();
    }

    public function test_foto_hp_disimpan_tegak(): void
    {
        // Orientasi 6: harus diputar 90 derajat searah jarum jam, sisi kiri menjadi atas
        $this->simpan(['foto_sekolah' => $this->jpegBerorientasi(6)])->assertRedirect('/identitas-sekolah')->assertSessionHasNoErrors();

        $g = imagecreatefromstring(Storage::disk('public')->get($this->sekolah->refresh()->foto_sekolah));
        $this->assertSame([20, 40], [imagesx($g), imagesy($g)]);
        $this->assertGreaterThan(200, imagecolorat($g, 10, 5) >> 16 & 0xFF);
        $this->assertGreaterThan(200, imagecolorat($g, 10, 35) & 0xFF);
    }

    public function test_png_transparan_tetap_transparan(): void
    {
        $g = imagecreatetruecolor(20, 20);
        imagealphablending($g, false);
        imagesavealpha($g, true);
        imagefill($g, 0, 0, imagecolorallocatealpha($g, 0, 0, 0, 127));
        ob_start();
        imagepng($g);
        $this->simpan(['kepsek_foto' => UploadedFile::fake()->createWithContent('t.png', ob_get_clean())])
            ->assertRedirect('/identitas-sekolah')->assertSessionHasNoErrors();

        $hasil = imagecreatefromstring(Storage::disk('public')->get($this->sekolah->refresh()->kepsek_foto));
        $this->assertSame(127, imagecolorat($hasil, 10, 10) >> 24);
    }

    public function test_formulir_menampilkan_batas_ukuran(): void
    {
        $this->get('/identitas-sekolah')->assertOk()->assertSee('Ukuran maksimal <strong>5 MB</strong>', false);
    }
}
