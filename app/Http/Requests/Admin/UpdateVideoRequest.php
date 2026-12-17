<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\PublishStatus;
use App\Http\Requests\Admin\Concerns\NormalizesSlug;
use App\Models\Video;
use App\Rules\ValidRasterImage;
use App\Rules\WhitelistedVideoUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateVideoRequest extends FormRequest
{
    use NormalizesSlug;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        /** @var Video|null $video */
        $video = $this->route('video');
        $title = is_string($this->input('title')) ? trim($this->input('title')) : '';
        $categoryLabel = is_string($this->input('category_label')) ? trim($this->input('category_label')) : null;
        $duration = is_string($this->input('duration')) ? trim($this->input('duration')) : null;
        $creatorRole = is_string($this->input('creator_role')) ? trim($this->input('creator_role')) : null;
        $synopsis = is_string($this->input('synopsis')) ? trim($this->input('synopsis')) : null;
        $rawSortOrder = $this->input('sort_order');

        $this->merge([
            'title' => $title,
            'slug' => $this->resolveSlugInput('videos', $this->input('slug'), $title, 'video', $video?->id),
            'category_label' => $categoryLabel === '' ? null : $categoryLabel,
            'embed_url' => is_string($this->input('embed_url')) ? trim($this->input('embed_url')) : '',
            'duration' => $duration === '' ? null : $duration,
            'creator_role' => $creatorRole === '' ? null : $creatorRole,
            'synopsis' => $synopsis === '' ? null : $synopsis,
            'sort_order' => ($rawSortOrder === null || $rawSortOrder === '') ? 0 : $rawSortOrder,
            'remove_thumbnail' => $this->boolean('remove_thumbnail'),
            'is_featured' => $this->boolean('is_featured'),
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
        /** @var Video|null $video */
        $video = $this->route('video');
        $allowedMimes = implode(',', (array) config('media.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp']));
        $maxUploadKb = max(1, (int) config('media.max_upload_kb', 10240));

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'required_with:title',
                'nullable',
                'string',
                'max:191',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('videos', 'slug')->ignore($video?->id),
            ],
            'category_label' => ['nullable', 'string', 'max:80'],
            'embed_url' => ['required', 'string', 'max:500', new WhitelistedVideoUrl],
            'duration' => ['nullable', 'string', 'max:20'],
            'creator_role' => ['nullable', 'string', 'max:150'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:99999'],
            'thumbnail' => ['nullable', 'file', 'image', "mimes:{$allowedMimes}", "max:{$maxUploadKb}", new ValidRasterImage],
            'remove_thumbnail' => ['sometimes', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'is_cleared_for_public' => ['required', 'boolean'],
        ];
    }

    /**
     * Aturan bisnis wajib FR-13: video tidak dapat disimpan dengan status Publik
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
                        'Video tidak dapat disimpan dengan status Publik sebelum checklist izin publikasi dicentang.'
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
            'title.required' => 'Judul video wajib diisi.',
            'title.max' => 'Judul video maksimal 200 karakter.',
            'slug.regex' => 'Slug video hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.max' => 'Slug video maksimal 191 karakter.',
            'slug.unique' => 'Slug video ini sudah digunakan oleh video lain.',
            'category_label.max' => 'Kategori video maksimal 80 karakter.',
            'embed_url.required' => 'URL sumber / embed video wajib diisi.',
            'embed_url.max' => 'URL embed video maksimal 500 karakter.',
            'duration.max' => 'Durasi video maksimal 20 karakter.',
            'creator_role.max' => 'Peran kreator maksimal 150 karakter.',
            'synopsis.max' => 'Sinopsis video maksimal 5000 karakter.',
            'sort_order.required' => 'Urutan tampil wajib diisi.',
            'sort_order.integer' => 'Urutan tampil harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tampil minimal bernilai 0.',
            'sort_order.max' => 'Urutan tampil maksimal 99999.',
            'thumbnail.image' => 'Thumbnail kustom harus berupa gambar yang valid.',
            'thumbnail.mimes' => 'Format thumbnail hanya mendukung JPG, JPEG, PNG, atau WebP.',
            'thumbnail.max' => "Ukuran file thumbnail maksimal {$maxMb} MB.",
            'status.required' => 'Status publikasi wajib dipilih.',
            'status.Illuminate\Validation\Rules\Enum' => 'Status publikasi harus berupa Draft atau Publik.',
        ];
    }
}
