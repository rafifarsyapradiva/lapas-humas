<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use RuntimeException;
use Throwable;

class ImageService
{
    private readonly ImageManager $manager;

    private readonly string $driverName;

    private readonly string $disk;

    public function __construct(?string $driver = null, ?string $disk = null)
    {
        $this->driverName = strtolower($driver ?? (string) config('media.driver', 'gd'));
        $this->disk = $disk ?? (string) config('media.disk', 'public');
        $this->manager = $this->createManager($this->driverName);
    }

    /**
     * Kembalikan instance ImageManager aktif (Intervention Image v3).
     */
    public function manager(): ImageManager
    {
        return $this->manager;
    }

    /**
     * Kembalikan nama driver gambar aktif ('gd' atau 'imagick').
     */
    public function driverName(): string
    {
        return $this->driverName;
    }

    /**
     * Kembalikan nama filesystem disk target penyimpanan media.
     */
    public function diskName(): string
    {
        return $this->disk;
    }

    /**
     * Verifikasi dukungan format WebP secara aktual pada driver PHP aktif.
     */
    public function supportsWebp(): bool
    {
        if ($this->driverName === 'imagick') {
            return extension_loaded('imagick')
                && class_exists(\Imagick::class)
                && in_array('WEBP', \Imagick::queryFormats('WEBP'), true);
        }

        if (! extension_loaded('gd') || ! function_exists('gd_info')) {
            return false;
        }

        $info = gd_info();

        return ! empty($info['WebP Support']);
    }

    /**
     * Proses foto dokumentasi album menjadi dua versi WebP (thumb & large)
     * dengan rotasi EXIF otomatis dan pembersihan seluruh metadata EXIF.
     *
     * @return array{thumb_path: string, large_path: string}
     */
    public function processAlbumPhoto(UploadedFile $file, string $directory = 'albums'): array
    {
        $baseDir = trim($directory, '/');
        $uuid = (string) Str::uuid();

        $largeMaxWidth = (int) config('media.sizes.large.max_width', 1500);
        $largeQuality = (int) config('media.sizes.large.quality', 82);
        $thumbMaxWidth = (int) config('media.sizes.thumb.max_width', 720);
        $thumbQuality = (int) config('media.sizes.thumb.quality', 80);

        $largePath = "{$baseDir}/large/{$uuid}.webp";
        $thumbPath = "{$baseDir}/thumb/{$uuid}.webp";
        $writtenPaths = [];

        try {
            $sourcePath = $file->getRealPath();
            if ($sourcePath === false) {
                throw new RuntimeException('File unggahan tidak memiliki path fisik yang valid.');
            }

            $image = $this->manager->read($sourcePath)->orient();
            $image->scaleDown(width: $largeMaxWidth);

            $largeEncoded = $image->encode(new WebpEncoder(quality: $largeQuality, strip: true));
            $this->putFile($largePath, (string) $largeEncoded);
            $writtenPaths[] = $largePath;

            // Jika lebar thumb <= large, gunakan kembali instance yang sudah di-orient untuk efisiensi memori.
            $thumbImage = $thumbMaxWidth <= $largeMaxWidth
                ? $image
                : $this->manager->read($sourcePath)->orient();
            $thumbImage->scaleDown(width: $thumbMaxWidth);

            $thumbEncoded = $thumbImage->encode(new WebpEncoder(quality: $thumbQuality, strip: true));
            $this->putFile($thumbPath, (string) $thumbEncoded);
            $writtenPaths[] = $thumbPath;

            return [
                'thumb_path' => $thumbPath,
                'large_path' => $largePath,
            ];
        } catch (Throwable $e) {
            // Pastikan tidak ada file yatim tertinggal jika proses gagal di tengah jalan.
            $this->deleteFiles($writtenPaths);

            throw new RuntimeException(
                sprintf('Gagal memproses foto album menjadi WebP: %s', $e->getMessage()),
                previous: $e
            );
        }
    }

    /**
     * Proses satu gambar (thumbnail Instagram/video, cover, Hero/About) ke WebP bebas EXIF.
     */
    public function processCoverOrThumbnail(
        UploadedFile $file,
        string $directory = 'thumbnails',
        ?int $maxWidth = null,
        ?int $quality = null
    ): string {
        $baseDir = trim($directory, '/');
        $uuid = (string) Str::uuid();
        $targetWidth = $maxWidth ?? (int) config('media.sizes.thumb.max_width', 720);
        $targetQuality = $quality ?? (int) config('media.sizes.thumb.quality', 80);
        $path = "{$baseDir}/{$uuid}.webp";

        try {
            $sourcePath = $file->getRealPath();
            if ($sourcePath === false) {
                throw new RuntimeException('File unggahan tidak memiliki path fisik yang valid.');
            }

            $encoded = $this->manager
                ->read($sourcePath)
                ->orient()
                ->scaleDown(width: $targetWidth)
                ->encode(new WebpEncoder(quality: $targetQuality, strip: true));

            $this->putFile($path, (string) $encoded);

            return $path;
        } catch (Throwable $e) {
            $this->deleteFiles($path);

            throw new RuntimeException(
                sprintf('Gagal memproses gambar menjadi WebP: %s', $e->getMessage()),
                previous: $e
            );
        }
    }

    /**
     * Hapus satu atau banyak file media dari disk storage secara aman dan idempoten.
     *
     * @param  string|array<int, ?string>|null  $paths
     */
    public function deleteFiles(string|array|null $paths): void
    {
        if ($paths === null) {
            return;
        }

        $items = is_array($paths) ? $paths : [$paths];
        $storage = Storage::disk($this->disk);

        $deletable = [];
        foreach ($items as $path) {
            if (! is_string($path)) {
                continue;
            }

            $normalized = ltrim(trim($path), '/');
            if ($normalized === '' || Str::startsWith($normalized, ['http://', 'https://'])) {
                continue;
            }

            if ($storage->exists($normalized)) {
                $deletable[] = $normalized;
            }
        }

        if ($deletable !== []) {
            $storage->delete($deletable);
        }
    }

    private function putFile(string $path, string $contents): void
    {
        $written = Storage::disk($this->disk)->put($path, $contents);

        if (! $written) {
            throw new RuntimeException("Gagal menulis file media ke storage disk [{$this->disk}]: {$path}");
        }
    }

    private function createManager(string $driver): ImageManager
    {
        return match ($driver) {
            'gd' => $this->createGdManager(),
            'imagick' => $this->createImagickManager(),
            default => throw new RuntimeException("Driver gambar tidak didukung: [{$driver}]. Gunakan 'gd' atau 'imagick'."),
        };
    }

    private function createGdManager(): ImageManager
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi PHP GD belum aktif. Aktifkan extension=gd di php.ini.');
        }

        return new ImageManager(new GdDriver);
    }

    private function createImagickManager(): ImageManager
    {
        if (! extension_loaded('imagick')) {
            throw new RuntimeException('Ekstensi PHP Imagick belum aktif. Gunakan driver gd atau aktifkan imagick.');
        }

        return new ImageManager(new ImagickDriver);
    }
}
