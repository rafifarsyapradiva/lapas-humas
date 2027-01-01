<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait SortsByDateColumn
{
    /**
     * Order records by a primary date column with NULL values always placed last
     * and deterministic tie-breakers (created_at, id).
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected function applyDateSort(Builder $query, string $dateColumn, string $direction = 'desc'): Builder
    {
        $qualifiedDate = $query->qualifyColumn($dateColumn);
        $qualifiedCreatedAt = $query->qualifyColumn('created_at');
        $qualifiedId = $query->qualifyColumn('id');
        $dir = strtolower($direction) === 'asc' ? 'asc' : 'desc';

        $query->orderByRaw("CASE WHEN {$qualifiedDate} IS NULL THEN 1 ELSE 0 END ASC");

        if ($dir === 'asc') {
            return $query
                ->orderBy($qualifiedDate)
                ->orderBy($qualifiedCreatedAt)
                ->orderBy($qualifiedId);
        }

        return $query
            ->orderByDesc($qualifiedDate)
            ->orderByDesc($qualifiedCreatedAt)
            ->orderByDesc($qualifiedId);
    }
}
