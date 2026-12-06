<?php

use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Process\Exception\RuntimeException;
use Symfony\Component\Process\Process;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:create', function (): int {
    $email = $this->ask('Email quản trị viên');
    $name = $this->ask('Tên quản trị viên');
    $password = $this->secret('Mật khẩu');
    $confirmation = $this->secret('Nhập lại mật khẩu');

    $validator = Validator::make([
        'email' => $email,
        'name' => $name,
        'password' => $password,
        'password_confirmation' => $confirmation,
    ], [
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'name' => ['required', 'string', 'max:255'],
        'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $admin = new User($validator->safe()->only(['name', 'email', 'password']));
    $admin->is_admin = true;
    $admin->save();

    $this->info('Đã tạo tài khoản quản trị viên.');

    return 0;
})->purpose('Tạo tài khoản quản trị viên');

Artisan::command('bookings:release-expired', function (BookingService $bookings): int {
    $this->info('Đã hủy '.$bookings->releaseExpired().' đơn hết thời gian giữ ghế.');
    $this->info('Đã xóa '.$bookings->purgeCancelled().' đơn chưa thanh toán bị hủy quá '.Booking::PURGE_AFTER_MINUTES.' phút.');

    return 0;
})->purpose('Hủy các đơn chưa thanh toán quá thời gian giữ ghế, trả ghế lại và xóa các đơn đã hủy');

Schedule::command('bookings:release-expired')->everyMinute()->withoutOverlapping();

/*
 * Share the local site through a Cloudflare Quick Tunnel, e.g. so SePay (Test mode)
 * can call the webhook as it would on a real server. The address changes on every run.
 */
Artisan::command('tunnel:share
    {--host= : Tên miền local cần chia sẻ, mặc định lấy từ APP_URL}
    {--binary=cloudflared : Đường dẫn tới cloudflared}', function (): int {
    $appUrl = (string) config('app.url');
    $host = $this->option('host') ?: (string) parse_url($appUrl, PHP_URL_HOST);
    $scheme = parse_url($appUrl, PHP_URL_SCHEME) ?: 'http';

    $process = new Process([
        $this->option('binary'), 'tunnel', '--no-autoupdate',
        '--url', $scheme.'://'.$host,
        '--http-host-header', $host,
    ]);
    $process->setTimeout(null);

    $this->info("Đang mở tunnel tới {$scheme}://{$host} (Ctrl+C để dừng)...");
    $publicUrl = null;

    try {
        $process->run(function (string $type, string $output) use (&$publicUrl): void {
            if ($publicUrl === null && preg_match('~https://[a-z0-9-]+\.trycloudflare\.com~', $output, $match)) {
                $publicUrl = $match[0];
                $this->newLine();
                $this->info('Link công khai : '.$publicUrl);
                $this->info('URL webhook    : '.$publicUrl.'/sepay/webhook');
                $this->line('Dán URL webhook vào SePay (Test mode → Webhooks). Link đổi mỗi lần chạy lại lệnh này.');
                $this->newLine();
            }

            if ($this->output->isVerbose()) {
                $this->line(rtrim($output));
            }
        });
    } catch (RuntimeException $exception) {
        $this->error('Không chạy được cloudflared: '.$exception->getMessage());

        return 1;
    }

    if ($publicUrl === null) {
        $this->error('cloudflared đã dừng mà chưa tạo được link. Chạy lại với -v để xem chi tiết.');
        $this->line(trim($process->getErrorOutput()));

        return 1;
    }

    return 0;
})->purpose('Chia sẻ site local qua Cloudflare Quick Tunnel (để SePay gọi được webhook)');
