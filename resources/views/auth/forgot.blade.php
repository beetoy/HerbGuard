@extends('layouts.auth')

@section('title', 'Forgot Password')

@section('auth-content')
    <a href="{{ route('login') }}" class="back-btn">
        <svg viewBox="0 0 14 14" fill="none"><path d="M9 2L4 7l5 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Sign in
    </a>

    <h1 class="auth-title">Forgot password</h1>

    {{-- Success message --}}
    @if (session('status'))
        <div class="alert alert-success">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M2 7l4 4 6-6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            {{ session('status') }}
        </div>
    @endif

    @if (!session('status'))
        <div class="alert alert-info">
            <svg width="13" height="13" viewBox="0 0 13 13" fill="none"><circle cx="6.5" cy="6.5" r="6" stroke="currentColor" stroke-width="1.2"/><path d="M6.5 4v3M6.5 9h.01" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/></svg>
            Enter your email address and we'll send you a link to reset your password, if an account exists with that email.
        </div>

        <form method="POST" action="{{ route('password.email') }}" id="forgot-form" novalidate>
            @csrf

            <div class="field @error('email') field-has-error @enderror">
                <label for="email">Email address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="you@example.com"
                    autocomplete="email"
                    autofocus
                >
                @error('email')
                    <span class="field-error show">{{ $message }}</span>
                @else
                    <span class="field-error" id="email-err"></span>
                @enderror
            </div>

            <button type="submit" class="btn-primary" id="forgot-btn">
                <span class="btn-text">Send reset link</span>
                <span class="spinner"></span>
            </button>
        </form>
    @endif
@endsection
