<?php

use App\Models\Category;
use App\Models\Language;
use App\Models\News;

/*
|--------------------------------------------------------------------------
| Admin module registry
|--------------------------------------------------------------------------
|
| Every module listed here is shown in the sidebar, offered as a permission
| in the account form and counted on the dashboard. `php artisan make:admin`
| appends new modules right before the marker comment below.
|
| Keys: label, icon (Phosphor icon class), route (index route name),
| active (route name patterns that highlight the menu item), model
| (optional, used for the dashboard counters) and dashboard (bool).
|
*/

return [

    /*
     * Used only while the `languages` table is still empty (first boot).
     */
    'fallback_language' => ['code' => 'vi', 'name' => 'Tiếng Việt', 'image' => 'vi.svg'],

    /*
     * Folder (inside /public) that holds the language flag images.
     */
    'flags_path' => 'backend/images/flags',

    /*
     * Templates a category can use. A news item picks its category from
     * the children of the root category whose template is `news`.
     *
     * @var array<string, string>
     */
    'category_templates' => [
        'news' => 'Tin tức',
    ],

    'modules' => [
        'categories' => [
            'label' => 'Danh mục',
            'icon' => 'ph-list-dashes',
            'route' => 'categoriesIndex',
            'active' => ['categories*'],
            'model' => Category::class,
            'dashboard' => true,
        ],
        'news' => [
            'label' => 'Tin tức',
            'icon' => 'ph-article',
            'route' => 'newsIndex',
            'active' => ['news*'],
            'model' => News::class,
            'dashboard' => true,
        ],
        'languages' => [
            'label' => 'Ngôn ngữ',
            'icon' => 'ph-translate',
            'route' => 'languagesIndex',
            'active' => ['languages*'],
            'model' => Language::class,
            'dashboard' => false,
        ],
        // make:admin:modules (do not remove this line)
    ],

];
