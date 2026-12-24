<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan index komposit tambahan untuk menghilangkan filesort, temporary table,
     * dan full table scan pada query publik maupun analitik admin (idempoten).
     */
    public function up(): void
    {
        if (! Schema::hasIndex('categories', 'categories_sort_order_name_idx')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->index(['sort_order', 'name'], 'categories_sort_order_name_idx');
            });
        }

        if (! Schema::hasIndex('albums', 'albums_public_cat_date_idx')) {
            Schema::table('albums', function (Blueprint $table): void {
                $table->index(
                    ['category_id', 'status', 'is_cleared_for_public', 'event_date'],
                    'albums_public_cat_date_idx'
                );
            });
        }

        if (! Schema::hasIndex('albums', 'albums_public_views_idx')) {
            Schema::table('albums', function (Blueprint $table): void {
                $table->index(
                    ['status', 'is_cleared_for_public', 'views_count', 'event_date'],
                    'albums_public_views_idx'
                );
            });
        }

        if (! Schema::hasIndex('albums', 'albums_updated_at_idx')) {
            Schema::table('albums', function (Blueprint $table): void {
                $table->index('updated_at', 'albums_updated_at_idx');
            });
        }

        if (! Schema::hasIndex('instagram_highlights', 'ig_public_post_type_sort_idx')) {
            Schema::table('instagram_highlights', function (Blueprint $table): void {
                $table->index(
                    ['status', 'is_cleared_for_public', 'post_type', 'sort_order'],
                    'ig_public_post_type_sort_idx'
                );
            });
        }

        if (! Schema::hasIndex('instagram_highlights', 'ig_public_clicks_idx')) {
            Schema::table('instagram_highlights', function (Blueprint $table): void {
                $table->index(
                    ['status', 'is_cleared_for_public', 'clicks_count'],
                    'ig_public_clicks_idx'
                );
            });
        }

        if (! Schema::hasIndex('instagram_highlights', 'ig_updated_at_idx')) {
            Schema::table('instagram_highlights', function (Blueprint $table): void {
                $table->index('updated_at', 'ig_updated_at_idx');
            });
        }

        if (! Schema::hasIndex('videos', 'videos_public_category_idx')) {
            Schema::table('videos', function (Blueprint $table): void {
                $table->index(
                    ['status', 'is_cleared_for_public', 'category_label'],
                    'videos_public_category_idx'
                );
            });
        }

        if (! Schema::hasIndex('videos', 'videos_public_created_idx')) {
            Schema::table('videos', function (Blueprint $table): void {
                $table->index(
                    ['status', 'is_cleared_for_public', 'created_at'],
                    'videos_public_created_idx'
                );
            });
        }

        if (! Schema::hasIndex('videos', 'videos_updated_at_idx')) {
            Schema::table('videos', function (Blueprint $table): void {
                $table->index('updated_at', 'videos_updated_at_idx');
            });
        }

        if (! Schema::hasIndex('site_settings', 'site_settings_group_updated_idx')) {
            Schema::table('site_settings', function (Blueprint $table): void {
                $table->index(['group', 'updated_at'], 'site_settings_group_updated_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $drops = [
            'categories' => ['categories_sort_order_name_idx'],
            'albums' => [
                'albums_public_cat_date_idx',
                'albums_public_views_idx',
                'albums_updated_at_idx',
            ],
            'instagram_highlights' => [
                'ig_public_post_type_sort_idx',
                'ig_public_clicks_idx',
                'ig_updated_at_idx',
            ],
            'videos' => [
                'videos_public_category_idx',
                'videos_public_created_idx',
                'videos_updated_at_idx',
            ],
            'site_settings' => ['site_settings_group_updated_idx'],
        ];

        foreach ($drops as $tableName => $indexNames) {
            foreach ($indexNames as $indexName) {
                if (Schema::hasIndex($tableName, $indexName)) {
                    Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                        $table->dropIndex($indexName);
                    });
                }
            }
        }
    }
};
