<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\VideoEmbedService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class WhitelistedVideoUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || app(VideoEmbedService::class)->normalize($value) === null) {
            $fail('URL video tidak valid atau berasal dari domain di luar whitelist. Gunakan tautan resmi YouTube (youtube.com / youtu.be / youtube-nocookie.com), Vimeo (vimeo.com / player.vimeo.com), atau Instagram (instagram.com/reel/... / /p/... / /tv/...).');
        }
    }
}
