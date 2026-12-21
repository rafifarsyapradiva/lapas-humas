<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan index komposit khusus query filter, pengurutan, dan analitik panel Admin (idempoten).
     */
    public function up(): void
    {
        if (! Schema::hasIndex('albums', 'albums_event_date_id_index')) {
            Schema::table('albums', function (Blueprint $table): void {
                $table->index(['event_date', 'id'], 'albums_event_date_id_index');
            });
        }

        if (! Schema::hasIndex('albums', 'albums_views_count_index')) {
            Schema::table('albums', function (Blueprint $table): void {
                $table->index('views_count', 'albums_views_count_index');
            });
        }

        if (! Schema::hasIndex('instagram_highlights', 'ig_sort_order_posted_at_index')) {
            Schema::table('instagram_highlights', function (Blueprint $table): void {
                $table->index(['sort_order', 'posted_at'], 'ig_sort_order_posted_at_index');
            });
        }

        if (! Schema::hasIndex('videos', 'videos_category_label_index')) {
            Schema::table('videos', function (Blueprint $table): void {
                $table->index('category_label', 'videos_category_label_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('albums', 'albums_event_date_id_index')) {
            Schema::table('albums', function (Blueprint $table): void {
                $table->dropIndex('albums_event_date_id_index');
            });
        }

        if (Schema::hasIndex('albums', 'albums_views_count_index')) {
            Schema::table('albums', function (Blueprint $table): void {
                $table->dropIndex('albums_views_count_index');
            });
        }

        if (Schema::hasIndex('instagram_highlights', 'ig_sort_order_posted_at_index')) {
            Schema::table('instagram_highlights', function (Blueprint $table): void {
                $table->dropIndex('ig_sort_order_posted_at_index');
            });
        }

        if (Schema::hasIndex('videos', 'videos_category_label_index')) {
            Schema::table('videos', function (Blueprint $table): void {
                $table->dropIndex('videos_category_label_index');
            });
        }
    }
};
