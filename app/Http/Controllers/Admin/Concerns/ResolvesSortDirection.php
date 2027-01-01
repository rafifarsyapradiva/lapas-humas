<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;

trait ResolvesSortDirection
{
    /**
     * Resolve and strictly whitelist the date sort direction ('desc' or 'asc').
     */
    protected function resolveSortDirection(Request $request, string $default = 'desc'): string
    {
        $fallback = $default === 'asc' ? 'asc' : 'desc';
        $raw = $request->query('sort');

        if (! is_string($raw)) {
            return $fallback;
        }

        return match (strtolower(trim($raw))) {
            'asc' => 'asc',
            'desc' => 'desc',
            default => $fallback,
        };
    }
}
