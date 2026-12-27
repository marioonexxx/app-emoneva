<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan foto unggahan sebagai WebP di disk "public".
 * Memakai GD karena exec() dimatikan di hosting.
 */
class FotoWebp
{
    public const MAKS_MB = 5;

    /** Foto kecil dalam MB bisa tetap beresolusi sangat besar dan menghabiskan memori saat dibuka. */
    private const MAKS_PIKSEL = 50_000_000;

    private const KUALITAS = 82;

    public static function aturan(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAKS_MB * 1024];
    }

    public static function pesan(string $field, string $label): array
    {
        return [
            "$field.max" => "$label maksimal ".self::MAKS_MB.' MB.',
            "$field.uploaded" => "$label gagal diunggah. Pastikan ukurannya tidak lebih dari ".self::MAKS_MB.' MB.',
            "$field.image" => "$label harus berupa gambar JPG, PNG, atau WebP.",
            "$field.mimes" => "$label harus berupa gambar JPG, PNG, atau WebP.",
        ];
    }

    /** @return string path relatif di disk "public" */
    public static function simpan(UploadedFile $file, string $folder, string $field): string
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info) {
            self::tolak($field, 'Foto tidak bisa dibaca. Coba gunakan foto lain.');
        }

        // Puncak memori: gambar asli ditambah satu salinan saat diputar atau disimpan, 4 byte per piksel.
        $piksel = $info[0] * $info[1];
        if ($piksel > self::MAKS_PIKSEL || ! self::siapkanMemori($piksel * 8 + 32 * 1024 * 1024)) {
            self::tolak($field, 'Resolusi foto terlalu besar. Perkecil dulu fotonya, lalu unggah lagi.');
        }

        $gambar = @imagecreatefromstring($file->get());
        if (! $gambar) {
            self::tolak($field, 'Foto tidak bisa dibaca. Coba gunakan foto lain.');
        }

        if (! imageistruecolor($gambar)) {
            imagepalettetotruecolor($gambar);
        }
        $gambar = self::tegakkan($gambar, $info[2] === IMAGETYPE_JPEG ? $file->getRealPath() : null);
        imagealphablending($gambar, false);
        imagesavealpha($gambar, true);

        ob_start();
        $berhasil = @imagewebp($gambar, null, self::KUALITAS);
        $isi = ob_get_clean();

        $path = $folder.'/'.Str::random(40).'.webp';
        if (! $berhasil || ! $isi || ! Storage::disk('public')->put($path, $isi)) {
            self::tolak($field, 'Foto gagal disimpan. Coba lagi atau gunakan foto lain.');
        }

        return $path;
    }

    /** WebP hasil GD tidak membawa EXIF, jadi foto HP harus diputar sebelum disimpan. */
    private static function tegakkan(GdImage $gambar, ?string $pathJpeg): GdImage
    {
        if (! $pathJpeg || ! function_exists('exif_read_data')) {
            return $gambar;
        }

        $orientasi = (int) ((@exif_read_data($pathJpeg) ?: [])['Orientation'] ?? 1);

        $sudut = match ($orientasi) {
            3, 4 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };
        if ($sudut) {
            $gambar = imagerotate($gambar, $sudut, 0) ?: $gambar;
        }
        if (in_array($orientasi, [2, 4, 5, 7], true)) {
            imageflip($gambar, IMG_FLIP_HORIZONTAL);
        }

        return $gambar;
    }

    private static function siapkanMemori(int $butuh): bool
    {
        $butuh += memory_get_usage(true);
        $batas = ini_parse_quantity(ini_get('memory_limit'));
        if ($batas < 0 || $batas >= $butuh) {
            return true;
        }

        return function_exists('ini_set') && @ini_set('memory_limit', (string) $butuh) !== false;
    }

    private static function tolak(string $field, string $pesan): never
    {
        throw ValidationException::withMessages([$field => $pesan]);
    }
}
