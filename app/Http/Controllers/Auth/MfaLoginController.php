<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;

class MfaLoginController extends Controller
{
    public function showVerifyForm(Request $request)
    {
        $userId = $request->session()->get('mfa_pending_user_id');
        if (!$userId) {
            return redirect()->route('login');
        }
        return view('auth.mfa_verify');
    }

    public function sendOtp(Request $request)
    {
        $userId = $request->session()->get('mfa_pending_user_id');
        $user = User::find($userId);
        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }
        $otp = random_int(100000, 999999);
        $user->mfa_otp = $otp;
        $user->mfa_otp_expires_at = now()->addMinutes(10);
        $user->save();
        Mail::raw("Your HerbGuard login OTP is: $otp", function ($message) use ($user) {
            $message->to($user->email)
                ->subject('Your HerbGuard Login OTP');
        });
        return response()->json(['message' => 'OTP sent to your email.']);
    }

    public function verify(Request $request)
    {
        $request->validate(['otp' => 'required|digits:6']);
        $userId = $request->session()->get('mfa_pending_user_id');
        $user = User::find($userId);
        if (!$user) {
            return redirect()->route('login')->withErrors(['otp' => 'User not found.']);
        }
        if (
            $user->mfa_otp === $request->otp &&
            $user->mfa_otp_expires_at &&
            now()->lessThanOrEqualTo($user->mfa_otp_expires_at)
        ) {
            $user->mfa_otp = null;
            $user->mfa_otp_expires_at = null;
            $user->save();
            $request->session()->forget('mfa_pending_user_id');
            Auth::login($user);
            $request->session()->regenerate();
            return redirect()->intended(route($user->homeRoute()));
        }
        return back()->withErrors(['otp' => 'Invalid or expired OTP.']);
    }
}
