<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BulkDeletePhotosRequest extends FormRequest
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
            'photo_ids.required' => 'Pilih minimal satu foto untuk dihapus.',
            'photo_ids.array' => 'Format daftar foto yang dipilih tidak valid.',
            'photo_ids.min' => 'Pilih minimal satu foto untuk dihapus.',
            'photo_ids.*.integer' => 'ID foto yang dipilih tidak valid.',
            'photo_ids.*.distinct' => 'Terdapat duplikasi ID foto pada pilihan hapus massal.',
        ];
    }
}
