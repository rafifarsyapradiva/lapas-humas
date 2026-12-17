<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug', 191)->unique();
            $table->string('category_label', 80)->nullable();
            $table->string('embed_url', 500);
            $table->string('thumbnail_path')->nullable();
            $table->string('duration', 20)->nullable();
            $table->string('creator_role', 150)->nullable();
            $table->text('synopsis')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('draft');
            $table->boolean('is_cleared_for_public')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            // Mengoptimalkan pencarian video unggulan aktif di halaman publik.
            $table->index(['status', 'is_featured']);
            // Mengoptimalkan urutan grid video terpublikasi.
            $table->index(['status', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
