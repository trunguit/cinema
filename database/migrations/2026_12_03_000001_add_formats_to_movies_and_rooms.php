<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Formats (2D, 3D) a movie is released in and a room can show.
     * Existing records start as 2D only.
     */
    public function up(): void
    {
        foreach (['movies', 'rooms'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->json('formats')->nullable()->after('id');
            });

            DB::table($table)->update(['formats' => json_encode(['2D'])]);
        }
    }

    public function down(): void
    {
        foreach (['movies', 'rooms'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn('formats');
            });
        }
    }
};
