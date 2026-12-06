<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * The four fixed sections of the home page, each drawn by its own template.
     * Admins only rename, reorder and show/hide them.
     *
     * @var array<string, string> template => default Vietnamese name
     */
    private const array SECTIONS = [
        'banner' => 'Banner',
        'search' => 'Tìm vé nhanh',
        'movies' => 'Phim',
        'news' => 'Tin tức',
    ];

    public function up(): void
    {
        $now = now();
        $order = 0;

        foreach (self::SECTIONS as $template => $name) {
            $homeId = DB::table('homes')->where('template', $template)->value('id')
                ?? DB::table('homes')->insertGetId([
                    'template' => $template,
                    'status' => 1,
                    'sort_order' => $order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            $order++;

            if (! DB::table('home_descriptions')->where('record_id', $homeId)->exists()) {
                DB::table('home_descriptions')->insert([
                    'record_id' => $homeId,
                    'language_code' => 'vi',
                    'name' => $name,
                    'slug' => 'home-'.Str::slug($template),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        Schema::table('homes', function (Blueprint $table): void {
            $table->unique('template');
        });
    }

    public function down(): void
    {
        Schema::table('homes', function (Blueprint $table): void {
            $table->dropUnique(['template']);
        });
    }
};
