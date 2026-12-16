@extends('layouts.auth')

@section('title', 'MFA Verification')

@section('auth-content')
    <a href="{{ route('login') }}" class="back-btn">
        <svg viewBox="0 0 14 14" fill="none"><path d="M9 2L4 7l5 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Cancel
    </a>

    <h1 class="auth-title">Multi-Factor Authentication</h1>
    <p class="auth-sub">Enter the OTP sent to your email to complete login.</p>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="mfa-login-verify-form" action="{{ route('login.mfa.verify') }}" method="POST" class="form" novalidate>
        @csrf
        <div class="field @error('otp') field-has-error @enderror">
            <label for="otp">One-Time Password (OTP)</label>
            <input type="text" id="otp" name="otp" maxlength="6" autocomplete="one-time-code" autofocus required>
            @error('otp')
                <span class="field-error show">{{ $message }}</span>
            @else
                <span class="field-error" id="otp-err"></span>
            @enderror
        </div>
            <div class="form-actions" style="display: flex; justify-content: space-between; align-items: center; margin-top: 1em;">
                <button type="submit" class="btn-primary">Verify</button>
                <button type="button" id="resend-otp" class="resend-otp-btn">Resend OTP</button>
            </div>
        <div id="mfa-login-message" class="mfa-login-message"></div>
    </form>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('DOMContentLoaded', function() {
            const resendBtn = document.getElementById('resend-otp');
            const mfaMessage = document.getElementById('mfa-login-message');
            resendBtn.addEventListener('click', function() {
                fetch("{{ route('login.mfa.sendOtp') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('[name=_token]').value,
                        'Accept': 'application/json',
                    },
                })
                .then(res => res.json())
                .then(data => {
                    mfaMessage.textContent = data.message;
                })
                .catch(() => {
                    mfaMessage.textContent = 'Failed to send OTP.';
                });
            });
        });
    </script>
@endsection
