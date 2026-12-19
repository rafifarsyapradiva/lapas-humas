<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Rules\InstagramUrl;
use App\Rules\ValidRasterImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreInstagramHighlightRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $caption = is_string($this->input('caption')) ? trim($this->input('caption')) : null;
        $postedAt = is_string($this->input('posted_at')) ? trim($this->input('posted_at')) : null;
        $rawSortOrder = $this->input('sort_order');

        $this->merge([
            'post_url' => is_string($this->input('post_url')) ? trim($this->input('post_url')) : '',
            'post_type' => is_string($this->input('post_type'))
                ? strtolower(trim($this->input('post_type')))
                : InstagramPostType::Post->value,
            'caption' => $caption === '' ? null : $caption,
            'posted_at' => $postedAt === '' ? null : $postedAt,
            'sort_order' => ($rawSortOrder === null || $rawSortOrder === '') ? 0 : $rawSortOrder,
            'status' => is_string($this->input('status'))
                ? strtolower(trim($this->input('status')))
                : PublishStatus::Draft->value,
            'is_cleared_for_public' => $this->boolean('is_cleared_for_public'),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $allowedMimes = implode(',', (array) config('media.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif']));
        $maxUploadKb = max(1, (int) config('media.max_upload_kb', 10240));

        return [
            'post_url' => ['required', 'string', 'max:500', new InstagramUrl(requirePostPath: true)],
            'post_type' => ['required', Rule::enum(InstagramPostType::class)],
            'caption' => ['nullable', 'string', 'max:2200'],
            'posted_at' => ['nullable', 'date'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:99999'],
            'thumbnail' => ['required', 'file', "mimes:{$allowedMimes}", "max:{$maxUploadKb}", new ValidRasterImage],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'is_cleared_for_public' => ['required', 'boolean'],
        ];
    }

    /**
     * Aturan bisnis wajib FR-13: highlight Instagram tidak dapat disimpan dengan status Publik
     * sebelum checklist izin publikasi dicentang.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (
                    $this->input('status') === PublishStatus::Published->value
                    && ! $this->boolean('is_cleared_for_public')
                ) {
                    $validator->errors()->add(
                        'is_cleared_for_public',
                        'Highlight Instagram tidak dapat disimpan dengan status Publik sebelum checklist izin publikasi dicentang.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = (int) round(((int) config('media.max_upload_kb', 10240)) / 1024);

        return [
            'post_url.required' => 'URL postingan Instagram wajib diisi.',
            'post_url.max' => 'URL postingan Instagram maksimal 500 karakter.',
            'post_type.required' => 'Tipe postingan Instagram wajib dipilih.',
            'post_type.Illuminate\Validation\Rules\Enum' => 'Tipe postingan harus berupa Post, Carousel, atau Reels.',
            'caption.max' => 'Caption ringkas maksimal 2200 karakter.',
            'posted_at.date' => 'Masukkan format tanggal posting yang valid.',
            'sort_order.required' => 'Urutan tampil wajib diisi.',
            'sort_order.integer' => 'Urutan tampil harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tampil minimal bernilai 0.',
            'sort_order.max' => 'Urutan tampil maksimal 99999.',
            'thumbnail.required' => 'Thumbnail lokal wajib diunggah agar grid Instagram tidak pernah rusak.',
            'thumbnail.image' => 'Berkas thumbnail harus berupa gambar yang valid.',
            'thumbnail.mimes' => 'Format thumbnail hanya mendukung JPG, JPEG, PNG, WebP, atau HEIC.',
            'thumbnail.max' => "Ukuran file thumbnail maksimal {$maxMb} MB.",
            'status.required' => 'Status publikasi wajib dipilih.',
            'status.Illuminate\Validation\Rules\Enum' => 'Status publikasi harus berupa Draft atau Publik.',
        ];
    }
}
