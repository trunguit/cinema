<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập quản trị | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('frontend/favicon-ph.png') }}">
    <meta name="theme-color" content="#081715">
    <link rel="stylesheet" href="{{ asset('backend/css/login.css') }}?v={{ filemtime(public_path('backend/css/login.css')) }}">
    <script defer src="{{ asset('backend/js/login.js') }}"></script>
</head>
<body>
    <main class="login-shell">
        <div class="login-scene" aria-hidden="true">
            <div class="lamp">
                <div class="lamp-beam"></div>
                <div class="lamp-stem"></div>
                <div class="lamp-arm"></div>
                <div class="lamp-joint"></div>
                <div class="lamp-base"></div>
                <div class="lamp-shade"></div>
                <div class="lamp-light"></div>
                <div class="lamp-chain"></div>
            </div>
        </div>

        <section class="login" aria-labelledby="login-title">
            <a class="brand-name" href="{{ route('home', absolute: false) }}">
                <span class="brand-mark"><img src="{{ asset('backend/images/logo.png') }}" alt="" width="32" height="32"></span>
                Phùng Hưng
            </a>
            <h1 id="login-title">Đăng nhập quản trị</h1>
            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                        autocomplete="username" required
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <p class="error" id="email-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Mật khẩu</label>
                    <div class="password-field">
                        <input id="password" type="password" name="password" autocomplete="current-password" required
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button class="password-toggle" type="button" data-password-toggle aria-controls="password" hidden>Hiện</button>
                    </div>
                    @error('password')
                        <p class="error" id="password-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <label class="remember">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    Ghi nhớ đăng nhập
                </label>

                <button class="login-submit" type="submit">Đăng nhập <span aria-hidden="true">→</span></button>
            </form>
        </section>
    </main>
</body>
</html>
