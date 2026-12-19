<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class ImageServiceTest extends TestCase
{
    public function test_process_album_photo_converts_images_to_webp_and_never_upscales_small_photos(): void
    {
        Storage::fake('public');

        $service = app(ImageService::class);

        // Gambar besar (2200x1400 JPG) harus di-scaleDown menjadi 720px dan 1500px dengan rasio terjaga.
        $largeJpg = UploadedFile::fake()->image('kegiatan-besar.jpg', 2200, 1400);
        $largeResult = $service->processAlbumPhoto($largeJpg, 'albums/10');

        Storage::disk('public')->assertExists($largeResult['thumb_path']);
        Storage::disk('public')->assertExists($largeResult['large_path']);

        $thumbBin = Storage::disk('public')->get($largeResult['thumb_path']);
        $largeBin = Storage::disk('public')->get($largeResult['large_path']);

        $this->assertStringStartsWith('RIFF', $thumbBin);
        $this->assertSame('WEBP', substr($thumbBin, 8, 4));
        $this->assertStringStartsWith('RIFF', $largeBin);
        $this->assertSame('WEBP', substr($largeBin, 8, 4));

        $thumbImg = $service->manager()->read($thumbBin);
        $largeImg = $service->manager()->read($largeBin);
        $this->assertSame(720, $thumbImg->width());
        $this->assertSame(1500, $largeImg->width());
        $this->assertLessThan($thumbImg->width(), $thumbImg->height());

        // Gambar kecil (420x300 PNG) TIDAK boleh dibesarkan (no upscaling).
        $smallPng = UploadedFile::fake()->image('kecil.png', 420, 300);
        $smallResult = $service->processAlbumPhoto($smallPng, 'albums/10');

        $smallThumbImg = $service->manager()->read(Storage::disk('public')->get($smallResult['thumb_path']));
        $smallLargeImg = $service->manager()->read(Storage::disk('public')->get($smallResult['large_path']));

        $this->assertSame(420, $smallThumbImg->width());
        $this->assertSame(300, $smallThumbImg->height());
        $this->assertSame(420, $smallLargeImg->width());
        $this->assertSame(300, $smallLargeImg->height());
    }

    public function test_process_cover_or_thumbnail_preserves_all_aspect_ratios_within_bounds_without_cropping(): void
    {
        Storage::fake('public');

        $service = app(ImageService::class);

        $cases = [
            // 16:9 landscape -> dibatasi lebar 1280
            ['name' => 'landscape-16-9.jpg', 'inW' => 1920, 'inH' => 1080, 'outW' => 1280, 'outH' => 720],
            // 1:1 square -> dibatasi lebar 1280
            ['name' => 'square-1-1.png', 'inW' => 1500, 'inH' => 1500, 'outW' => 1280, 'outH' => 1280],
            // 4:5 Instagram feed -> tidak di-upscale (sudah di bawah 1280x1600)
            ['name' => 'portrait-4-5.jpg', 'inW' => 1080, 'inH' => 1350, 'outW' => 1080, 'outH' => 1350],
            // 9:16 Instagram Reels -> dibatasi tinggi 1600 dengan rasio 9:16 utuh (900x1600)
            ['name' => 'reels-9-16.jpg', 'inW' => 1080, 'inH' => 1920, 'outW' => 900, 'outH' => 1600],
        ];

        foreach ($cases as $case) {
            $file = UploadedFile::fake()->image($case['name'], $case['inW'], $case['inH']);
            $path = $service->processCoverOrThumbnail($file, 'videos', maxWidth: 1280, quality: 82, maxHeight: 1600);

            Storage::disk('public')->assertExists($path);
            $img = $service->manager()->read((string) Storage::disk('public')->get($path));

            $this->assertSame($case['outW'], $img->width(), "Lebar output salah untuk {$case['name']}");
            $this->assertSame($case['outH'], $img->height(), "Tinggi output salah untuk {$case['name']}");
        }
    }

    public function test_image_service_strips_all_exif_metadata_from_album_photos_and_thumbnails(): void
    {
        Storage::fake('public');

        $tempPath = $this->createJpegWithRealExifMetadata('LapasTestCamera', 'SensitiveGPSDevice99');

        try {
            // Pastikan file sumber benar-benar membawa metadata EXIF yang terbaca PHP.
            if (function_exists('exif_read_data')) {
                $sourceExif = @exif_read_data($tempPath);
                $this->assertIsArray($sourceExif);
                $this->assertSame('LapasTestCamera', $sourceExif['Make'] ?? null);
                $this->assertSame('SensitiveGPSDevice99', $sourceExif['Model'] ?? null);
            }

            $uploaded = new UploadedFile($tempPath, 'foto-dengan-exif.jpg', 'image/jpeg', null, true);
            $service = app(ImageService::class);

            $albumPaths = $service->processAlbumPhoto($uploaded, 'albums/exif-check');
            $coverPath = $service->processCoverOrThumbnail($uploaded, 'thumbnails/exif-check', 800, 80);

            foreach ([$albumPaths['thumb_path'], $albumPaths['large_path'], $coverPath] as $storedPath) {
                Storage::disk('public')->assertExists($storedPath);
                $binary = Storage::disk('public')->get($storedPath);

                $this->assertStringStartsWith('RIFF', $binary);
                $this->assertSame('WEBP', substr($binary, 8, 4));
                $this->assertStringNotContainsString('LapasTestCamera', $binary);
                $this->assertStringNotContainsString('SensitiveGPSDevice99', $binary);
                $this->assertStringNotContainsString('Exif', $binary);
                $this->assertFalse($this->webpContainsChunk($binary, 'EXIF'), 'Output WebP tidak boleh menyimpan chunk EXIF.');
            }
        } finally {
            @unlink($tempPath);
        }
    }

    public function test_image_service_rejects_spoofed_non_images_and_oversized_files_fail_fast(): void
    {
        Storage::fake('public');

        $service = app(ImageService::class);

        // 1. File skrip teks dengan ekstensi .jpg palsu wajib ditolak.
        $spoofed = UploadedFile::fake()->createWithContent('berbahaya.jpg', '<?php echo "hello";');

        try {
            $service->processAlbumPhoto($spoofed, 'albums/reject');
            $this->fail('File non-gambar dengan ekstensi .jpg palsu seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Format gambar', $e->getMessage());
        }

        // 2. File melebihi batas maksimal 10 MB (10241 KB) wajib ditolak sebelum pemrosesan.
        $oversized = UploadedFile::fake()->create('terlalu-besar.jpg', 10241, 'image/jpeg');

        try {
            $service->processAlbumPhoto($oversized, 'albums/reject');
            $this->fail('File melebihi 10 MB seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('10 MB', $e->getMessage());
        }

        $this->assertSame([], Storage::disk('public')->allFiles(), 'Tidak boleh ada file orphan tertulis saat validasi gagal.');
    }

    public function test_delete_files_is_idempotent_and_ignores_external_urls_or_traversal_paths(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('albums/1/thumb/sample.webp', 'dummy-webp');

        $service = app(ImageService::class);
        $service->deleteFiles([
            'albums/1/thumb/sample.webp',
            'albums/1/thumb/sample.webp',
            'https://example.com/external.webp',
            '../secret.env',
            '',
            null,
        ]);

        Storage::disk('public')->assertMissing('albums/1/thumb/sample.webp');

        // Panggil ulang untuk membuktikan idempotensi (tidak melempar exception).
        $service->deleteFiles('albums/1/thumb/sample.webp');
        $this->assertTrue(true);
    }

    public function test_optional_text_watermark_applies_only_to_large_photo_and_preserves_exif_stripping(): void
    {
        Storage::fake('public');

        // Buat foto JPEG dengan EXIF nyata dan latar gelap solid agar kontras watermark putih terukur deterministik.
        $tempPath = $this->createJpegWithRealExifMetadata('WatermarkTestCam', 'GPSDevice42');

        try {
            $service = app(ImageService::class);
            $uploadedClean = new UploadedFile($tempPath, 'foto-clean.jpg', 'image/jpeg', null, true);
            $uploadedWatermarked = new UploadedFile($tempPath, 'foto-wm.jpg', 'image/jpeg', null, true);

            $cleanPaths = $service->processAlbumPhoto(
                $uploadedClean,
                'albums/wm-off',
                applyWatermark: false,
                watermarkText: 'Dokumentasi © Lapas Perempuan Semarang'
            );

            $wmPaths = $service->processAlbumPhoto(
                $uploadedWatermarked,
                'albums/wm-on',
                applyWatermark: true,
                watermarkText: 'Dokumentasi © Lapas Perempuan Semarang'
            );

            $cleanLargeBin = Storage::disk('public')->get($cleanPaths['large_path']);
            $wmLargeBin = Storage::disk('public')->get($wmPaths['large_path']);
            $cleanThumbBin = Storage::disk('public')->get($cleanPaths['thumb_path']);
            $wmThumbBin = Storage::disk('public')->get($wmPaths['thumb_path']);

            // Versi large dengan watermark wajib berbeda dari versi tanpa watermark (teks tergambar di kanan bawah).
            $this->assertNotSame($cleanLargeBin, $wmLargeBin);

            // Versi thumb wajib tetap bersih identik (watermark tidak boleh menempel pada thumbnail grid).
            $this->assertSame($cleanThumbBin, $wmThumbBin);

            // Verifikasi piksel sudut kanan bawah pada large berubah lebih terang akibat teks watermark putih semi-transparan.
            $wmGd = imagecreatefromwebp('data://image/webp;base64,'.base64_encode($wmLargeBin));
            $cleanGd = imagecreatefromwebp('data://image/webp;base64,'.base64_encode($cleanLargeBin));
            $this->assertNotFalse($wmGd);
            $this->assertNotFalse($cleanGd);

            $width = imagesx($wmGd);
            $height = imagesy($wmGd);
            $diffPixels = 0;

            for ($y = (int) floor($height * 0.75); $y < $height; $y += 2) {
                for ($x = (int) floor($width * 0.30); $x < $width; $x += 2) {
                    if (imagecolorat($wmGd, $x, $y) !== imagecolorat($cleanGd, $x, $y)) {
                        $diffPixels++;
                    }
                }
            }

            imagedestroy($wmGd);
            imagedestroy($cleanGd);

            $this->assertGreaterThan(20, $diffPixels, 'Area sudut kanan bawah versi large seharusnya memiliki piksel teks watermark.');

            // Pastikan file WebP ber-watermark tetap bersih total dari metadata EXIF.
            $this->assertStringNotContainsString('WatermarkTestCam', $wmLargeBin);
            $this->assertStringNotContainsString('GPSDevice42', $wmLargeBin);
            $this->assertFalse($this->webpContainsChunk($wmLargeBin, 'EXIF'));
        } finally {
            @unlink($tempPath);
        }
    }

    public function test_heic_configuration_and_validation_handles_valid_headers_and_rejects_spoofed_heic(): void
    {
        $this->assertContains('heic', config('media.allowed_mimes'));
        $this->assertContains('heif', config('media.allowed_mimes'));
        $this->assertContains('image/heic', config('media.allowed_mime_types'));
        $this->assertContains('image/heif', config('media.allowed_mime_types'));

        $service = app(ImageService::class);

        // 1. File teks palsu dengan ekstensi .heic wajib ditolak sebagai format tidak didukung.
        $spoofedHeic = UploadedFile::fake()->createWithContent('palsu.heic', '<?php echo "evil";');

        try {
            $service->validateUploadedImage($spoofedHeic);
            $this->fail('File non-gambar dengan ekstensi .heic palsu seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('HEIC', $e->getMessage());
        }

        // 2. Berkas biner dengan header ISOBMFF ftypheic valid dikenali sebagai HEIC;
        //    jika server hanya memiliki driver GD (tanpa Imagick+libheif), beri pesan panduan yang jelas.
        $heicHeaderBinary = pack('N', 24).'ftypheic'.pack('N', 0).'mif1heic';
        $rawHeic = UploadedFile::fake()->createWithContent('iphone-photo.heic', $heicHeaderBinary);

        if (! $service->supportsHeic()) {
            try {
                $service->validateUploadedImage($rawHeic);
                $this->fail('Server GD tanpa Imagick+libheif seharusnya memberi panduan konversi untuk HEIC mentah.');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('driver GD', $e->getMessage());
                $this->assertStringContainsString('HEIC', $e->getMessage());
            }
        } else {
            // Pada server dengan Imagick+libheif, berkas header stub tanpa payload piksel akan ditolak sebagai HEIC rusak.
            $this->expectException(InvalidArgumentException::class);
            $service->validateUploadedImage($rawHeic);
        }
    }

    /**
     * Hasilkan file JPEG sementara dengan segmen APP1 EXIF biner valid (Make & Model).
     */
    private function createJpegWithRealExifMetadata(string $make, string $model): string
    {
        $canvas = imagecreatetruecolor(640, 480);
        $navy = imagecolorallocate($canvas, 15, 36, 62);
        imagefilledrectangle($canvas, 0, 0, 640, 480, $navy);

        ob_start();
        imagejpeg($canvas, null, 85);
        $rawJpeg = (string) ob_get_clean();
        imagedestroy($canvas);

        $makeVal = $make."\0";
        $modelVal = $model."\0";

        // TIFF header (8 byte) + count (2 byte) + 2 entries (24 byte) + next IFD offset (4 byte) = 38 byte.
        $makeOffset = 38;
        $modelOffset = $makeOffset + strlen($makeVal);

        $tiff = 'II'
            .pack('vV', 42, 8)
            .pack('v', 2)
            .pack('vvVV', 0x010F, 2, strlen($makeVal), $makeOffset)
            .pack('vvVV', 0x0110, 2, strlen($modelVal), $modelOffset)
            .pack('V', 0)
            .$makeVal
            .$modelVal;

        $app1Payload = "Exif\x00\x00".$tiff;
        $app1Segment = "\xFF\xE1".pack('n', strlen($app1Payload) + 2).$app1Payload;

        // Sisipkan APP1 tepat setelah marker SOI (\xFF\xD8).
        $jpegWithExif = substr($rawJpeg, 0, 2).$app1Segment.substr($rawJpeg, 2);

        $tempPath = tempnam(sys_get_temp_dir(), 'lpp_exif_');
        $jpgPath = $tempPath.'.jpg';
        @unlink($tempPath);
        file_put_contents($jpgPath, $jpegWithExif);

        return $jpgPath;
    }

    private function webpContainsChunk(string $binary, string $fourCc): bool
    {
        $length = strlen($binary);
        $offset = 12; // Lewati header RIFF (4) + file size (4) + WEBP (4).

        while ($offset + 8 <= $length) {
            $chunkId = substr($binary, $offset, 4);
            $chunkSizeData = unpack('Vsize', substr($binary, $offset + 4, 4));
            $chunkSize = (int) ($chunkSizeData['size'] ?? 0);

            if ($chunkId === $fourCc) {
                return true;
            }

            // RIFF chunk padding ke kelipatan 2 byte.
            $offset += 8 + $chunkSize + ($chunkSize % 2);
        }

        return false;
    }
}
