<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ImageService;
use App\Services\SiteSettingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FoundationSetupTest extends TestCase
{
    public function test_application_locale_timezone_and_media_config_match_prd(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('id', config('app.locale'));
        $this->assertSame('id', config('app.fallback_locale'));
        $this->assertSame('public', config('filesystems.default'));
        $this->assertSame(10240, config('media.max_upload_kb'));
        $this->assertSame(720, config('media.sizes.thumb.max_width'));
        $this->assertSame(1500, config('media.sizes.large.max_width'));
    }

    public function test_site_setting_helper_and_service_return_safe_defaults(): void
    {
        $this->assertTrue(function_exists('site_setting'));
        $this->assertSame(
            app(SiteSettingService::class),
            app(SiteSettingService::class),
            'SiteSettingService harus terdaftar sebagai singleton.'
        );
        $this->assertSame(
            'Fallback Value',
            site_setting('non_existent_setting_key', 'Fallback Value')
        );
    }

    public function test_image_service_supports_webp_converts_album_photo_and_deletes_files(): void
    {
        Storage::fake('public');

        $service = app(ImageService::class);

        $this->assertSame('gd', $service->driverName());
        $this->assertTrue($service->supportsWebp(), 'Driver GD lokal wajib mendukung format WebP.');

        $fakeUpload = UploadedFile::fake()->image('kegiatan-pembinaan.jpg', 2000, 1200);
        $result = $service->processAlbumPhoto($fakeUpload, 'albums/test');

        $this->assertStringEndsWith('.webp', $result['thumb_path']);
        $this->assertStringEndsWith('.webp', $result['large_path']);

        Storage::disk('public')->assertExists($result['thumb_path']);
        Storage::disk('public')->assertExists($result['large_path']);

        $thumbBinary = Storage::disk('public')->get($result['thumb_path']);
        $largeBinary = Storage::disk('public')->get($result['large_path']);

        // Header RIFF....WEBP memastikan output benar-benar berformat WebP valid.
        $this->assertStringStartsWith('RIFF', $thumbBinary);
        $this->assertSame('WEBP', substr($thumbBinary, 8, 4));
        $this->assertStringStartsWith('RIFF', $largeBinary);
        $this->assertSame('WEBP', substr($largeBinary, 8, 4));

        // Pastikan dimensi hasil sesuai batas config/media.php (720px & 1500px).
        $thumbImage = $service->manager()->read($thumbBinary);
        $largeImage = $service->manager()->read($largeBinary);
        $this->assertSame(720, $thumbImage->width());
        $this->assertSame(1500, $largeImage->width());

        // Verifikasi penghapusan file fisik aman dan tuntas.
        $service->deleteFiles([$result['thumb_path'], $result['large_path']]);
        Storage::disk('public')->assertMissing($result['thumb_path']);
        Storage::disk('public')->assertMissing($result['large_path']);
    }
}
