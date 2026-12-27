<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kecamatan;
use App\Models\Kota;
use App\Models\Periode;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PercepatanTabelTest extends TestCase
{
    use RefreshDatabase;

    private function masukSebagai(int $role, ?int $sekolahId = null): User
    {
        $user = User::factory()->create(['role' => $role, 'sekolah_id' => $sekolahId]);
        $this->actingAs($user);

        return $user;
    }

    private function sekolah(int $i = 1): Sekolah
    {
        $kota = Kota::create(['nama' => "Kota $i"]);
        $kecamatan = Kecamatan::create(['nama' => "Kecamatan $i", 'kota_id' => $kota->id]);

        return Sekolah::create([
            'npsn' => "6010000$i",
            'nama' => "Sekolah $i",
            'tingkatan' => 'SMA',
            'kecamatan_id' => $kecamatan->id,
            'kota_id' => $kota->id,
        ]);
    }

    private function jumlahQuery(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();

        return count(DB::getQueryLog());
    }

    public function test_crud_operator(): void
    {
        $this->masukSebagai(1);
        [$a, $b] = [$this->sekolah(1), $this->sekolah(2)];

        $id = $this->postJson('/operator-sekolah', ['name' => 'Op', 'email' => '111', 'sekolah_id' => $a->id])
            ->assertCreated()->assertJsonPath('data.sekolah_nama', 'Sekolah 1')->json('data.id');
        $this->postJson('/operator-sekolah', ['name' => 'Op', 'email' => '111', 'sekolah_id' => $a->id])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        User::whereKey($id)->update(['phone' => '0812']);
        $this->putJson("/operator-sekolah/$id", ['name' => 'Op 2', 'email' => '111', 'password' => '', 'sekolah_id' => $b->id])
            ->assertOk()->assertJsonPath('data.sekolah_nama', 'Sekolah 2');

        $user = User::find($id);
        $this->assertSame('0812', $user->phone);
        $this->assertTrue(Hash::check('111', $user->password), 'Password kosong tidak boleh mengubah password lama');

        $this->putJson("/operator-sekolah/$id", ['name' => 'Op 2', 'email' => '111', 'password' => 'rahasia1', 'sekolah_id' => $b->id])->assertOk();
        $this->assertTrue(Hash::check('rahasia1', $user->fresh()->password));

        $this->deleteJson("/operator-sekolah/$id")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $id]);
    }

    public function test_crud_kecamatan(): void
    {
        $this->masukSebagai(1);
        $kota = Kota::create(['nama' => 'Ambon']);

        $id = $this->postJson('/kecamatan', ['nama' => 'Sirimau', 'kota_id' => $kota->id])
            ->assertCreated()->assertJsonPath('data.kota_nama', 'Ambon')->json('data.id');
        $this->putJson("/kecamatan/$id", ['nama' => 'Nusaniwe', 'kota_id' => $kota->id])
            ->assertOk()->assertJsonPath('data.nama', 'Nusaniwe');
        $this->deleteJson("/kecamatan/$id")->assertOk();
        $this->assertDatabaseMissing('kecamatan', ['id' => $id]);
    }

    public function test_data_verifikasi_guru_per_halaman(): void
    {
        $this->masukSebagai(2);
        [$a, $b] = [$this->sekolah(1), $this->sekolah(2)];
        foreach (range(1, 12) as $i) {
            Guru::create(['nama' => "Guru $i", 'sekolah_id' => $a->id, 'status_verifikasi' => '1']);
        }
        Guru::create(['nama' => 'Baru', 'sekolah_id' => $b->id]);

        $this->getJson('/verifikasi-guru/data?draw=3&start=0&length=10')->assertOk()
            ->assertJsonPath('draw', 3)->assertJsonPath('recordsTotal', 13)
            ->assertJsonCount(10, 'data')->assertJsonPath('data.0.nama', 'Baru');
        $this->getJson('/verifikasi-guru/data?start=10&length=10')->assertJsonCount(3, 'data');
        $this->getJson('/verifikasi-guru/data?length=10&search[value]=baru+kota+menunggu')
            ->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.sekolah', 'Sekolah 2');
        $this->getJson('/verifikasi-guru/data?length=10&order[0][column]=2&order[0][dir]=desc')
            ->assertJsonPath('data.0.nama', 'Baru');
    }

    public function test_jumlah_query_tidak_bertambah_mengikuti_jumlah_data(): void
    {
        $halaman = [
            [1, '/operator-sekolah'], [1, '/kecamatan'],
            [2, '/verifikasi-sekolah'], [2, '/monitoring-guru'],
            [3, '/data-guru'], [4, '/datastatuslabkomputer-detail?status=Ada'],
        ];
        $isi = function (int $i) {
            $sekolah = $this->sekolah($i);
            User::factory()->create(['role' => 3, 'sekolah_id' => $sekolah->id]);
            Guru::create(['nama' => "Guru $i", 'sekolah_id' => 1]);
            $fasilitas = DB::table('sekolah_fasilitastik')->insertGetId(['sekolah_id' => $sekolah->id, 'periode_id' => Periode::aktif()->id]);
            DB::table('sekolah_fasilitastik_lab')->insert(['sekolah_fasilitastik_id' => $fasilitas]);
        };
        $ukur = function () use ($halaman) {
            return array_map(function ($h) {
                $this->masukSebagai($h[0], $h[0] === 3 ? 1 : null);

                return $this->jumlahQuery($h[1]);
            }, $halaman);
        };

        $isi(1);
        $awal = $ukur();
        foreach (range(2, 6) as $i) {
            $isi($i);
        }

        $this->assertSame($awal, $ukur());
    }
}
