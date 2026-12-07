<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class AuthController extends Controller
{
    /* ============================================================
       SIGN IN
       ============================================================ */

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Check if user exists by email or name
        $user = User::where('email', $request->name)
            ->orWhere('name', $request->name)
            ->first();
        
        if ($user && $user->isLocked()) {
            $minutesRemaining = (int) ceil(now()->diffInSeconds($user->locked_until, absolute: false) / 60);
            
            throw ValidationException::withMessages([
                'login' => __('Account locked due to too many failed login attempts. Please try again in :minutes mins.', [
                    'minutes' => max(1, $minutesRemaining),
                ]),
            ]);
        }

        // Credentials check - verify password directly
        if ($user && Hash::check($request->password, $user->password)) {
            // Credentials are correct - check for MFA
            $user->clearLoginAttempts();
            if ($user->mfa_enabled) {
                // Store user ID in session and redirect to MFA verify
                $request->session()->put('mfa_pending_user_id', $user->id);
                // Send OTP immediately
                $otp = random_int(100000, 999999);
                $user->mfa_otp = $otp;
                $user->mfa_otp_expires_at = now()->addMinutes(10);
                $user->save();
                \Mail::raw("Your HerbGuard login OTP is: $otp", function ($message) use ($user) {
                    $message->to($user->email)
                        ->subject('Your HerbGuard Login OTP');
                });
                return redirect()->route('login.mfa');
            }
            Auth::login($user, $request->boolean('remember'));
        } else {
            // Credentials are wrong - increment attempts
            if ($user) {
                $user->incrementLoginAttempts();

                if ($user->login_attempts >= User::MAX_LOGIN_ATTEMPTS) {
                    throw ValidationException::withMessages([
                        'login' => __('Account locked due to too many failed login attempts. Please try again in 15 minutes.'),
                    ]);
                }

                throw ValidationException::withMessages([
                    'attempts_remaining' => __('Attempts remaining: :attempts', [
                        'attempts' => User::MAX_LOGIN_ATTEMPTS - $user->login_attempts,
                    ]),
                ]);
            }

            throw ValidationException::withMessages([
                'name' => __('These credentials do not match our records.'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route($user->homeRoute()));
    }

    /* ============================================================
       SIGN UP
       ============================================================ */

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[^<>{}]*$/', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed',
                PasswordRule::min(8)->mixedCase()->numbers()->symbols()->uncompromised(),
            ],
        ], [
            'name.regex' => 'Name contains invalid characters.',
            'name.unique' => 'Invalid or unavailable username.',
            'email.unique' => 'Invalid or unavailable email.',
        ]);

        $user = User::create([
            'name' => strip_tags($request->name),
            'email' => $request->email,
            'password' => $request->password,
        ]);

        return redirect()->route('login')->with('status', 'Account created successfully. Please log in.');
    }

    /* ============================================================
       FORGOT PASSWORD
       ============================================================ */

    public function showForgotPassword()
    {
        return view('auth.forgot');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Always respond the same way — don't reveal if the email exists
        Password::sendResetLink($request->only('email'));

        return back()->with('status', 'If an account exists, '.$request->email.' will receive a reset link shortly.');
    }

    /* ============================================================
       RESET PASSWORD
       ============================================================ */

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed',
                PasswordRule::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Password reset successfully. Please sign in.');
        }

        throw ValidationException::withMessages([
            'email' => [__($status)],
        ]);
    }

    /* ============================================================
       LOGOUT
       ============================================================ */

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome');
    }

    /* ============================================================
       OAUTH — Google (requires laravel/socialite)
       ============================================================ */

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }
 
    public function handleGoogleCallback(Request $request)
    {
        try {
            $socialUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            $socialUser = Socialite::driver('google')->stateless()->user();
        }

        $email = $socialUser->getEmail();
        $user = User::where('email', $email)->first();

        if ($user) {
            if (!$user->google_id) {
                $user->google_id = $socialUser->getId();
                $user->save();
            }

            $user->clearLoginAttempts();
            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect()->route($user->homeRoute());
        }

        $chosenName = trim((string) $socialUser->getName());

        if ($chosenName !== '' && User::where('name', $chosenName)->exists()) {
            session(['google_oauth' => [
                'name' => $chosenName,
                'email' => $email,
                'google_id' => $socialUser->getId(),
            ]]);
            $request->session()->regenerate();

            return redirect()->route('auth.google.rename');
        }

        $user = User::create([
            'name' => $chosenName !== '' ? $chosenName : Str::before($email, '@'),
            'email' => $email,
            'google_id' => $socialUser->getId(),
            'password' => null,
        ]);

        $user->clearLoginAttempts();
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route($user->homeRoute());
    }

    public function showGoogleRenameForm(Request $request)
    {
        if (!$request->session()->has('google_oauth')) {
            return redirect()->route('login');
        }

        return view('auth.google-rename', [
            'suggestedName' => session('google_oauth.name'),
        ]);
    }

    public function renameGoogleUser(Request $request)
    {
        $oauth = $request->session()->get('google_oauth');

        if (!$oauth || empty($oauth['email']) || empty($oauth['google_id'])) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:users,name'],
        ], [
            'name.unique' => 'Invalid or unavailable username.',
        ]);

        $user = User::where('email', $oauth['email'])->first();

        if (!$user) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $oauth['email'],
                'google_id' => $oauth['google_id'],
                'password' => null,
            ]);
        }

        $request->session()->forget('google_oauth');
        $user->clearLoginAttempts();
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route($user->homeRoute());
    }
}
