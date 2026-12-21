<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan indeks komposit untuk mempercepat seluruh query halaman publik (idempoten)
     * yang selalu menyaring (status = 'published' AND is_cleared_for_public = 1).
     */
    public function up(): void
    {
        if (! Schema::hasIndex('albums', 'albums_public_ordered_idx')) {
            Schema::table('albums', function (Blueprint $table): void {
                $table->index(['status', 'is_cleared_for_public', 'event_date'], 'albums_public_ordered_idx');
            });
        }

        if (! Schema::hasIndex('albums', 'albums_public_category_idx')) {
            Schema::table('albums', function (Blueprint $table): void {
                $table->index(['category_id', 'status', 'is_cleared_for_public'], 'albums_public_category_idx');
            });
        }

        if (! Schema::hasIndex('instagram_highlights', 'ig_public_ordered_idx')) {
            Schema::table('instagram_highlights', function (Blueprint $table): void {
                $table->index(['status', 'is_cleared_for_public', 'sort_order'], 'ig_public_ordered_idx');
            });
        }

        if (! Schema::hasIndex('videos', 'videos_public_ordered_idx')) {
            Schema::table('videos', function (Blueprint $table): void {
                $table->index(['status', 'is_cleared_for_public', 'is_featured', 'sort_order'], 'videos_public_ordered_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('albums', 'albums_public_ordered_idx')) {
            Schema::table('albums', function (Blueprint $table): void {
                $table->dropIndex('albums_public_ordered_idx');
            });
        }

        if (Schema::hasIndex('albums', 'albums_public_category_idx')) {
            Schema::table('albums', function (Blueprint $table): void {
                $table->dropIndex('albums_public_category_idx');
            });
        }

        if (Schema::hasIndex('instagram_highlights', 'ig_public_ordered_idx')) {
            Schema::table('instagram_highlights', function (Blueprint $table): void {
                $table->dropIndex('ig_public_ordered_idx');
            });
        }

        if (Schema::hasIndex('videos', 'videos_public_ordered_idx')) {
            Schema::table('videos', function (Blueprint $table): void {
                $table->dropIndex('videos_public_ordered_idx');
            });
        }
    }
};
