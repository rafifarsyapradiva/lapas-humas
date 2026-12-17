<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class InstagramUrl implements ValidationRule
{
    private const ALLOWED_HOSTS = [
        'instagram.com',
        'www.instagram.com',
    ];

    public function __construct(
        private readonly bool $requirePostPath = true
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail($this->errorMessage());

            return;
        }

        $url = trim($value);
        if (
            $url === ''
            || preg_match('/[\x00-\x1F\x7F\s<>"\'`]/', $url) === 1
            || filter_var($url, FILTER_VALIDATE_URL) === false
        ) {
            $fail($this->errorMessage());

            return;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            $fail($this->errorMessage());

            return;
        }

        // Tolak URL dengan kredensial (user:pass@) atau port non-standar untuk memperkecil permukaan serangan.
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            $fail($this->errorMessage());

            return;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        if (! in_array($scheme, ['https', 'http'], true) || ! in_array($host, self::ALLOWED_HOSTS, true)) {
            $fail($this->errorMessage());

            return;
        }

        if ($this->requirePostPath) {
            if (preg_match('#^/(?:[A-Za-z0-9._]+/)?(?:p|reel|reels|tv)/[A-Za-z0-9_-]+/?$#i', $path) !== 1) {
                $fail('URL postingan Instagram harus mengarah langsung ke postingan (/p/...), Reels (/reel/...), atau video (/tv/...) di domain instagram.com.');
            }

            return;
        }

        $trimmedPath = trim($path, '/');
        if ($trimmedPath === '' || preg_match('/^[A-Za-z0-9._]+$/', $trimmedPath) !== 1) {
            $fail('URL profil Instagram harus mengarah ke halaman akun resmi di domain instagram.com (contoh: https://www.instagram.com/lapasperempuansemarang/).');
        }
    }

    private function errorMessage(): string
    {
        return $this->requirePostPath
            ? 'Masukkan URL postingan Instagram yang valid dari domain instagram.com atau www.instagram.com.'
            : 'Masukkan URL profil Instagram yang valid dari domain instagram.com atau www.instagram.com.';
    }
}
