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
        Schema::create('albums', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete mencegah kategori yang masih dipakai album terhapus tanpa sengaja.
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();
            $table->string('title');
            $table->string('slug', 191)->unique();
            $table->date('event_date');
            $table->text('description')->nullable();
            $table->string('photographer', 150)->nullable();
            $table->string('cover_photo_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_cleared_for_public')->default(false);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();

            // Mengoptimalkan query beranda & arsip (published terbaru berdasarkan tanggal acara).
            $table->index(['status', 'event_date']);
            // Mengoptimalkan filter kategori dan agregasi jumlah album publik per kategori.
            $table->index(['category_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('albums');
    }
};
