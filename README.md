# Cinema Booking

An online cinema ticket booking system built with **Laravel 13**. Customers pick a showtime, choose seats on a live seat map, add snacks and pay by bank transfer (VietQR). Payments are confirmed automatically through a **SePay** webhook. Staff manage cinemas, rooms, seats, movies, prices and showtimes from an admin panel.


![Home page](docs/screenshots/home.png)

## Features

### Customer site
- Home page with banners, now-showing movies, news and search
- Movie detail page with a showtime popup for the next 14 days
- **Seat selection**: seats are held for 5 minutes (countdown on screen), up to 8 seats per booking
- Snacks and drinks step
- **Payment by VietQR bank transfer**; the page checks the status and moves on as soon as SePay confirms the transfer
- Cancel an unpaid booking

### Admin panel
- **Cinemas → Rooms → Seats**: build each room's seat map by rows, with seat types (e.g. standard, VIP)
- **Movies** with formats (2D / 3D...), release date and duration
- **Ticket prices** as a table of format × day type (e.g. `2D.weekend`)
- **Showtimes**: create one, create in bulk (days × rooms × times), copy a range of days, timeline view per room
- **Bookings**: search, view details, check in at the counter, list of SePay transactions
- Banners, home page sections, news, categories, languages, file manager, admin accounts with module permissions

### Business rules worth noting
- **No double booking**: holding seats locks the showtime row, and `booking_seats` is unique per (showtime, seat), so the database refuses a second hold of the same seat even under concurrency.
- **Showtimes never overlap**: a showtime is refused if the room is busy (movie length + cleaning time, rounded up to 5 minutes), if the room or movie doesn't support the format, or if the movie isn't released yet.
- **Idempotent webhook**: each SePay transaction is stored once by its id; a retried notification never pays a booking twice. Transfers that match nothing (unknown code, wrong amount, expired hold) are kept as `unmatched` for a refund.
- **Expired holds** are released every minute by the scheduler (`bookings:release-expired`).

## Tech stack

| Layer | Tools |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Database | SQLite by default, MySQL supported |
| Frontend | Blade templates, Bootstrap (customer site), custom CSS (admin) |
| Payment | VietQR + SePay webhook |
| Testing | PHPUnit 12 (feature tests) |
| Code style | Laravel Pint |

## Architecture

- **Controllers** stay thin: they validate the request and call a **Service** (`app/Services`), where the business logic lives (`BookingService`, `ShowtimeService`, `SepayWebhookService`...).
- Translatable content uses a `*_descriptions` table per model (`Translatable` trait).
- New admin modules are generated with a custom command:
  ```bash
  php artisan make:admin Product --label="Products"
  ```
  It creates the migration, model, service, controller, views, route and test.

## Getting started

Requirements: PHP 8.3+, Composer, Node.js 20+, and SQLite or MySQL.

```bash
git clone https://github.com/trunguit/cinema.git
cd cinema
composer run setup        # composer + npm install, copy .env, key:generate, migrate
php artisan db:seed       # languages and categories
php artisan admin:create  # create the first admin account
composer run dev          # start the app
```

Then open http://localhost:8000 (customer site) and http://localhost:8000/admin/login (admin).

To use MySQL instead of SQLite, update the `DB_*` keys in `.env` before running migrations.

### Creating an admin account

The project has no default admin and no seeded password. Create the first account with the Artisan command:

```bash
php artisan admin:create
```

It asks for:

| Prompt | Rule |
|---|---|
| Email quản trị viên (admin email) | valid email, not used yet |
| Tên quản trị viên (admin name) | required |
| Mật khẩu (password) | 8–72 characters, hidden while typing |
| Nhập lại mật khẩu (confirm password) | must match |

The account is created with `is_admin = true`, active status and **full access** to every module. Log in at `/admin/login`.

**More accounts:** once logged in, a full-access admin can add accounts under **Admin → Accounts**, and either give full access or limit an account to selected modules (e.g. only Bookings for counter staff). Accounts can also be disabled there without deleting them.

### Scheduler

Expired seat holds are released by the scheduler. In production, add a cron entry:

```
* * * * * cd /path/to/cinema && php artisan schedule:run >> /dev/null 2>&1
```

### Payment settings (`.env`)

```dotenv
# Bank account that receives ticket payments (shown as a VietQR code)
VIETQR_BANK=
VIETQR_ACCOUNT=
VIETQR_ACCOUNT_NAME=

# API key you set when creating the webhook on my.sepay.vn
SEPAY_WEBHOOK_KEY=
```

On SePay, point the webhook to `POST https://your-domain/sepay/webhook` with API key authentication. Never commit your real `.env`.

## Running tests

```bash
composer test
```

## Screenshots

| | |
|---|---|
| Showtime picker ![](docs/screenshots/showtimes.png) | Seat selection ![](docs/screenshots/seats.png) |
| QR payment ![](docs/screenshots/checkout.png) | Bookings (admin) ![](docs/screenshots/bookings.png) |
| Showtime timeline (admin) ![](docs/screenshots/timeline.png) | Room seat map (admin) ![](docs/screenshots/seat-map.png) |

## Author

**Le Viet Hoang Trung**, PHP / Laravel Backend Developer · [github.com/trunguit](https://github.com/trunguit)
