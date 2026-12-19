<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;

trait ResolvesPerPage
{
    /**
     * Resolve and sanitize the requested page size against an explicit allow-list.
     *
     * @param  list<int>  $allowed
     */
    protected function resolvePerPage(Request $request, array $allowed, int $default): int
    {
        $raw = $request->query('per_page');
        if (! is_numeric($raw)) {
            return $default;
        }

        $value = (int) $raw;

        return in_array($value, $allowed, true) ? $value : $default;
    }
}
