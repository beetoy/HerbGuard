@extends('layouts.auth')

@section('title', 'Sign In')

@section('auth-tabs')
    <a href="{{ route('login') }}" class="auth-tab active">Sign in</a>
    <a href="{{ route('register') }}" class="auth-tab">Sign up</a>
@endsection

@section('auth-content')
    <h1 class="auth-title">Welcome back</h1>
    <p class="auth-sub">Sign in to your account</p>

    {{-- Session / General Errors --}}
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->has('login'))
        <div class="alert alert-danger">{{ $errors->first('login') }}</div>
    @endif

    @if ($errors->has('attempts_remaining'))
        <div class="rate-warning" id="rate-warning">
            <svg width="13" height="13" viewBox="0 0 13 13" fill="none"><circle cx="6.5" cy="6.5" r="6" stroke="currentColor" stroke-width="1.2"/><path d="M6.5 4v3M6.5 9h.01" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/></svg>
            <span id="rate-text">{{ $errors->first('attempts_remaining') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" id="signin-form" novalidate>
        @csrf

        {{-- Name or Email --}}
        <div class="field @error('name') field-has-error @enderror @error('email') field-has-error @enderror">
            <label for="name">Name or Email</label>
            <div class="field-wrap">
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="Name or Email"
                    autocomplete="username"
                    autofocus
                >
            </div>
            @error('name')
                <span class="field-error show">{{ $message }}</span>
            @else
                @error('email')
                    <span class="field-error show">{{ $message }}</span>
                @else
                    <span class="field-error" id="name-err"></span>
                @enderror
            @enderror
        </div>

        {{-- Password --}}
        <div class="field @error('password') field-has-error @enderror">
            <label for="password">Password</label>
            <div class="field-wrap">
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="••••••••"
                    autocomplete="current-password"
                    style="padding-right:42px"
                >
                <button type="button" class="toggle-pw" onclick="togglePw('password', this)" aria-label="Toggle password visibility">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.2"/><circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.2"/></svg>
                </button>
            </div>
            @error('password')
                <span class="field-error show">{{ $message }}</span>
            @else
                <span class="field-error" id="pw-err"></span>
            @enderror
            <a href="{{ route('password.request') }}" class="forgot-link">Forgot password?</a>
        </div>

        {{-- Remember me --}}
        <div class="field-check-row">
            <label class="check-label">
                <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                <span>Keep me signed in</span>
            </label>
        </div>
        
        <button type="submit" class="btn-primary" id="signin-btn">
            <span class="btn-text">Sign in</span>
            <span class="spinner"></span>
        </button>
    </form>

    <div class="auth-divider"><span>or continue with</span></div>

    <div class="oauth-row">
        <a href="{{ route('auth.google') }}" class="btn-oauth">
            <svg viewBox="0 0 24 24"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
            Google
        </a>
    </div>
@endsection
