<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SiteSetting;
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
     * - ['site_name' => 'Portal Dokumentasi'] (mempertahankan group eksisting jika sudah ada)
     * - ['site_name' => ['value' => 'Portal Dokumentasi', 'group' => 'hero']]
     *
     * @param  array<string, mixed>  $data
     */
    public function setMany(array $data, ?string $defaultGroup = null): void
    {
        if ($data === []) {
            return;
        }

        $now = now();

        DB::transaction(function () use ($data, $defaultGroup, $now): void {
            $keys = array_map(static fn (int|string $k): string => (string) $k, array_keys($data));
            $existingIdsByKey = DB::table('site_settings')
                ->whereIn('key', $keys)
                ->pluck('id', 'key')
                ->all();

            $rowsToInsert = [];

            foreach ($data as $key => $entry) {
                $stringKey = (string) $key;
                $explicitGroup = null;

                if (is_array($entry) && array_key_exists('value', $entry)) {
                    $value = $entry['value'];
                    $explicitGroup = is_string($entry['group'] ?? null) && trim($entry['group']) !== ''
                        ? trim($entry['group'])
                        : null;
                } else {
                    $value = $entry;
                }

                $stringValue = $value === null ? null : (string) $value;
                $targetGroup = $explicitGroup ?? $defaultGroup;

                if (isset($existingIdsByKey[$stringKey])) {
                    $payload = [
                        'value' => $stringValue,
                        'updated_at' => $now,
                    ];

                    // Hanya ubah group apabila dipasok eksplisit agar pembaruan parsial tidak merusak grup asal.
                    if ($targetGroup !== null) {
                        $payload['group'] = $targetGroup;
                    }

                    DB::table('site_settings')
                        ->where('id', $existingIdsByKey[$stringKey])
                        ->update($payload);
                } else {
                    $rowsToInsert[] = [
                        'key' => $stringKey,
                        'value' => $stringValue,
                        'group' => $targetGroup ?? 'general',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($rowsToInsert !== []) {
                DB::table('site_settings')->insert($rowsToInsert);
            }
        });

        $this->clearCache();
    }

    /**
     * Tambah nilai metrik numerik secara atomik (misal klik profil Instagram pada Fase 2).
     */
    public function increment(string $key, int $amount = 1, string $defaultGroup = 'social'): int
    {
        $now = now();

        $updated = DB::transaction(function () use ($key, $amount, $defaultGroup, $now): int {
            $existing = DB::table('site_settings')
                ->where('key', $key)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                $nextValue = max(0, $amount);
                DB::table('site_settings')->insert([
                    'key' => $key,
                    'value' => (string) $nextValue,
                    'group' => $defaultGroup,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                return $nextValue;
            }

            $currentValue = is_numeric($existing->value) ? (int) $existing->value : 0;
            $nextValue = max(0, $currentValue + $amount);

            DB::table('site_settings')
                ->where('id', $existing->id)
                ->update([
                    'value' => (string) $nextValue,
                    'updated_at' => $now,
                ]);

            return $nextValue;
        });

        $this->clearCache();

        return $updated;
    }

    /**
     * Hapus cache aplikasi dan memoization per-request.
     */
    public function clearCache(): void
    {
        $this->resolvedRows = null;
        Cache::forget(self::CACHE_KEY);
        PublicCacheService::bumpAll();
        AdminDashboardService::clearCache();
    }

    /**
     * Muat seluruh baris site_settings dari cache (0 SQL query saat cache hangat) atau database.
     *
     * @return array<string, array{value: ?string, group: string}>
     */
    private function loadRows(): array
    {
        if ($this->resolvedRows !== null) {
            return $this->resolvedRows;
        }

        try {
            // Cek cache lebih dulu agar warm request mengeksekusi 0 query SQL (termasuk tanpa Schema::hasTable).
            $cached = Cache::get(self::CACHE_KEY);
            if (is_array($cached)) {
                /** @var array<string, array{value: ?string, group: string}> $cached */
                return $this->resolvedRows = $cached;
            }

            // Aman ketika aplikasi dijalankan sebelum tabel site_settings dimigrasi.
            if (! Schema::hasTable('site_settings')) {
                return [];
            }

            $records = SiteSetting::query()
                ->select(['key', 'value', 'group'])
                ->get();

            $rows = [];
            foreach ($records as $record) {
                $rows[(string) $record->key] = [
                    'value' => $record->value !== null ? (string) $record->value : null,
                    'group' => (string) ($record->group ?: 'general'),
                ];
            }

            Cache::put(self::CACHE_KEY, $rows, self::CACHE_TTL_SECONDS);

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
