<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Concerns;

use App\Models\SocialLink;
use Closure;
use Illuminate\Validation\Rule;

trait ValidatesSocialLink
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $platform = is_string($this->input('platform'))
            ? strtolower(trim($this->input('platform')))
            : '';

        $label = is_string($this->input('label')) ? trim($this->input('label')) : '';
        $handle = is_string($this->input('handle')) ? trim($this->input('handle')) : null;
        $url = is_string($this->input('url')) ? trim($this->input('url')) : null;
        $rawSortOrder = $this->input('sort_order');

        $this->merge([
            'platform' => $platform,
            'label' => $label,
            'handle' => $handle === '' ? null : $handle,
            'url' => $url === '' ? null : $url,
            'is_active' => $this->boolean('is_active'),
            'sort_order' => ($rawSortOrder === null || $rawSortOrder === '') ? 0 : $rawSortOrder,
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $isActive = $this->boolean('is_active');

        return [
            'platform' => ['required', 'string', 'max:40', Rule::in(SocialLink::platformKeys())],
            'label' => ['required', 'string', 'max:80'],
            'handle' => ['nullable', 'string', 'max:100'],
            'url' => [
                Rule::requiredIf($isActive),
                'nullable',
                'string',
                'max:500',
                'url:http,https',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }

                    $parsed = parse_url($value);
                    $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
                    $host = trim((string) ($parsed['host'] ?? ''));

                    if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
                        $fail('URL media sosial harus diawali http:// atau https:// dan memiliki domain yang valid.');
                    }
                },
            ],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'platform.required' => 'Platform media sosial wajib dipilih.',
            'platform.in' => 'Platform media sosial yang dipilih tidak valid.',
            'label.required' => 'Label tampilan wajib diisi.',
            'label.max' => 'Label maksimal 80 karakter.',
            'handle.max' => 'Nama akun/handle maksimal 100 karakter.',
            'url.required' => 'URL tautan wajib diisi jika status media sosial diaktifkan.',
            'url.url' => 'URL harus menggunakan format valid yang diawali http:// atau https://.',
            'url.max' => 'URL maksimal 500 karakter.',
            'sort_order.required' => 'Urutan tampil wajib diisi.',
            'sort_order.integer' => 'Urutan tampil harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tampil minimal 0.',
            'sort_order.max' => 'Urutan tampil maksimal 9999.',
        ];
    }
}
