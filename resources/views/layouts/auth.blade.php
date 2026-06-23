<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Auth') | HerbGuard</title>
    <meta name="theme-color" content="#7BBD5E">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="HerbGuard">
    <meta name="description" content="AI-Powered Herbal Plant Identification & Health Guide">

    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/Auth_HerbGuard.css') }}">
</head>
<body class="auth-body {{ (isset($user) ? ($user->theme ?? 'dark') : (auth()->check() ? (auth()->user()->theme ?? 'dark') : 'dark')) }}">
    <div class="auth-root">
        <div class="auth-card">

            {{-- Card Header with Tabs --}}
            <div class="auth-card-header">
                <a href="{{ route('welcome') }}" class="auth-logo">
                    <div class="auth-logo-mark">
                        <img src="{{ asset('images/herb_logo.png') }}" alt="PlantGuard" style="width:18px; height:18px; border-radius:50%; object-fit:contain;">
                    </div>
                    <span class="auth-logo-name">HerbGuard</span>
                </a>

                @hasSection('auth-tabs')
                    <div class="auth-tabs">
                        @yield('auth-tabs')
                    </div>
                @endif
            </div>

            {{-- Card Body --}}
            <div class="auth-card-body">
                @yield('auth-content')
            </div>

        </div>
    </div>
    <script src="{{ asset('js/Auth_HerbGuard.js') }}"></script>
</body>
</html>
