<?php
use App\Http\Controllers\Auth\MfaLoginController;
use App\Http\Controllers\Admin\PlantAdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MfaController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HerbalScannerController;
use App\Http\Controllers\IntakeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Internal\SchedulerController;
use Illuminate\Support\Facades\Route;

/*-------------------------------------------------------------------------- Public routes --------------------------------------------------------------------------*/
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->homeRoute());
    }
    return view('welcome');
})->name('welcome');

Route::get('/internal/scheduler/run', SchedulerController::class)
    ->name('internal.scheduler.run');

/*-------------------------------------------------------------------------- Auth routes (guest only) --------------------------------------------------------------------------*/
Route::middleware('guest')->group(function () {

    // Sign In
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    // MFA Login
    Route::get('/login/mfa', [MfaLoginController::class, 'showVerifyForm'])->name('login.mfa');
    Route::post('/login/mfa/send-otp', [MfaLoginController::class, 'sendOtp'])->name('login.mfa.sendOtp');
    Route::post('/login/mfa/verify', [MfaLoginController::class, 'verify'])->name('login.mfa.verify');

    // Sign Up
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Forgot Password
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');

    // Reset Password
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

    // OAuth
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);
    Route::get('/auth/google/rename', [AuthController::class, 'showGoogleRenameForm'])->name('auth.google.rename');
    Route::post('/auth/google/rename', [AuthController::class, 'renameGoogleUser']);
});

/*-------------------------------------------------------------------------- Authenticated routes --------------------------------------------------------------------------*/
Route::middleware('auth')->group(function () {
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.plants.index'))->name('index');
        Route::post('/confirm-use-removal', [PlantAdminController::class, 'confirmUseRemoval'])
            ->name('confirm-use-removal');
        Route::post('/plants/import', [PlantAdminController::class, 'importDataset'])->name('plants.import');
        Route::get('/plants/export', [PlantAdminController::class, 'exportDataset'])->name('plants.export');
        Route::resource('plants', PlantAdminController::class)->except(['show']);
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Plants routes
    Route::get('/plants', [PlantController::class, 'index'])->name('plants.index');
    Route::get('/herb-suggestion', [PlantController::class, 'suggestion'])->name('herb-suggestion');
    Route::get('/api/plants/usage', [PlantController::class, 'getUsageData'])->name('plants.usage');
    Route::get('/api/plants/list', [PlantController::class, 'getPlantList'])->name('plants.list');
    Route::get('/api/plants/preparation-direction', [PlantController::class, 'getPreparationAndDirection'])->name('plants.preparation-direction');
    Route::get('/api/plants/intake-suggestions', [PlantController::class, 'generateIntakeSuggestions'])->name('plants.intake-suggestions');

    // Track Herbal Intake route
    Route::get('/herbal-intake', function () {
        return view('herbal-intake');
    })->name('herbal-intake');
    Route::get('/herbal-intake-history', [IntakeController::class, 'history'])->name('herbal-intake-history');

    // Intake API routes
    Route::post('/api/intakes', [IntakeController::class, 'store'])->name('intakes.store');
    Route::get('/api/intakes', [IntakeController::class, 'index'])->name('intakes.index');
    Route::put('/api/intakes/{id}', [IntakeController::class, 'update'])->name('intakes.update');
    Route::patch('/api/intakes/{id}/completed-dates', [IntakeController::class, 'updateCompletedDates'])->name('intakes.completed-dates');
    Route::delete('/api/intakes/{id}', [IntakeController::class, 'destroy'])->name('intakes.destroy');

    // Notification routes
    Route::get('/api/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/api/notifications/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
    Route::get('/api/notifications/count', [NotificationController::class, 'count'])->name('notifications.count');
    Route::put('/api/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::put('/api/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');
    Route::delete('/api/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Herbal Scanner routes
    Route::get('/herbal-scanner', [HerbalScannerController::class, 'show'])->name('herbal-scanner');
    Route::post('/herbal-scanner/upload', [HerbalScannerController::class, 'uploadAndScan'])
        ->middleware('throttle:6,1')
        ->name('herbal-scanner.upload');
    Route::get('/herbal-scanner/plant/{plant}', [HerbalScannerController::class, 'getPlantDetails'])->name('herbal-scanner.plant');
    Route::get('/api/herbal-scanner/scans', [HerbalScannerController::class, 'getUserScans'])->name('herbal-scanner.scans');
    Route::delete('/api/herbal-scanner/scans/{scan}', [HerbalScannerController::class, 'deleteScan'])->name('herbal-scanner.delete-scan');
    Route::get('/scan-images/{scan}', [HerbalScannerController::class, 'serveScanImage'])->name('scan.image');

    // Herbal Scan History route
    Route::get('/herbal-scan-history', function () {
        return view('herbal-scan-history');
    })->name('herbal-scan-history');

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::get('/profile/settings', [ProfileController::class, 'settings'])->name('profile.settings');
    Route::post('/profile/update-name', [ProfileController::class, 'updateName'])->name('profile.updateName');
    Route::post('/settings/update-password', [ProfileController::class, 'updatePassword'])->name('profile.updatePassword');
    Route::post('/profile/upload-photo', [ProfileController::class, 'uploadPhoto'])->name('profile.uploadPhoto');
    Route::post('/profile/update-theme', [ProfileController::class, 'updateTheme'])->name('profile.updateTheme');

    // MFA Email OTP routes
    Route::post('/mfa/send-otp', [MfaController::class, 'sendOtp'])->name('mfa.sendOtp');
    Route::post('/mfa/verify-otp', [MfaController::class, 'verifyOtp'])->name('mfa.verifyOtp');
        Route::post('/mfa/disable', [MfaController::class, 'disable'])->name('mfa.disable');
    Route::post('/profile/remove-photo', [ProfileController::class, 'removePhoto'])->name('profile.removePhoto');
    Route::post('/settings/delete-account', [ProfileController::class, 'deleteAccount'])->name('profile.deleteAccount');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
