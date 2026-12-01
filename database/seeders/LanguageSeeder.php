<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;

class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'vi', 'name' => 'Tiếng Việt', 'image' => 'vi.svg', 'main_language' => true, 'sort_order' => 1],
            ['code' => 'en', 'name' => 'English', 'image' => 'en.svg', 'main_language' => false, 'sort_order' => 2],
        ] as $language) {
            Language::query()->updateOrCreate(['code' => $language['code']], [...$language, 'status' => true]);
        }
    }
}
