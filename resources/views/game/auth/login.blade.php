<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Login | MediClash</title>

    <link rel="stylesheet"
          href="{{ asset('css/mediclash.css') }}">
    <link rel="stylesheet" href="{{ asset('css/mediclash-usability.css') }}?v=0.8.2.3">
    <link rel="stylesheet" href="{{ asset('css/mediclash-theme.css') }}?v=1.1">

</head>

<body class="login-page">

    <main class="login-container">

        <div class="login-brand login-brand-centered">
            <img src="{{ asset('images/mediclash/logo.png') }}" alt="MediClash" class="login-logo-hero">
            <small>Administration Portal</small>
        </div>

        <section class="login-card">

            <p class="eyebrow">
                MEDICLASH / ADMIN ACCESS
            </p>

            <h1>Welcome back.</h1>

            <p class="login-description">
                Masuk untuk mengelola akun pemain
                MediClash.
            </p>

            @if (session('success'))

                <div class="alert-success" role="status">
                    {{ session('success') }}
                </div>

            @endif

            @if ($errors->any())

                <div class="alert-error" role="alert">

                    @foreach ($errors->all() as $error)

                        <div>{{ $error }}</div>

                    @endforeach

                </div>

            @endif

            <form method="POST"
                  action="{{ route('game.admin.authenticate') }}"
                  class="login-form">

                @csrf

                <div class="form-group">

                    <label for="username">
                        Username
                    </label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="{{ old('username') }}"
                        placeholder="Masukkan username"
                        maxlength="30"
                        autocomplete="username"
                        required
                        autofocus
                    >

                </div>

                <div class="form-group">

                    <label for="password">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        maxlength="72"
                        autocomplete="current-password"
                        required
                    >

                </div>

                <div class="remember-option">
                    <label class="remember-label" for="remember">
                        <input type="checkbox" id="remember" name="remember" value="1"
                               aria-describedby="remember-hint" @checked(old('remember') === '1' || old('remember') === 1 || old('remember') === true)>
                        <span>Ingat saya</span>
                    </label>
                    <small id="remember-hint">Pertahankan login di perangkat pribadi hingga 30 hari.</small>
                </div>

                <button type="submit"
                        class="login-button">

                    Masuk sebagai Admin

                </button>

            </form>

            <div class="login-security">

                <svg width="17"
                     height="17"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>

                    <path d="m9 12 2 2 4-4"/>

                </svg>

                Authorized personnel only

            </div>

        </section>

        <footer class="login-footer">

            MediClash — Game Management System

            <span>
                Development Build · 0.8.2
            </span>

        </footer>

    </main>

</body>

</html>
