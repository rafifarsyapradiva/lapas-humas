<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\ImageService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class ValidRasterImage implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        try {
            app(ImageService::class)->validateUploadedImage($value);
        } catch (InvalidArgumentException $e) {
            $fail($e->getMessage());
        }
    }
}
