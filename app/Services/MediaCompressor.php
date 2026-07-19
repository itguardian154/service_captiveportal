<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

/**
 * Kompresi otomatis file iklan (sponsor) sebelum disimpan.
 *
 * - Gambar (jpg/jpeg/png): di-resize (max width) + dikompres kualitasnya
 *   pakai Intervention Image. GIF sengaja TIDAK dikompres supaya animasinya
 *   tidak rusak.
 * - Video (mp4/mov/avi): di-resize resolusi + turunkan bitrate + convert ke
 *   MP4 (H.264/AAC) pakai ffmpeg. Sekaligus menyeragamkan format supaya
 *   .mov/.avi tetap bisa diputar di browser (Chrome, dll).
 *
 * Kalau ffmpeg tidak tersedia di server, atau proses kompresi gagal karena
 * sebab apapun, kita FALLBACK ke file asli (tidak dikompres) supaya upload
 * tidak pernah gagal total hanya gara-gara kompresi bermasalah.
 */
class MediaCompressor
{
    // ================= KONFIGURASI =================
    private const IMAGE_MAX_WIDTH = 1080;   // px — cukup untuk tampilan captive portal (card lebar ~420px)
    private const IMAGE_QUALITY   = 78;     // 0-100, JPEG quality
    private const VIDEO_MAX_WIDTH = 1080;   // px
    private const VIDEO_CRF       = 28;     // 18=hampir lossless, 28=kompres kuat, 51=terjelek
    private const VIDEO_PRESET    = 'veryfast'; // kecepatan encode ffmpeg
    private const VIDEO_TIMEOUT   = 180;    // detik, batas waktu proses ffmpeg

    /**
     * Kompres file gambar/video dan simpan ke disk 'public' di folder $folder.
     * Return array berisi path relatif, mime type, dan nama file asli.
     */
    public static function store(UploadedFile $file, string $folder = 'sponsors'): array
    {
        $mime = $file->getMimeType();

        if (Str::startsWith($mime, 'image/')) {
            return self::storeImage($file, $folder, $mime);
        }

        if (Str::startsWith($mime, 'video/')) {
            return self::storeVideo($file, $folder, $mime);
        }

        // Tipe lain (harusnya tidak terjadi karena sudah divalidasi di controller)
        $path = $file->store($folder, 'public');
        return [
            'file_path' => $path,
            'file_type' => $mime,
            'file_name' => $file->getClientOriginalName(),
        ];
    }

    // ================= GAMBAR =================
    private static function storeImage(UploadedFile $file, string $folder, string $mime): array
    {
        $originalName = $file->getClientOriginalName();

        // GIF (animasi) jangan dikompres — Intervention akan merusak animasinya.
        if ($mime === 'image/gif') {
            $path = $file->store($folder, 'public');
            return ['file_path' => $path, 'file_type' => $mime, 'file_name' => $originalName];
        }

        try {
            $manager = new ImageManager(new Driver());
            $image = $manager->read($file->getRealPath());

            // Resize hanya kalau lebih besar dari batas (tidak upscale gambar kecil)
            $image->scaleDown(width: self::IMAGE_MAX_WIDTH);

            $filename = $folder . '/' . Str::uuid() . '.jpg';
            $fullPath = storage_path('app/public/' . $filename);

            $image->toJpeg(quality: self::IMAGE_QUALITY)->save($fullPath);

            Log::info("Sponsor image dikompres: {$originalName} -> {$filename}");

            return [
                'file_path' => $filename,
                'file_type' => 'image/jpeg',
                'file_name' => $originalName,
            ];
        } catch (\Throwable $e) {
            Log::warning('Kompresi gambar gagal, simpan file asli: ' . $e->getMessage());
            $path = $file->store($folder, 'public');
            return ['file_path' => $path, 'file_type' => $mime, 'file_name' => $originalName];
        }
    }

    // ================= VIDEO =================
    private static function storeVideo(UploadedFile $file, string $folder, string $mime): array
    {
        $originalName = $file->getClientOriginalName();

        if (! self::ffmpegAvailable()) {
            Log::warning('ffmpeg tidak ditemukan di server, video disimpan tanpa kompresi.');
            $path = $file->store($folder, 'public');
            return ['file_path' => $path, 'file_type' => $mime, 'file_name' => $originalName];
        }

        // Simpan file asli sementara dulu supaya ffmpeg punya input yang valid
        $tempPath = $file->store('tmp', 'local');
        $inputFullPath = storage_path('app/private/' . $tempPath);
        if (! file_exists($inputFullPath)) {
            // fallback lokasi lama Laravel (tergantung disk config)
            $inputFullPath = storage_path('app/' . $tempPath);
        }

        $outFilename = $folder . '/' . Str::uuid() . '.mp4';
        $outFullPath = storage_path('app/public/' . $outFilename);

        try {
            $ffmpeg = self::ffmpegBinary();

            $result = Process::timeout(self::VIDEO_TIMEOUT)->run([
                $ffmpeg,
                '-y',
                '-i', $inputFullPath,
                '-vf', "scale='min(" . self::VIDEO_MAX_WIDTH . ",iw)':-2",
                '-c:v', 'libx264',
                '-preset', self::VIDEO_PRESET,
                '-crf', (string) self::VIDEO_CRF,
                '-c:a', 'aac',
                '-b:a', '128k',
                '-movflags', '+faststart',
                $outFullPath,
            ]);

            @unlink($inputFullPath);

            if (! $result->successful() || ! file_exists($outFullPath) || filesize($outFullPath) === 0) {
                throw new \RuntimeException('ffmpeg gagal: ' . $result->errorOutput());
            }

            Log::info("Sponsor video dikompres: {$originalName} -> {$outFilename}");

            return [
                'file_path' => $outFilename,
                'file_type' => 'video/mp4',
                'file_name' => $originalName,
            ];
        } catch (\Throwable $e) {
            Log::warning('Kompresi video gagal, simpan file asli: ' . $e->getMessage());
            @unlink($outFullPath);

            // Fallback: simpan file asli (kalau masih ada di tmp, pindahkan; kalau sudah kehapus, minta upload ulang)
            if (file_exists($inputFullPath)) {
                $fallbackName = $folder . '/' . Str::uuid() . '.' . $file->getClientOriginalExtension();
                $fallbackFull = storage_path('app/public/' . $fallbackName);
                @rename($inputFullPath, $fallbackFull);
                return ['file_path' => $fallbackName, 'file_type' => $mime, 'file_name' => $originalName];
            }

            $path = $file->store($folder, 'public');
            return ['file_path' => $path, 'file_type' => $mime, 'file_name' => $originalName];
        }
    }

    private static function ffmpegBinary(): string
    {
        return env('FFMPEG_PATH', 'ffmpeg');
    }

    private static function ffmpegAvailable(): bool
    {
        try {
            $result = Process::timeout(5)->run([self::ffmpegBinary(), '-version']);
            return $result->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Hapus file lama dari disk 'public' (dipanggil saat update/destroy sponsor).
     */
    public static function delete(?string $path): void
    {
        if ($path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
        }
    }
}