@extends('layouts.auth')

@section('title', 'Reset Password')

@section('auth-content')
    <a href="{{ route('login') }}" class="back-btn">
        <svg viewBox="0 0 14 14" fill="none"><path d="M9 2L4 7l5 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Cancel
    </a>

    <h1 class="auth-title">Reset Password</h1>

    {{-- Info alert --}}
    <div class="alert alert-info" style="margin-bottom:1.5rem">
        <svg width="13" height="13" viewBox="0 0 13 13" fill="none"><circle cx="6.5" cy="6.5" r="6" stroke="currentColor" stroke-width="1.2"/><path d="M6.5 4v3M6.5 9h.01" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/></svg>
        Remember your new password.
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" id="reset-form" novalidate>
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">

        {{-- New Password --}}
        <div class="field @error('password') field-has-error @enderror">
            <label for="password">New Password</label>
            <div class="field-wrap">
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="New password"
                    autocomplete="new-password"
                    style="padding-right:42px"
                    oninput="validatePassword()"
                    onblur="validatePassword(true)"
                    autofocus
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
                <div class="check-item" id="chk-common"><span class="check-dot"></span>Not common</div>
            </div>

            @error('password')
                <span class="field-error show">{{ $message }}</span>
            @else
                <span class="field-error" id="pw-err"></span>
            @enderror
        </div>

        {{-- Confirm Password --}}
        <div class="field">
            <label for="password_confirmation">Confirm Password</label>
            <div class="field-wrap">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Repeat your new password"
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

        <button type="submit" class="btn-primary" id="reset-btn">
            <span class="btn-text">Reset password</span>
            <span class="spinner"></span>
        </button>
    </form>
@endsection