<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait NormalizesSlug
{
    /**
     * Normalkan slug kustom yang diisi admin, atau auto-generate slug unik
     * dari nama/judul apabila kolom slug dikosongkan.
     */
    protected function resolveSlugInput(
        string $table,
        mixed $rawSlug,
        mixed $sourceText,
        string $fallback,
        ?int $ignoreId = null
    ): string {
        $trimmedSlug = is_string($rawSlug) ? trim($rawSlug) : '';
        if ($trimmedSlug !== '') {
            $normalized = Str::slug($trimmedSlug);

            // Jika input hanya simbol yang tidak menghasilkan slug valid, biarkan nilai asli agar gagal pada rule regex.
            return $normalized !== '' ? $normalized : $trimmedSlug;
        }

        $trimmedSource = is_string($sourceText) ? trim($sourceText) : '';
        if ($trimmedSource === '') {
            return '';
        }

        $base = Str::slug($trimmedSource);
        if ($base === '') {
            $base = $fallback;
        }

        $base = rtrim(Str::substr($base, 0, 180), '-');
        if ($base === '') {
            $base = $fallback;
        }

        $candidate = $base;
        $suffix = 2;

        while ($this->slugExists($table, $candidate, $ignoreId)) {
            $candidate = "{$base}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }

    private function slugExists(string $table, string $slug, ?int $ignoreId): bool
    {
        return DB::table($table)
            ->where('slug', $slug)
            ->when($ignoreId !== null, static function ($query) use ($ignoreId): void {
                $query->where('id', '!=', $ignoreId);
            })
            ->exists();
    }
}
