<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SiteSettingService
{
    public const CACHE_KEY = 'lapas_humas.site_settings.all';

    private const CACHE_TTL_SECONDS = 3600;

    /**
     * Per-request memoized rows: [key => ['value' => ?string, 'group' => string]].
     *
     * @var array<string, array{value: ?string, group: string}>|null
     */
    private ?array $resolvedRows = null;

    /**
     * Ambil satu nilai pengaturan situs berdasarkan key dengan fallback default.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $rows = $this->loadRows();

        if (! array_key_exists($key, $rows)) {
            return $default;
        }

        return $rows[$key]['value'] ?? $default;
    }

    /**
     * Ambil seluruh pasangan key => value yang berada dalam grup tertentu.
     *
     * @return array<string, ?string>
     */
    public function getGroup(string $group): array
    {
        $result = [];

        foreach ($this->loadRows() as $key => $row) {
            if ($row['group'] === $group) {
                $result[$key] = $row['value'];
            }
        }

        return $result;
    }

    /**
     * Ambil seluruh pengaturan situs sebagai array datar [key => value] dari cache.
     *
     * @return array<string, ?string>
     */
    public function allCached(): array
    {
        $result = [];

        foreach ($this->loadRows() as $key => $row) {
            $result[$key] = $row['value'];
        }

        return $result;
    }

    /**
     * Simpan banyak pengaturan sekaligus secara atomik lalu bersihkan cache.
     *
     * Mendukung format:
     * - ['site_name' => 'Portal Dokumentasi'] (dengan parameter $defaultGroup)
     * - ['site_name' => ['value' => 'Portal Dokumentasi', 'group' => 'hero']]
     *
     * @param  array<string, mixed>  $data
     */
    public function setMany(array $data, string $defaultGroup = 'general'): void
    {
        if ($data === []) {
            return;
        }

        $now = now();

        DB::transaction(function () use ($data, $defaultGroup, $now): void {
            foreach ($data as $key => $entry) {
                if (is_array($entry) && array_key_exists('value', $entry)) {
                    $value = $entry['value'];
                    $group = is_string($entry['group'] ?? null) ? $entry['group'] : $defaultGroup;
                } else {
                    $value = $entry;
                    $group = $defaultGroup;
                }

                $stringValue = $value === null ? null : (string) $value;

                $exists = DB::table('site_settings')->where('key', $key)->exists();

                if ($exists) {
                    DB::table('site_settings')
                        ->where('key', $key)
                        ->update([
                            'value' => $stringValue,
                            'group' => $group,
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::table('site_settings')->insert([
                        'key' => $key,
                        'value' => $stringValue,
                        'group' => $group,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });

        $this->clearCache();
    }

    /**
     * Hapus cache aplikasi dan memoization per-request.
     */
    public function clearCache(): void
    {
        $this->resolvedRows = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Muat seluruh baris site_settings dari cache atau database secara aman.
     *
     * @return array<string, array{value: ?string, group: string}>
     */
    private function loadRows(): array
    {
        if ($this->resolvedRows !== null) {
            return $this->resolvedRows;
        }

        try {
            // Aman ketika aplikasi dijalankan sebelum tabel site_settings dimigrasi (Task 01 / CLI boot).
            if (! Schema::hasTable('site_settings')) {
                return $this->resolvedRows = [];
            }

            /** @var array<string, array{value: ?string, group: string}> $rows */
            $rows = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, static function (): array {
                $records = DB::table('site_settings')
                    ->select(['key', 'value', 'group'])
                    ->get();

                $mapped = [];

                foreach ($records as $record) {
                    $mapped[(string) $record->key] = [
                        'value' => $record->value !== null ? (string) $record->value : null,
                        'group' => (string) ($record->group ?? 'general'),
                    ];
                }

                return $mapped;
            });

            return $this->resolvedRows = $rows;
        } catch (Throwable $e) {
            Log::warning('SiteSettingService gagal memuat pengaturan situs; fallback ke default.', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return [];
        }
    }
}
