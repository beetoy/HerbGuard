document.addEventListener('DOMContentLoaded', function() {
    // MFA Email OTP logic
    const sendOtpForm = document.getElementById('mfa-send-otp-form');
    const verifyOtpForm = document.getElementById('mfa-verify-otp-form');
    const disableMfaForm = document.getElementById('mfa-disable-form');
    const changePasswordForm = document.getElementById('change-password-form');
    const mfaMessage = document.getElementById('mfa-message');

    if (changePasswordForm) {
        const passwordInput = document.getElementById('password');
        const confirmInput = document.getElementById('password_confirmation');
        const currentPasswordInput = document.getElementById('current_password');

        if (passwordInput) {
            passwordInput.addEventListener('input', () => validatePassword());
            passwordInput.addEventListener('blur', () => validatePassword(true));
        }
        if (confirmInput) {
            confirmInput.addEventListener('input', () => validateConfirm());
            confirmInput.addEventListener('blur', () => validateConfirm(true));
        }

        changePasswordForm.addEventListener('submit', function(e) {
            let valid = true;

            if (currentPasswordInput && !currentPasswordInput.value.trim()) {
                setErr('current-password-err', 'Current password is required');
                setInputState('current_password', 'input-err');
                valid = false;
            } else if (currentPasswordInput) {
                setErr('current-password-err', '');
                setInputState('current_password', '');
            }

            if (!validatePassword(true)) valid = false;
            if (!validateConfirm(true)) valid = false;

            if (!valid) {
                e.preventDefault();
                return;
            }

            setLoading('update-password-btn', true);
        });
    }

    if (sendOtpForm) {
        sendOtpForm.addEventListener('submit', function(e) {
            e.preventDefault();
            setLoading('mfa-send-otp-btn', true);
            fetch(sendOtpForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': sendOtpForm.querySelector('[name=_token]').value,
                    'Accept': 'application/json',
                },
            })
            .then(res => res.json())
            .then(data => {
                mfaMessage.textContent = data.message;
                verifyOtpForm.style.display = 'block';
            })
            .catch(() => {
                mfaMessage.textContent = 'Failed to send OTP.';
            })
            .finally(() => setLoading('mfa-send-otp-btn', false));
        });
    }

    if (verifyOtpForm) {
        verifyOtpForm.addEventListener('submit', function(e) {
            e.preventDefault();
            setLoading('mfa-verify-otp-btn', true);
            fetch(verifyOtpForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': verifyOtpForm.querySelector('[name=_token]').value,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ otp: verifyOtpForm.otp.value })
            })
            .then(res => res.json())
            .then(data => {
                mfaMessage.textContent = data.message;
                if (data.message && data.message.includes('success')) {
                    verifyOtpForm.style.display = 'none';
                    sendOtpForm.style.display = 'none';
                    setTimeout(() => window.location.reload(), 1200);
                }
            })
            .catch(() => {
                mfaMessage.textContent = 'Failed to verify OTP.';
            })
            .finally(() => setLoading('mfa-verify-otp-btn', false));
        });
    }

    if (disableMfaForm) {
        disableMfaForm.addEventListener('submit', function(e) {
            e.preventDefault();
            setLoading('mfa-disable-btn', true);
            fetch(disableMfaForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': disableMfaForm.querySelector('[name=_token]').value,
                    'Accept': 'application/json',
                },
            })
            .then(res => res.json())
            .then(data => {
                mfaMessage.textContent = data.message;
                if (data.message && data.message.includes('disabled')) {
                    setTimeout(() => window.location.reload(), 1200);
                }
            })
            .catch(() => {
                mfaMessage.textContent = 'Failed to disable MFA.';
            })
            .finally(() => setLoading('mfa-disable-btn', false));
        });
    }

    document.querySelectorAll('[data-toggle-modal]').forEach(btn => {
        btn.addEventListener('click', function() {
            const modalId = this.getAttribute('data-toggle-modal');
            document.getElementById(modalId).classList.add('modal-active');
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (e.target === this || this.classList.contains('modal-close')) {
                const modalId = this.getAttribute('data-close-modal');
                document.getElementById(modalId).classList.remove('modal-active');
            }
        });
    });

    document.querySelectorAll('.password-toggle').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const eyeIcon = this.querySelector('.eye-icon');
            const eyeOffIcon = this.querySelector('.eye-off-icon');

            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.style.display = 'none';
                eyeOffIcon.style.display = 'block';
            } else {
                input.type = 'password';
                eyeIcon.style.display = 'block';
                eyeOffIcon.style.display = 'none';
            }
        });
    });
});