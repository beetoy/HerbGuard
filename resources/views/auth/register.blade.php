@extends('layouts.auth')

@section('title', 'Sign Up')

@section('auth-tabs')
    <a href="{{ route('login') }}" class="auth-tab">Sign in</a>
    <a href="{{ route('register') }}" class="auth-tab active">Sign up</a>
@endsection

@section('auth-content')
    <h1 class="auth-title">Create an account</h1>
    <p class="auth-sub">Get started!</p>

    @if ($errors->any())
        <div class="alert alert-danger">
            Please fix the errors below to continue.
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" id="signup-form" novalidate>
        @csrf

        {{-- Username --}}
        <div class="field @error('name') field-has-error @enderror">
            <label for="name">Username</label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name') }}"
                placeholder="Your username"
                autocomplete="name"
                autofocus
                oninput="validateName()"
                onblur="validateName(true)"
            >
            @error('name')
                <span class="field-error show">{{ $message }}</span>
            @else
                <span class="field-error" id="name-err"></span>
            @enderror
        </div>

        {{-- Email --}}
        <div class="field @error('email') field-has-error @enderror">
            <label for="email">Email address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="you@example.com"
                autocomplete="email"
                oninput="validateEmail()"
                onblur="validateEmail(true)"
            >
            @error('email')
                <span class="field-error show">{{ $message }}</span>
            @else
                <span class="field-error" id="email-err"></span>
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
                    placeholder="Your password"
                    autocomplete="new-password"
                    style="padding-right:42px"
                    oninput="validatePassword()"
                    onblur="validatePassword(true)"
                >
                <button type="button" class="toggle-pw" onclick="togglePw('password', this)" aria-label="Toggle password visibility">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.2"/><circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.2"/></svg>
                </button>
            </div>

            {{-- Strength meter --}}
            <div class="strength-bar" id="strength-bar">
                <div class="strength-fill" id="strength-fill"></div>
            </div>
            <div class="strength-label" id="strength-label"></div>

            {{-- Requirements checklist --}}
            <div class="pw-checks" id="pw-checks">
                <div class="check-item" id="chk-len"><span class="check-dot"></span>8+ characters</div>
                <div class="check-item" id="chk-upper"><span class="check-dot"></span>Uppercase letter</div>
                <div class="check-item" id="chk-lower"><span class="check-dot"></span>Lowercase letter</div>
                <div class="check-item" id="chk-num"><span class="check-dot"></span>Number</div>
                <div class="check-item" id="chk-sym"><span class="check-dot"></span>Symbol</div>
            </div>

            @error('password')
                <span class="field-error show">{{ $message }}</span>
            @else
                <span class="field-error" id="pw-err"></span>
            @enderror
        </div>

        {{-- Confirm Password --}}
        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <div class="field-wrap">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Repeat your password"
                    autocomplete="new-password"
                    style="padding-right:42px"
                    oninput="validateConfirm()"
                    onblur="validateConfirm(true)"
                >
                <button type="button" class="toggle-pw" onclick="togglePw('password_confirmation', this)" aria-label="Toggle password visibility">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.2"/><circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.2"/></svg>
                </button>
            </div>
            <span class="field-error" id="confirm-err"></span>
        </div>

        <button type="submit" class="btn-primary" id="signup-btn">
            <span class="btn-text">Create account</span>
            <span class="spinner"></span>
        </button>
    </form>
@endsection