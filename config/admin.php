<?php

use App\Models\Banner;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Cinema;
use App\Models\Home;
use App\Models\Language;
use App\Models\Movie;
use App\Models\News;
use App\Models\Product;
use App\Models\Room;
use App\Models\SeatType;
use App\Models\Showtime;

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
        'home' => 'Trang chủ',
        'movie' => 'Phim',
        'contact' => 'Liên hệ',
    ],

    /*
     * Public pages. Every root category is a page at `/<slug>.html`, drawn by
     * `frontend.pages.<template>`. A template listed here also has detail
     * pages at `/<category-slug>/<item-slug>.html`, looked up in the model's
     * descriptions and drawn by `frontend.pages.<template>-detail`.
     *
     * @var array<string, class-string<\Illuminate\Database\Eloquent\Model>>
     */
    'template_details' => [
        'news' => News::class,
        'movie' => Movie::class,
    ],

    /*
     * Sidebar groups. A module joins one with `'group' => '<key>'`; the group
     * is shown where its first module is and opens when one of them is active.
     *
     * @var array<string, array{label: string, icon: string}>
     */
    'groups' => [
        'cinema_management' => ['label' => 'Quản lý rạp', 'icon' => 'ph-buildings'],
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
        'homes' => [
            'label' => 'Trang chủ',
            'icon' => 'ph-squares-four',
            'route' => 'homesIndex',
            'active' => ['homes*'],
            'model' => Home::class,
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
        'cinemas' => [
            'label' => 'Rạp chiếu phim',
            'icon' => 'ph-squares-four',
            'route' => 'cinemasIndex',
            'active' => ['cinemas*'],
            'group' => 'cinema_management',
            'model' => Cinema::class,
            'dashboard' => true,
        ],
        'rooms' => [
            'label' => 'Phòng chiếu',
            'icon' => 'ph-squares-four',
            'route' => 'roomsIndex',
            'active' => ['rooms*', 'seats*'],
            'group' => 'cinema_management',
            'model' => Room::class,
            'dashboard' => true,
        ],
        'seat_types' => [
            'label' => 'Loại ghế',
            'icon' => 'ph-squares-four',
            'route' => 'seatTypesIndex',
            'active' => ['seatTypes*'],
            'group' => 'cinema_management',
            'model' => SeatType::class,
            'dashboard' => true,
        ],
        'products' => [
            'label' => 'Sản phẩm',
            'icon' => 'ph-squares-four',
            'route' => 'productsIndex',
            'active' => ['products*'],
            'model' => Product::class,
            'group' => 'cinema_management',
            'dashboard' => true,
        ],
        'movies' => [
            'label' => 'Phim',
            'icon' => 'ph-squares-four',
            'route' => 'moviesIndex',
            'active' => ['movies*'],
            'model' => Movie::class,
            'group' => 'cinema_management',
            'dashboard' => true,
        ],
        'showtimes' => [
            'label' => 'Lịch chiếu',
            'icon' => 'ph-calendar-dots',
            'route' => 'showtimesIndex',
            'active' => ['showtimes*'],
            'model' => Showtime::class,
            'group' => 'cinema_management',
            'dashboard' => true,
        ],
        'bookings' => [
            'label' => 'Đặt vé',
            'icon' => 'ph-ticket',
            'route' => 'bookingsIndex',
            'active' => ['bookings*'],
            'model' => Booking::class,
            'dashboard' => true,
        ],
        'ticket_prices' => [
            'label' => 'Bảng giá vé',
            'icon' => 'ph-tag',
            'route' => 'ticketPricesIndex',
            'active' => ['ticketPrices*'],
            'group' => 'cinema_management',
            'dashboard' => false,
        ],

        'banners' => [
            'label' => 'Banner',
            'icon' => 'ph-images',
            'route' => 'bannersIndex',
            'active' => ['banners*'],
            'model' => Banner::class,
            'dashboard' => true,
        ],
        // make:admin:modules (do not remove this line)
    ],

];
