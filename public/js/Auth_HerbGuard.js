/* ============================================================
   Utility helpers
   ============================================================ */
function isValidEmail(v) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim());
}

function setErr(id, msg) {
    const el = document.getElementById(id);
    if (!el) return;
    el.textContent = msg;
    el.classList.toggle('show', !!msg);
}

function setInputState(id, state) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('input-err', 'input-ok');
    if (state) el.classList.add(state);
}

/* ============================================================
   Password visibility toggle
   ============================================================ */
const EYE_OPEN = `<svg width="16" height="16" viewBox="0 0 16 16" fill="none">
    <path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.2"/>
    <circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.2"/>
</svg>`;

const EYE_OFF = `<svg width="16" height="16" viewBox="0 0 16 16" fill="none">
    <path d="M2 2l12 12M6.5 6.7A2 2 0 009.3 9.5M4.2 4.4C2.8 5.4 1.5 7 1.5 8s2.5 4.5 6.5 4.5c1.2 0 2.3-.3 3.2-.7M7.5 3.5c3.5.3 5.9 3 5.9 4.5"
        stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>
</svg>`;

function togglePw(inputId, btn) {
    const input = document.getElementById(inputId);
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.innerHTML = isHidden ? EYE_OFF : EYE_OPEN;
}

/* ============================================================
   Sign-in: attempt tracking
   ============================================================ */
let signinAttempts = 5;

function trackAttempt() {
    const warning = document.getElementById('rate-warning');
    if (!warning) return;
    signinAttempts = Math.max(0, signinAttempts - 1);
    const text = document.getElementById('rate-text');
    if (text) text.textContent = `${signinAttempts} attempt${signinAttempts === 1 ? '' : 's'} remaining`;
    warning.style.display = 'flex';
    if (signinAttempts <= 0) {
        const btn = document.getElementById('signin-btn');
        if (btn) btn.disabled = true;
    }
}

/* ============================================================
   Sign-up: Name validation
   ============================================================ */
function validateName(onBlur = false) {
    const el  = document.getElementById('name');
    if (!el) return true;
    const v   = el.value.trim();

    if (!v && onBlur) {
        setErr('name-err', 'Username is required');
        setInputState('name', 'input-err');
        return false;
    }
    if (v && v.length < 2) {
        setErr('name-err', 'Username must be at least 6 characters');
        setInputState('name', 'input-err');
        return false;
    }
    if (v && /[<>{}]/.test(v)) {
        setErr('name-err', 'Name contains invalid characters');
        setInputState('name', 'input-err');
        return false;
    }

    setErr('name-err', '');
    setInputState('name', v ? 'input-ok' : '');
    return true;
}

/* ============================================================
   Sign-up: Email validation
   ============================================================ */
function validateEmail(onBlur = false) {
    const el = document.getElementById('email');
    if (!el) return true;
    const v  = el.value.trim();

    if (!v && onBlur) {
        setErr('email-err', 'Email is required');
        setInputState('email', 'input-err');
        return false;
    }
    if (v && !isValidEmail(v)) {
        setErr('email-err', 'Enter a valid email address');
        setInputState('email', 'input-err');
        return false;
    }

    setErr('email-err', '');
    setInputState('email', v ? 'input-ok' : '');
    return true;
}

/* ============================================================
   Password strength scoring
   ============================================================ */
function getStrength(pw) {
    const checks = {
        len:      pw.length >= 8,
        upper:    /[A-Z]/.test(pw),
        lower:    /[a-z]/.test(pw),
        num:      /[0-9]/.test(pw),
        sym:      /[^A-Za-z0-9]/.test(pw),
    };
    let score = 0;
    if (checks.len)      score++;
    if (checks.upper)    score++;
    if (checks.lower)    score++;
    if (checks.num)      score++;
    if (checks.sym)      score += 2;
    return { score, checks };
}

function validatePassword(onBlur = false) {
    const el      = document.getElementById('password');
    if (!el) return true;
    const v       = el.value;
    const bar     = document.getElementById('strength-bar');
    const fill    = document.getElementById('strength-fill');
    const label   = document.getElementById('strength-label');
    const checks  = document.getElementById('pw-checks');

    if (!v) {
        if (bar)   bar.style.display   = 'none';
        if (label) label.style.display = 'none';
        if (checks) checks.style.display = 'none';
        setErr('pw-err', '');
        setInputState('password', '');
        return false;
    }

    if (bar)    bar.style.display    = 'block';
    if (label)  label.style.display  = 'block';
    if (checks) checks.style.display = 'grid';

    const res  = getStrength(v);
    const pct  = Math.min(100, Math.round(res.score / 6 * 100));

    if (fill) {
        fill.style.width = `${pct}%`;
        const levels = [
            { min: 0, max: 1, color: '#E26B6B', txt: 'Weak' },
            { min: 2, max: 3, color: '#E2A84A', txt: 'Fair' },
            { min: 4, max: 5, color: '#C9B96A', txt: 'Good' },
            { min: 6, max: 6, color: '#5EC98A', txt: 'Strong' }
        ];
        const lvl = levels.find(l => res.score >= l.min && res.score <= l.max) || levels[0];
        fill.style.background = lvl.color;
        if (label) { label.textContent = `Password strength: ${lvl.txt}`; label.style.color = lvl.color; }
    }

    const setChk = (id, pass) => {
        const c = document.getElementById(id);
        if (!c) return;
        c.classList.toggle('pass', pass);
        c.classList.toggle('fail', !pass && v.length > 0);
    };

    setChk('chk-len',    res.checks.len);
    setChk('chk-upper',  res.checks.upper);
    setChk('chk-lower',  res.checks.lower);
    setChk('chk-num',    res.checks.num);
    setChk('chk-sym',    res.checks.sym);

    if (onBlur && res.score < 3) {
        setErr('pw-err', 'Password is too weak — add uppercase, numbers, or symbols');
        setInputState('password', 'input-err');
        return false;
    }

    setErr('pw-err', '');
    setInputState('password', res.score >= 5 ? 'input-ok' : '');
    return res.score >= 3;
}

/* ============================================================
   Confirm password
   ============================================================ */
function validateConfirm(onBlur = false) {
    const pw  = document.getElementById('password');
    const el  = document.getElementById('password_confirmation');
    if (!el || !pw) return true;
    const v   = el.value;
    const pwv = pw.value;

    if (!v && onBlur) {
        setErr('confirm-err', 'Please confirm your password');
        setInputState('password_confirmation', 'input-err');
        return false;
    }
    if (v && v !== pwv) {
        setErr('confirm-err', 'Passwords do not match');
        setInputState('password_confirmation', 'input-err');
        return false;
    }

    setErr('confirm-err', '');
    setInputState('password_confirmation', v ? 'input-ok' : '');
    return !!v && v === pwv;
}

/* ============================================================
   Loading spinner for submit buttons
   ============================================================ */
function setLoading(btnId, loading) {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    btn.classList.toggle('loading', loading);
    btn.disabled = loading;
}

/* ============================================================
   Form submit intercepts — show spinner, run final validation
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {

    /* Sign-in form */
    const signinForm = document.getElementById('signin-form');
    if (signinForm) {
        signinForm.addEventListener('submit', function (e) {
            const name  = document.getElementById('name');
            const pw    = document.getElementById('password');
            let valid   = true;

            if (!name.value.trim()) {
                setErr('name-err', 'Name or email is required');
                setInputState('name', 'input-err');
                valid = false;
            }

            if (!pw.value) {
                setErr('pw-err', 'Password is required');
                setInputState('password', 'input-err');
                valid = false;
            }

            if (!valid) { e.preventDefault(); return; }

            setLoading('signin-btn', true);
        });
    }

    /* Sign-up form */
    const signupForm = document.getElementById('signup-form');
    if (signupForm) {
        signupForm.addEventListener('submit', function (e) {
            const n = validateName(true);
            const em = validateEmail(true);
            const p = validatePassword(true);
            const c = validateConfirm(true);

            if (!n || !em || !p || !c) {
                e.preventDefault();
                return;
            }

            setLoading('signup-btn', true);
        });
    }

    /* Forgot password form */
    const forgotForm = document.getElementById('forgot-form');
    if (forgotForm) {
        forgotForm.addEventListener('submit', function (e) {
            const email = document.getElementById('email');
            if (!email) return;

            if (!email.value.trim()) {
                setErr('email-err', 'Email is required');
                setInputState('email', 'input-err');
                e.preventDefault();
                return;
            }
            if (!isValidEmail(email.value)) {
                setErr('email-err', 'Enter a valid email address');
                setInputState('email', 'input-err');
                e.preventDefault();
                return;
            }

            setLoading('forgot-btn', true);
        });
    }

    /* Track failed sign-in from server response (flash) */
    const rateWarning = document.getElementById('rate-warning');
    if (rateWarning && document.querySelector('.alert-danger')) {
        trackAttempt();
    }
    
    /* Reset password form */
    const resetForm = document.getElementById('reset-form');
    if (resetForm) {
        resetForm.addEventListener('submit', function (e) {
            const p = validatePassword(true);
            const c = validateConfirm(true);
            if (!p || !c) {
                e.preventDefault();
                return;
            }
            setLoading('reset-btn', true);
        });
    }
});
