<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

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
