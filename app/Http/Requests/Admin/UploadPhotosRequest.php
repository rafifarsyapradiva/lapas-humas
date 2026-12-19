<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Rules\ValidRasterImage;
use Illuminate\Foundation\Http\FormRequest;

class UploadPhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $maxKb = max(1, (int) config('media.max_upload_kb', 10240));
        $allowedMimes = implode(',', (array) config('media.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif']));
        $allowedMimeTypes = implode(',', (array) config('media.allowed_mime_types', [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/heic',
            'image/heif',
            'image/heic-sequence',
            'image/heif-sequence',
        ]));

        return [
            'photos' => ['required', 'array', 'min:1', 'max:30'],
            'photos.*' => [
                'required',
                'file',
                "mimes:{$allowedMimes}",
                "mimetypes:{$allowedMimeTypes}",
                "max:{$maxKb}",
                new ValidRasterImage,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = (int) round(max(1, (int) config('media.max_upload_kb', 10240)) / 1024);

        return [
            'photos.required' => 'Pilih minimal satu file foto untuk diunggah.',
            'photos.array' => 'Format daftar foto tidak valid.',
            'photos.min' => 'Pilih minimal satu file foto untuk diunggah.',
            'photos.max' => 'Maksimal 30 foto dalam satu permintaan unggah.',
            'photos.*.required' => 'Salah satu file foto yang dikirim kosong.',
            'photos.*.file' => 'Berkas yang diunggah tidak valid.',
            'photos.*.image' => 'Setiap berkas yang diunggah harus berupa gambar yang valid.',
            'photos.*.mimes' => 'Format foto tidak didukung. Gunakan JPG, JPEG, PNG, WebP, atau HEIC.',
            'photos.*.mimetypes' => 'Tipe file asli bukan gambar JPG, PNG, WebP, atau HEIC yang valid.',
            'photos.*.max' => "Ukuran setiap foto maksimal {$maxMb} MB.",
        ];
    }
}
