<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\News;
use App\Services\TranslatableService;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        if (Category::query()->where('parent_id', 0)->where('template', News::CATEGORY_TEMPLATE)->exists()) {
            return;
        }

        app(TranslatableService::class)->persist(new Category, [
            'parent_id' => 0,
            'template' => News::CATEGORY_TEMPLATE,
            'details' => [
                'vi' => ['name' => 'Tin tức'],
                'en' => ['name' => 'News'],
            ],
        ]);
    }
}
