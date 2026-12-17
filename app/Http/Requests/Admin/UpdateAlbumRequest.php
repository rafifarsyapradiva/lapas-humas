<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\PublishStatus;
use App\Http\Requests\Admin\Concerns\NormalizesSlug;
use App\Models\Album;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAlbumRequest extends FormRequest
{
    use NormalizesSlug;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        /** @var Album|null $album */
        $album = $this->route('album');
        $title = is_string($this->input('title')) ? trim($this->input('title')) : '';
        $description = is_string($this->input('description')) ? trim($this->input('description')) : null;
        $photographer = is_string($this->input('photographer')) ? trim($this->input('photographer')) : null;

        $this->merge([
            'title' => $title,
            'slug' => $this->resolveSlugInput('albums', $this->input('slug'), $title, 'album', $album?->id),
            'description' => $description === '' ? null : $description,
            'photographer' => $photographer === '' ? null : $photographer,
            'status' => is_string($this->input('status')) ? strtolower(trim($this->input('status'))) : PublishStatus::Draft->value,
            'is_cleared_for_public' => $this->boolean('is_cleared_for_public'),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Album|null $album */
        $album = $this->route('album');

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'required_with:title',
                'nullable',
                'string',
                'max:191',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('albums', 'slug')->ignore($album?->id),
            ],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'event_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'photographer' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'is_cleared_for_public' => ['required', 'boolean'],
        ];
    }

    /**
     * Aturan bisnis wajib FR-13: album tidak dapat disimpan dengan status Publik
     * apabila checklist izin publikasi belum dicentang.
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
                        'Album tidak dapat disimpan dengan status Publik sebelum checklist izin publikasi dicentang.'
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
        return [
            'title.required' => 'Judul album dokumentasi wajib diisi.',
            'title.max' => 'Judul album maksimal 200 karakter.',
            'slug.regex' => 'Slug album hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.max' => 'Slug album maksimal 191 karakter.',
            'slug.unique' => 'Slug album ini sudah digunakan oleh album lain.',
            'category_id.required' => 'Pilih kategori kegiatan untuk album ini.',
            'category_id.exists' => 'Kategori kegiatan yang dipilih tidak ditemukan.',
            'event_date.required' => 'Tanggal pelaksanaan kegiatan wajib diisi.',
            'event_date.date' => 'Masukkan format tanggal pelaksanaan yang valid.',
            'description.max' => 'Deskripsi acara maksimal 5000 karakter.',
            'photographer.max' => 'Kredit fotografer maksimal 150 karakter.',
            'status.required' => 'Status publikasi album wajib dipilih.',
            'status.Illuminate\Validation\Rules\Enum' => 'Status publikasi harus berupa Draft atau Publik.',
        ];
    }
}
