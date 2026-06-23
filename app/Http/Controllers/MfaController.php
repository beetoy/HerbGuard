<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class MfaController extends Controller
{
    public function sendOtp(Request $request)
    {
        $user = Auth::user();
        $otp = random_int(100000, 999999);
        $user->mfa_otp = $otp;
        $user->mfa_otp_expires_at = now()->addMinutes(10);
        $user->save();

        Mail::raw("Your HerbGuard OTP is: $otp", function ($message) use ($user) {
            $message->to($user->email)
                ->subject('Your HerbGuard OTP');
        });

        return response()->json(['message' => 'OTP sent to your email.']);
    }

        public function disable(Request $request)
        {
            $user = Auth::user();
            $user->mfa_enabled = false;
            $user->mfa_otp = null;
            $user->mfa_otp_expires_at = null;
            $user->save();
            return response()->json(['message' => 'MFA disabled successfully.']);
        }

    public function verifyOtp(Request $request)
    {
        $request->validate(['otp' => 'required|digits:6']);
        $user = Auth::user();
        if (
            $user->mfa_otp === $request->otp &&
            $user->mfa_otp_expires_at &&
            now()->lessThanOrEqualTo($user->mfa_otp_expires_at)
        ) {
            $user->mfa_enabled = true;
            $user->mfa_otp = null;
            $user->mfa_otp_expires_at = null;
            $user->save();
            return response()->json(['message' => 'MFA enabled successfully.']);
        }
        return response()->json(['message' => 'Invalid or expired OTP.'], 422);
    }
}
