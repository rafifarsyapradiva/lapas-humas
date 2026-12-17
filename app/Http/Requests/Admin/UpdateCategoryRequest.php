<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\NormalizesSlug;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    use NormalizesSlug;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        /** @var Category|null $category */
        $category = $this->route('category');
        $name = is_string($this->input('name')) ? trim($this->input('name')) : '';
        $description = is_string($this->input('description')) ? trim($this->input('description')) : null;
        $rawSortOrder = $this->input('sort_order');

        $this->merge([
            'name' => $name,
            'slug' => $this->resolveSlugInput('categories', $this->input('slug'), $name, 'kategori', $category?->id),
            'description' => $description === '' ? null : $description,
            'sort_order' => ($rawSortOrder === null || $rawSortOrder === '') ? 0 : $rawSortOrder,
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required_with:name',
                'nullable',
                'string',
                'max:191',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->ignore($category?->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori kegiatan wajib diisi.',
            'name.max' => 'Nama kategori maksimal 120 karakter.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.max' => 'Slug kategori maksimal 191 karakter.',
            'slug.unique' => 'Slug kategori ini sudah digunakan oleh kategori lain.',
            'description.max' => 'Deskripsi singkat maksimal 500 karakter.',
            'sort_order.integer' => 'Urutan tampil harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tampil tidak boleh bernilai negatif.',
            'sort_order.max' => 'Urutan tampil maksimal 9999.',
        ];
    }
}
