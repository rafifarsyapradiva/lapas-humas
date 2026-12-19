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
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Typography\FontFactory;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ImageService
{
    private const MAX_IMAGE_DIMENSION = 12000;

    private const MAX_IMAGE_PIXELS = 64_000_000;

    private const MAX_WATERMARK_TEXT_LENGTH = 120;

    /**
     * @var list<string>
     */
    private const HEIC_MIME_TYPES = [
        'image/heic',
        'image/heif',
        'image/heic-sequence',
        'image/heif-sequence',
    ];

    /**
     * Brand utama ISOBMFF (ftyp) milik berkas gambar HEIC/HEIF.
     *
     * @var list<string>
     */
    private const HEIC_MAJOR_BRANDS = [
        'heic',
        'heix',
        'hevc',
        'hevx',
        'heim',
        'heis',
    ];

    /**
     * Brand kontainer HEIF generik yang sah jika bukan AVIF.
     *
     * @var list<string>
     */
    private const HEIF_CONTAINER_BRANDS = [
        'mif1',
        'msf1',
    ];

    private readonly ImageManager $manager;

    private readonly string $driverName;

    private readonly string $disk;

    private readonly ?SiteSettingService $siteSettingService;

    public function __construct(
        ?string $driver = null,
        ?string $disk = null,
        ?SiteSettingService $siteSettingService = null
    ) {
        $this->driverName = strtolower($driver ?? (string) config('media.driver', 'gd'));
        $this->disk = $disk ?? (string) config('media.disk', 'public');
        $this->manager = $this->createManager($this->driverName);
        $this->siteSettingService = $siteSettingService;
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
     * Verifikasi dukungan decode format HEIC/HEIF langsung di sisi server (Imagick + libheif).
     */
    public function supportsHeic(): bool
    {
        if (! extension_loaded('imagick') || ! class_exists(\Imagick::class)) {
            return false;
        }

        try {
            $heicFormats = \Imagick::queryFormats('HEIC');
            $heifFormats = \Imagick::queryFormats('HEIF');

            return in_array('HEIC', $heicFormats, true) || in_array('HEIF', $heifFormats, true);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Validasi fail-fast file gambar unggahan (validitas upload, ukuran maks 10 MB,
     * MIME aktual via finfo, tipe raster, dan batas dimensi anti-decompression bomb).
     *
     * @throws InvalidArgumentException
     */
    public function validateUploadedImage(UploadedFile $file): string
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('File gambar tidak valid atau gagal diunggah ke server.');
        }

        $sourcePath = $file->getRealPath();
        if ($sourcePath === false || ! is_file($sourcePath)) {
            throw new InvalidArgumentException('File unggahan tidak memiliki path fisik yang dapat dibaca.');
        }

        $maxKb = max(1, (int) config('media.max_upload_kb', 10240));
        $maxBytes = $maxKb * 1024;
        $fileSize = $file->getSize();
        if (! is_int($fileSize) || $fileSize <= 0) {
            $fallbackSize = @filesize($sourcePath);
            $fileSize = is_int($fallbackSize) ? $fallbackSize : 0;
        }

        if ($fileSize <= 0) {
            throw new InvalidArgumentException('File gambar kosong atau tidak dapat dibaca.');
        }

        if ($fileSize > $maxBytes) {
            $maxMb = (int) round($maxKb / 1024);

            throw new InvalidArgumentException("Ukuran file gambar melebihi batas maksimal {$maxMb} MB.");
        }

        // Gunakan deteksi MIME berbasis isi biner aktual (finfo) langsung pada file fisik.
        $detectedMime = $this->detectBinaryMimeType($sourcePath, $file);
        $allowedMimeTypes = array_map(
            static fn (mixed $mime): string => strtolower((string) $mime),
            (array) config('media.allowed_mime_types', [
                'image/jpeg',
                'image/png',
                'image/webp',
                'image/heic',
                'image/heif',
                'image/heic-sequence',
                'image/heif-sequence',
            ])
        );

        if ($detectedMime === '' || ! in_array($detectedMime, $allowedMimeTypes, true)) {
            throw new InvalidArgumentException('Format gambar tidak didukung. Gunakan file JPG, JPEG, PNG, WebP, atau HEIC yang valid.');
        }

        if (in_array($detectedMime, self::HEIC_MIME_TYPES, true)) {
            $this->validateHeicImage($sourcePath);

            return $sourcePath;
        }

        $imageInfo = @getimagesize($sourcePath);
        if ($imageInfo === false) {
            throw new InvalidArgumentException('File gambar rusak atau bukan berkas gambar raster yang valid.');
        }

        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);
        $imageType = (int) ($imageInfo[2] ?? 0);

        $allowedImageTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        if (! in_array($imageType, $allowedImageTypes, true)) {
            throw new InvalidArgumentException('Tipe berkas gambar tidak diizinkan. Hanya JPG, PNG, WebP, dan HEIC yang diperbolehkan.');
        }

        $this->assertSafeDimensions($width, $height);

        return $sourcePath;
    }

    /**
     * Proses foto dokumentasi album menjadi dua versi WebP (thumb & large)
     * dengan rotasi EXIF otomatis, pembersihan seluruh metadata EXIF,
     * serta watermark teks tipis semi-transparan opsional pada versi large (lightbox).
     *
     * @return array{thumb_path: string, large_path: string}
     */
    public function processAlbumPhoto(
        UploadedFile $file,
        string $directory = 'albums',
        ?bool $applyWatermark = null,
        ?string $watermarkText = null
    ): array {
        $sourcePath = $this->validateUploadedImage($file);

        $baseDir = trim($directory, '/');
        $uuid = (string) Str::uuid();

        $largeMaxWidth = (int) config('media.sizes.large.max_width', 1500);
        $largeQuality = (int) config('media.sizes.large.quality', 82);
        $thumbMaxWidth = (int) config('media.sizes.thumb.max_width', 720);
        $thumbQuality = (int) config('media.sizes.thumb.quality', 80);

        $largePath = "{$baseDir}/large/{$uuid}.webp";
        $thumbPath = "{$baseDir}/thumb/{$uuid}.webp";
        $writtenPaths = [];

        $resolvedWatermarkText = $this->resolveWatermarkText($applyWatermark, $watermarkText);

        try {
            $image = $this->readImageForProcessing($sourcePath, $file);
            $image->scaleDown(width: $largeMaxWidth);

            // Jika watermark aktif, kloning kanvas bersih terlebih dahulu untuk versi thumb
            // agar grid thumbnail tetap bersih dan watermark hanya menempel pada versi large (lightbox).
            $thumbImage = $thumbMaxWidth <= $largeMaxWidth
                ? ($resolvedWatermarkText !== null ? clone $image : $image)
                : $this->readImageForProcessing($sourcePath, $file);

            if ($resolvedWatermarkText !== null) {
                $this->applySubtleTextWatermark($image, $resolvedWatermarkText);
            }

            $largeEncoded = $image->encode(new WebpEncoder(quality: $largeQuality, strip: true));
            $this->putFile($largePath, (string) $largeEncoded);
            $writtenPaths[] = $largePath;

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
     * Proses satu gambar (thumbnail Instagram/video, cover, Hero/About) ke WebP bebas EXIF
     * dengan tetap mempertahankan rasio aspek asli tanpa crop (scaleDown proporsional).
     */
    public function processCoverOrThumbnail(
        UploadedFile $file,
        string $directory = 'thumbnails',
        ?int $maxWidth = null,
        ?int $quality = null,
        ?int $maxHeight = null
    ): string {
        $sourcePath = $this->validateUploadedImage($file);

        $baseDir = trim($directory, '/');
        $uuid = (string) Str::uuid();
        $targetWidth = $maxWidth ?? (int) config('media.sizes.thumb.max_width', 720);
        $targetQuality = $quality ?? (int) config('media.sizes.thumb.quality', 80);
        $path = "{$baseDir}/{$uuid}.webp";

        try {
            $encoded = $this->readImageForProcessing($sourcePath, $file)
                ->scaleDown(width: $targetWidth, height: $maxHeight)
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
            if (
                $normalized === ''
                || Str::startsWith($normalized, ['http://', 'https://'])
                || str_contains($normalized, '..')
            ) {
                continue;
            }

            if ($storage->exists($normalized)) {
                $deletable[] = $normalized;
            }
        }

        $deletable = array_values(array_unique($deletable));

        if ($deletable !== []) {
            $storage->delete($deletable);
        }
    }

    /**
     * Hapus direktori media bila sudah kosong untuk menjaga kebersihan storage.
     */
    public function deleteDirectoryIfEmpty(string $directory): void
    {
        $normalized = trim(ltrim($directory, '/'), '/');
        if ($normalized === '' || str_contains($normalized, '..')) {
            return;
        }

        $storage = Storage::disk($this->disk);
        if (! $storage->directoryExists($normalized)) {
            return;
        }

        if ($storage->allFiles($normalized) === []) {
            $storage->deleteDirectory($normalized);
        }
    }

    private function resolveWatermarkText(?bool $explicitEnabled, ?string $explicitText): ?string
    {
        $settings = $this->siteSettingService;

        $enabled = $explicitEnabled;
        if ($enabled === null) {
            $rawEnabled = $settings?->get('watermark_enabled', '0') ?? '0';
            $enabled = filter_var($rawEnabled, FILTER_VALIDATE_BOOLEAN);
        }

        if (! $enabled) {
            return null;
        }

        $rawText = $explicitText ?? (string) ($settings?->get('watermark_text', '') ?? '');
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $rawText) ?? '';
        $cleaned = trim((string) (preg_replace('/\s+/u', ' ', $cleaned) ?? ''));

        if ($cleaned === '') {
            return null;
        }

        return Str::substr($cleaned, 0, self::MAX_WATERMARK_TEXT_LENGTH);
    }

    /**
     * Gambar watermark teks tipis semi-transparan di sudut kanan bawah foto lightbox.
     */
    private function applySubtleTextWatermark(ImageInterface $image, string $text): void
    {
        $width = $image->width();
        $height = $image->height();
        $minWidth = max(120, (int) config('media.watermark.min_width', 240));

        if ($width < $minWidth || $height < 120) {
            return;
        }

        $fontPath = $this->resolveWatermarkFontPath();
        $fontSize = max(13, min(26, (int) round($width * 0.018)));
        $padding = max(16, (int) round($width * 0.025));

        $x = max($padding, $width - $padding);
        $y = max($padding, $height - $padding);

        $shadowColor = (string) config('media.watermark.shadow_color', 'rgba(10, 25, 43, 0.35)');
        $textColor = (string) config('media.watermark.text_color', 'rgba(255, 255, 255, 0.50)');

        // Jika FreeType/TTF tidak tersedia dan jatuh ke font internal GD, ubah karakter non-ASCII sederhana.
        $renderText = $fontPath !== null
            ? $text
            : str_replace(['©', '—', '–'], ['(c)', '-', '-'], $text);

        // Pass 1: bayangan halus (+1px, +1px) agar terbaca di atas area foto terang maupun gelap.
        $image->text($renderText, $x + 1, $y + 1, static function (FontFactory $font) use ($fontPath, $fontSize, $shadowColor): void {
            if ($fontPath !== null) {
                $font->filename($fontPath);
                $font->size($fontSize);
            } else {
                $font->filename('5');
            }
            $font->color($shadowColor);
            $font->align('right');
            $font->valign('bottom');
        });

        // Pass 2: teks utama semi-transparan di sudut kanan bawah.
        $image->text($renderText, $x, $y, static function (FontFactory $font) use ($fontPath, $fontSize, $textColor): void {
            if ($fontPath !== null) {
                $font->filename($fontPath);
                $font->size($fontSize);
            } else {
                $font->filename('5');
            }
            $font->color($textColor);
            $font->align('right');
            $font->valign('bottom');
        });
    }

    /**
     * Resolusi 3-tier path font TTF: bundled resources/fonts -> font sistem OS -> fallback GD internal.
     */
    private function resolveWatermarkFontPath(): ?string
    {
        if ($this->driverName === 'gd') {
            $gdInfo = function_exists('gd_info') ? gd_info() : [];
            if (empty($gdInfo['FreeType Support'])) {
                return null;
            }
        }

        $candidates = array_filter([
            config('media.watermark.font_path'),
            resource_path('fonts/watermark-sans.ttf'),
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
            'C:\\Windows\\Fonts\\segoeui.ttf',
            'C:\\Windows\\Fonts\\arial.ttf',
        ], static fn (mixed $path): bool => is_string($path) && trim($path) !== '');

        foreach ($candidates as $candidate) {
            $real = realpath($candidate);
            if ($real !== false && is_file($real) && is_readable($real)) {
                return $real;
            }
        }

        return null;
    }

    private function detectBinaryMimeType(string $sourcePath, UploadedFile $file): string
    {
        $detected = '';

        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $sniffed = $finfo->file($sourcePath);
            if (is_string($sniffed) && trim($sniffed) !== '') {
                $detected = strtolower(trim($sniffed));
            }
        }

        if ($detected === '' || $detected === 'application/octet-stream') {
            if ($this->isHeicBinary($sourcePath)) {
                return 'image/heic';
            }
        }

        if ($detected !== '') {
            return $detected;
        }

        return strtolower((string) ($file->getMimeType() ?? ''));
    }

    /**
     * Validasi berkas HEIC/HEIF di sisi server (header ISOBMFF ftyp, ketersediaan Imagick+libheif,
     * serta batas dimensi aman anti-decompression bomb).
     */
    private function validateHeicImage(string $sourcePath): void
    {
        if (! $this->isHeicBinary($sourcePath)) {
            throw new InvalidArgumentException('File HEIC rusak atau bukan berkas gambar HEIC/HEIF yang valid.');
        }

        if (! $this->supportsHeic()) {
            throw new InvalidArgumentException('Server saat ini menggunakan driver GD yang belum mendukung decode HEIC langsung. Pastikan JavaScript aktif pada browser agar foto HEIC otomatis dikonversi sebelum diunggah, atau aktifkan ekstensi Imagick dengan dukungan libheif.');
        }

        $imagick = null;
        try {
            $imagick = new \Imagick;
            $imagick->pingImage($sourcePath);
            $width = $imagick->getImageWidth();
            $height = $imagick->getImageHeight();
        } catch (Throwable) {
            throw new InvalidArgumentException('File HEIC rusak atau tidak dapat dibaca oleh server.');
        } finally {
            if ($imagick instanceof \Imagick) {
                $imagick->clear();
                $imagick->destroy();
            }
        }

        $this->assertSafeDimensions($width, $height);
    }

    private function assertSafeDimensions(int $width, int $height): void
    {
        if (
            $width <= 0
            || $height <= 0
            || $width > self::MAX_IMAGE_DIMENSION
            || $height > self::MAX_IMAGE_DIMENSION
            || ($width * $height) > self::MAX_IMAGE_PIXELS
        ) {
            throw new InvalidArgumentException('Dimensi gambar terlalu besar untuk diproses secara aman.');
        }
    }

    /**
     * Periksa header biner ISOBMFF `ftyp` untuk memastikan file benar-benar HEIC/HEIF (bukan MP4/AVIF/teks).
     */
    private function isHeicBinary(string $sourcePath): bool
    {
        $handle = @fopen($sourcePath, 'rb');
        if ($handle === false) {
            return false;
        }

        $header = @fread($handle, 64);
        @fclose($handle);

        if (! is_string($header) || strlen($header) < 12) {
            return false;
        }

        if (substr($header, 4, 4) !== 'ftyp') {
            return false;
        }

        $majorBrand = strtolower(substr($header, 8, 4));
        if (in_array($majorBrand, self::HEIC_MAJOR_BRANDS, true)) {
            return true;
        }

        if (! in_array($majorBrand, self::HEIF_CONTAINER_BRANDS, true)) {
            return false;
        }

        // Untuk kontainer mif1/msf1, pastikan bukan berkas AVIF dan memiliki brand kompatibel HEIC/HEIF.
        $boxSizeData = unpack('Nsize', substr($header, 0, 4));
        $boxSize = min(strlen($header), max(16, (int) ($boxSizeData['size'] ?? 0)));
        $compatibleBrands = [];
        for ($offset = 16; $offset + 4 <= $boxSize; $offset += 4) {
            $compatibleBrands[] = strtolower(substr($header, $offset, 4));
        }

        if (in_array('avif', $compatibleBrands, true) || in_array('avis', $compatibleBrands, true)) {
            return false;
        }

        return $compatibleBrands === []
            || array_intersect($compatibleBrands, array_merge(self::HEIC_MAJOR_BRANDS, self::HEIF_CONTAINER_BRANDS)) !== [];
    }

    private function readImageForProcessing(string $sourcePath, UploadedFile $file): ImageInterface
    {
        $detectedMime = $this->detectBinaryMimeType($sourcePath, $file);
        if (
            in_array($detectedMime, self::HEIC_MIME_TYPES, true)
            && $this->driverName !== 'imagick'
            && $this->supportsHeic()
        ) {
            return $this->createImagickManager()->read($sourcePath)->orient();
        }

        return $this->manager->read($sourcePath)->orient();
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
