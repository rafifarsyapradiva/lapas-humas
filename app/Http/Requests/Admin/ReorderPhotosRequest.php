<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReorderPhotosRequest extends FormRequest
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
        return [
            'photo_ids' => ['required', 'array', 'min:1'],
            'photo_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo_ids.required' => 'Daftar urutan foto wajib dikirim.',
            'photo_ids.array' => 'Format daftar urutan foto tidak valid.',
            'photo_ids.min' => 'Minimal satu foto diperlukan untuk memperbarui urutan.',
            'photo_ids.*.integer' => 'ID foto tidak valid.',
            'photo_ids.*.distinct' => 'Terdapat duplikasi ID foto pada daftar urutan.',
        ];
    }
}
