<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class FileUploadSanitizerService
{
    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    private const MAX_SIZE_BYTES = 5 * 1024 * 1024; // 5MB

    /**
     * Memvalidasi dan menyimpan berkas foto ke disk public dengan nama UUID acak
     * Task ID: ARC-009 / BE-008
     */
    public function storeImage(UploadedFile $file, string $subfolder): string
    {
        return $this->storeImageOnDisk($file, $subfolder, 'public');
    }

    /**
     * Memvalidasi dan menyimpan lampiran foto privat pada disk local.
     */
    public function storePrivateImage(UploadedFile $file, string $subfolder): string
    {
        return $this->storeImageOnDisk($file, $subfolder, 'local');
    }

    private function storeImageOnDisk(UploadedFile $file, string $subfolder, string $disk): string
    {
        // 1. Validasi Ukuran (Maks 5MB)
        if ($file->getSize() > self::MAX_SIZE_BYTES) {
            throw new InvalidArgumentException("Ukuran berkas melebihi batas maksimal 5MB.");
        }

        // 2. Validasi MIME Type Biner
        $mime = $file->getMimeType();
        if (!in_array($mime, self::ALLOWED_MIME_TYPES, true)) {
            throw new InvalidArgumentException("Format berkas [{$mime}] tidak didukung. Hanya format JPG, PNG, dan WebP yang diperbolehkan.");
        }

        // 3. Sanitasi Nama Berkas dengan UUID v4
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new InvalidArgumentException('Unsupported image MIME type.'),
        };
        $fileName = Str::uuid()->toString() . '.' . $extension;

        // 4. Simpan ke disk tujuan
        $storedPath = $file->storeAs($subfolder, $fileName, $disk);
        if (!is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('Gagal menyimpan gambar ke penyimpanan.');
        }

        return $storedPath;
    }

    /**
     * Menghapus berkas setelah referensi database-nya dihapus.
     */
    public function deleteImage(?string $path): bool
    {
        if (!$path) {
            return false;
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($path)) {
            return false;
        }

        if (!$disk->delete($path)) {
            throw new RuntimeException('Gagal menghapus gambar dari penyimpanan.');
        }

        return true;
    }
}

