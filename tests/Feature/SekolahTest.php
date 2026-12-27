<?php

namespace Tests\Feature;

use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SekolahTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 1]);
    }

    private function tambah(string $npsn = '60100001')
    {
        return $this->postJson('/sekolah', ['npsn' => $npsn, 'nama' => 'SMA 1', 'tingkatan' => 'SMA']);
    }

    public function test_tambah_membuat_sekolah_sosekbud_dan_operator(): void
    {
        $this->actingAs($this->admin());

        $id = $this->tambah()->assertCreated()->assertJsonPath('sekolah.npsn', '60100001')->json('sekolah.id');

        $this->assertDatabaseHas('sekolah_sosekbud', ['sekolah_id' => $id]);
        $this->assertDatabaseHas('users', ['sekolah_id' => $id, 'email' => '60100001', 'role' => 3]);
    }

    public function test_npsn_yang_sudah_dipakai_ditolak(): void
    {
        $this->actingAs($this->admin());
        $this->tambah()->assertCreated();
        $this->tambah()->assertUnprocessable()->assertJsonValidationErrors('npsn');

        // NPSN dipakai akun lain: sekolah tidak boleh tersimpan setengah jalan
        User::factory()->create(['email' => '60100002']);
        $this->tambah('60100002')->assertUnprocessable()->assertJsonValidationErrors('npsn');
        $this->assertDatabaseMissing('sekolah', ['npsn' => '60100002']);
    }

    public function test_edit_memperbarui_sekolah_dan_login_operator(): void
    {
        $this->actingAs($this->admin());
        $id = $this->tambah()->json('sekolah.id');

        $this->putJson("/sekolah/$id", ['npsn' => '60100001', 'nama' => 'SMA Satu', 'tingkatan' => 'SMA'])
            ->assertOk()->assertJsonPath('sekolah.nama', 'SMA Satu');
        $this->putJson("/sekolah/$id", ['npsn' => '60100009', 'nama' => 'SMA Satu', 'tingkatan' => 'SMA'])->assertOk();

        $this->assertDatabaseHas('users', ['sekolah_id' => $id, 'email' => '60100009']);
    }

    public function test_hapus_menghapus_sekolah_dan_operator(): void
    {
        $this->actingAs($this->admin());
        $id = $this->tambah()->json('sekolah.id');

        $this->deleteJson("/sekolah/$id")->assertOk();

        $this->assertDatabaseMissing('sekolah', ['id' => $id]);
        $this->assertDatabaseMissing('users', ['sekolah_id' => $id]);
    }

    public function test_halaman_memuat_satu_form_untuk_semua_sekolah(): void
    {
        $this->actingAs($this->admin());
        foreach (range(1, 3) as $i) {
            Sekolah::create(['npsn' => "6010000$i", 'nama' => "SMA <b>$i</b>", 'tingkatan' => 'SMA']);
        }

        $isi = $this->get('/sekolah')->assertOk()->getContent();

        $this->assertSame(1, substr_count($isi, 'id="modalForm"'));
        $this->assertSame(1, substr_count($isi, 'id="modalHapus"'));
        $this->assertStringNotContainsString('<b>1</b>', $isi);
    }
}
