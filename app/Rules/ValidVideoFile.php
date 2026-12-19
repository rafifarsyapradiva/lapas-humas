<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class ValidVideoFile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        if (! $value->isValid()) {
            $fail('File video tidak valid atau gagal diunggah ke server.');

            return;
        }

        $sourcePath = $value->getRealPath();
        if ($sourcePath === false || ! is_file($sourcePath)) {
            $fail('File video unggahan tidak dapat dibaca oleh server.');

            return;
        }

        $maxKb = max(1, (int) config('media.video.max_upload_kb', 30720));
        $maxBytes = $maxKb * 1024;
        $fileSize = $value->getSize();
        if (! is_int($fileSize) || $fileSize <= 0) {
            $fallbackSize = @filesize($sourcePath);
            $fileSize = is_int($fallbackSize) ? $fallbackSize : 0;
        }

        if ($fileSize <= 0) {
            $fail('File video kosong atau rusak.');

            return;
        }

        if ($fileSize > $maxBytes) {
            $maxMb = (int) round($maxKb / 1024);
            $fail("Ukuran file video melebihi batas maksimal {$maxMb} MB.");

            return;
        }

        $detectedMime = $this->detectBinaryMimeType($sourcePath, $value);
        $allowedMimeTypes = array_map(
            static fn (mixed $mime): string => strtolower((string) $mime),
            (array) config('media.video.allowed_mime_types', ['video/mp4', 'video/webm'])
        );

        if ($detectedMime === '' || ! in_array($detectedMime, $allowedMimeTypes, true)) {
            $fail('Format file video tidak valid. Unggah berkas MP4 atau WebM yang asli dan bebas korup.');
        }
    }

    private function detectBinaryMimeType(string $sourcePath, UploadedFile $file): string
    {
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $sniffed = $finfo->file($sourcePath);
            if (is_string($sniffed) && trim($sniffed) !== '') {
                return strtolower(trim($sniffed));
            }
        }

        return strtolower((string) ($file->getMimeType() ?? ''));
    }
}
