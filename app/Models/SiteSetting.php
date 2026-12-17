<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\SiteSettingService;
use Database\Factories\SiteSettingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    /** @use HasFactory<SiteSettingFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    protected static function booted(): void
    {
        // Otomatis bersihkan cache setiap mutasi langsung via Eloquent agar data tidak pernah stale.
        $invalidate = static function (): void {
            app(SiteSettingService::class)->clearCache();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    /**
     * @param  Builder<SiteSetting>  $query
     * @return Builder<SiteSetting>
     */
    public function scopeGroup(Builder $query, string $group): Builder
    {
        return $query->where($query->qualifyColumn('group'), $group);
    }
}
