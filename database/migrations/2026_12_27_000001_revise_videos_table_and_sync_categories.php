<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table): void {
            if (! Schema::hasColumn('videos', 'category_id')) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('slug')
                    ->constrained('categories')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('videos', 'video_date')) {
                $table->date('video_date')
                    ->nullable()
                    ->after('thumbnail_path');
            }
        });

        // Isi video_date untuk data eksisting dari tanggal unggah created_at.
        DB::table('videos')
            ->whereNull('video_date')
            ->select(['id', 'created_at'])
            ->orderBy('id')
            ->chunkById(200, static function ($rows): void {
                foreach ($rows as $row) {
                    $date = is_string($row->created_at) && strlen($row->created_at) >= 10
                        ? substr($row->created_at, 0, 10)
                        : now()->format('Y-m-d');

                    DB::table('videos')
                        ->where('id', $row->id)
                        ->update(['video_date' => $date]);
                }
            });

        // Tautkan video eksisting ke master kategori bila namanya cocok (case-insensitive).
        $categories = DB::table('categories')->select(['id', 'name'])->get();
        $categoryMap = [];

        foreach ($categories as $category) {
            $lower = mb_strtolower(trim((string) $category->name));
            if ($lower !== '') {
                $categoryMap[$lower] = [
                    'id' => (int) $category->id,
                    'name' => (string) $category->name,
                ];
            }
        }

        if ($categoryMap !== []) {
            DB::table('videos')
                ->whereNull('category_id')
                ->whereNotNull('category_label')
                ->select(['id', 'category_label'])
                ->orderBy('id')
                ->chunkById(200, static function ($rows) use ($categoryMap): void {
                    foreach ($rows as $row) {
                        $lower = mb_strtolower(trim((string) $row->category_label));
                        if ($lower !== '' && isset($categoryMap[$lower])) {
                            DB::table('videos')
                                ->where('id', $row->id)
                                ->update([
                                    'category_id' => $categoryMap[$lower]['id'],
                                    'category_label' => $categoryMap[$lower]['name'],
                                ]);
                        }
                    }
                });
        }

        Schema::table('videos', function (Blueprint $table): void {
            $columnsToDrop = [];
            if (Schema::hasColumn('videos', 'duration')) {
                $columnsToDrop[] = 'duration';
            }
            if (Schema::hasColumn('videos', 'creator_role')) {
                $columnsToDrop[] = 'creator_role';
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });

        if (! Schema::hasIndex('videos', 'videos_public_video_date_idx')) {
            Schema::table('videos', function (Blueprint $table): void {
                $table->index(['status', 'is_cleared_for_public', 'video_date'], 'videos_public_video_date_idx');
            });
        }

        if (! Schema::hasIndex('videos', 'videos_video_date_id_idx')) {
            Schema::table('videos', function (Blueprint $table): void {
                $table->index(['video_date', 'id'], 'videos_video_date_id_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('videos', 'videos_public_video_date_idx')) {
            Schema::table('videos', function (Blueprint $table): void {
                $table->dropIndex('videos_public_video_date_idx');
            });
        }

        if (Schema::hasIndex('videos', 'videos_video_date_id_idx')) {
            Schema::table('videos', function (Blueprint $table): void {
                $table->dropIndex('videos_video_date_id_idx');
            });
        }

        Schema::table('videos', function (Blueprint $table): void {
            if (! Schema::hasColumn('videos', 'duration')) {
                $table->string('duration', 20)->nullable()->after('thumbnail_path');
            }

            if (! Schema::hasColumn('videos', 'creator_role')) {
                $table->string('creator_role', 150)->nullable()->after('duration');
            }

            if (Schema::hasColumn('videos', 'category_id')) {
                $table->dropConstrainedForeignId('category_id');
            }

            if (Schema::hasColumn('videos', 'video_date')) {
                $table->dropColumn('video_date');
            }
        });
    }
};
