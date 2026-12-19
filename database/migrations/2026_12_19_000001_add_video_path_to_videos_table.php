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
        Schema::table('videos', function (Blueprint $table) {
            $table->string('embed_url', 500)->nullable()->change();
            $table->string('video_path')->nullable()->after('embed_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('videos')->whereNull('embed_url')->update(['embed_url' => '']);

        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn('video_path');
            $table->string('embed_url', 500)->nullable(false)->change();
        });
    }
};
