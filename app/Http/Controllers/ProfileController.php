<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
    * Update user theme preference
    */
    public function updateTheme(Request $request)
    {
        $request->validate([
            'theme' => 'required|in:dark,light',
        ]);
        $user = auth()->user();
        $user->theme = $request->theme;
        $user->save();
        return response()->json(['success' => true, 'theme' => $user->theme]);
    }
    /**
     * Show the profile page
     */
    public function show()
    {
        $user = auth()->user();
        return view('profile', compact('user'));
    }

    /**
     * Show the account settings page
     */
    public function settings()
    {
        $user = auth()->user();
        return view('settings', compact('user'));
    }

    /**
     * Update user name and email
     */
    public function updateName(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:users,name,' . auth()->id(),
            'email' => 'required|string|email|max:255|unique:users,email,' . auth()->id(),
        ]);

        auth()->user()->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Update user password
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);

        auth()->user()->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Password updated successfully.');
    }

    /**
     * Upload profile photo
     */
    public function uploadPhoto(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        $user = auth()->user();

        // Delete old photo if exists
        if ($user->profile_photo) {
            $this->deleteProfilePhoto($user->profile_photo);
        }

        // Store new photo on the configured private disk.
        $filename = uniqid('profile_', true) . '.' . $request->file('photo')->getClientOriginalExtension();
        $path = Storage::disk(config('filesystems.private_disk', 'local'))
            ->putFileAs('profile-photos', $request->file('photo'), $filename);

        if (!$path) {
            return back()->withErrors(['photo' => 'Unable to store profile photo. Please try again.']);
        }

        $user->update(['profile_photo' => $path]);

        return back()->with('success', 'Profile photo updated successfully.');
    }

    /**
     * Remove profile photo
     */
    public function removePhoto()
    {
        $user = auth()->user();

        if ($user->profile_photo) {
            $this->deleteProfilePhoto($user->profile_photo);
            $user->update(['profile_photo' => null]);
        }

        return back()->with('success', 'Profile photo removed successfully.');
    }

    /**
     * Serve authenticated user's profile photo.
     */
    public function photo()
    {
        $user = auth()->user();

        if (!$user->profile_photo) {
            abort(404);
        }

        $privateDisk = Storage::disk(config('filesystems.private_disk', 'local'));
        if ($privateDisk->exists($user->profile_photo)) {
            return $privateDisk->response($user->profile_photo);
        }

        if (Storage::disk('public')->exists($user->profile_photo)) {
            return Storage::disk('public')->response($user->profile_photo);
        }

        abort(404);
    }

    /**
     * Delete a profile photo from protected local storage or fallback public storage.
     */
    private function deleteProfilePhoto(string $photoPath): void
    {
        $privateDisk = Storage::disk(config('filesystems.private_disk', 'local'));
        if ($privateDisk->exists($photoPath)) {
            $privateDisk->delete($photoPath);
            return;
        }

        if (Storage::disk('public')->exists($photoPath)) {
            Storage::disk('public')->delete($photoPath);
        }
    }

    /**
     * Delete account (hard delete)
     */
    public function deleteAccount(Request $request)
    {
        $user = auth()->user();
        $isOAuthOnly = $user->google_id && !$user->password;

        // If user has password, require password verification
        // If user is OAuth-only (no password), just require confirmation
        if (!$isOAuthOnly) {
            $request->validate([
                'password' => 'required|current_password',
            ]);
        } else {
            $request->validate([
                'confirmation' => 'required|accepted',
                'confirmation_text' => 'required|in:Delete my Account',
            ]);
        }

        // Delete profile photo if exists
        if ($user->profile_photo) {
            $this->deleteProfilePhoto($user->profile_photo);
        }

        // Logout and delete user
        auth()->logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Account deleted successfully.');
    }
}