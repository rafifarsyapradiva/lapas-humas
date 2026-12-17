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
        Schema::create('instagram_highlights', function (Blueprint $table) {
            $table->id();
            $table->string('post_url', 500);
            $table->string('post_type', 20)->default('post');
            $table->text('caption')->nullable();
            $table->string('thumbnail_path');
            $table->date('posted_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('draft');
            $table->boolean('is_cleared_for_public')->default(false);
            $table->unsignedBigInteger('clicks_count')->default(0);
            $table->timestamps();

            // Mengoptimalkan query 6-9 highlight Instagram terpublikasi terurut di landing page.
            $table->index(['status', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instagram_highlights');
    }
};
