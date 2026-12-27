<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data isian sekolah dan guru disimpan per periode. Semua data yang sudah ada menjadi milik periode 2025.
 *
 * Kolom lama di tabel sekolah sengaja tidak dihapus dan periode_id dibiarkan nullable, supaya
 * versi aplikasi sebelumnya masih bisa berjalan jika perubahan ini harus dibatalkan.
 */
return new class extends Migration
{
    private const TAHUN_DATA_LAMA = 2025;

    private const TABEL = ['guru', 'sekolah_sosekbud', 'sekolah_bantuan_status', 'sekolah_fasilitastik'];

    private const KOLOM_PROFIL = [
        'telepon', 'email', 'website', 'foto_sekolah', 'kepsek_nama', 'kepsek_hp', 'kepsek_foto', 'sk_ijin',
        'status_sekolah', 'status_akreditasi', 'status_tanah', 'jum_siswa_pria', 'jum_siswa_wanita', 'jum_guru',
        'unbk_status', 'unbk_tahun', 'status_verifikasi', 'keterangan_verifikasi',
    ];

    public function up(): void
    {
        Schema::create('sekolah_periode', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode')->restrictOnDelete();
            foreach (self::KOLOM_PROFIL as $kolom) {
                $table->string($kolom)->nullable();
            }
            $table->timestamps();
            $table->unique(['sekolah_id', 'periode_id']);
        });

        foreach (self::TABEL as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->foreignId('periode_id')->nullable()->constrained('periode')->restrictOnDelete();
            });
        }

        DB::transaction(function () {
            $periodeId = DB::table('periode')->where('tahun', self::TAHUN_DATA_LAMA)->orderBy('id')->value('id')
                ?? DB::table('periode')->insertGetId([
                    'tahun' => self::TAHUN_DATA_LAMA, 'created_at' => now(), 'updated_at' => now(),
                ]);

            // 2025 diaktifkan supaya semua data tetap tampil sampai admin mengaktifkan periode baru
            DB::table('periode')->update(['status' => 0]);
            DB::table('periode')->where('id', $periodeId)->update(['status' => 1]);

            foreach (self::TABEL as $tabel) {
                DB::table($tabel)->update(['periode_id' => $periodeId]);
            }

            // unbk_* ada di database live tetapi tidak pernah dibuat lewat migrasi
            $kolom = array_values(array_intersect(self::KOLOM_PROFIL, Schema::getColumnListing('sekolah')));
            $kolom = [...$kolom, 'created_at', 'updated_at'];
            DB::table('sekolah_periode')->insertUsing(
                ['sekolah_id', 'periode_id', ...$kolom],
                DB::table('sekolah')->select('id')->selectRaw('?', [$periodeId])->addSelect($kolom)
            );
        });
    }

    public function down(): void
    {
        foreach (self::TABEL as $tabel) {
            Schema::table($tabel, fn (Blueprint $table) => $table->dropConstrainedForeignId('periode_id'));
        }
        Schema::dropIfExists('sekolah_periode');
    }
};
