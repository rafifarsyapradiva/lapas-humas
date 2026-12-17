<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if ($this->exists('caption')) {
            $caption = is_string($this->input('caption')) ? trim($this->input('caption')) : null;
            $normalized['caption'] = $caption === '' ? null : $caption;
        }

        if ($this->exists('alt_text')) {
            $altText = is_string($this->input('alt_text')) ? trim($this->input('alt_text')) : null;
            $normalized['alt_text'] = $altText === '' ? null : $altText;
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'caption' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0', 'max:99999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'caption.max' => 'Caption foto maksimal 255 karakter.',
            'alt_text.max' => 'Teks alternatif (alt text) maksimal 255 karakter.',
            'sort_order.integer' => 'Urutan foto harus berupa angka bulat.',
            'sort_order.min' => 'Urutan foto tidak boleh bernilai negatif.',
            'sort_order.max' => 'Urutan foto maksimal 99999.',
        ];
    }
}
