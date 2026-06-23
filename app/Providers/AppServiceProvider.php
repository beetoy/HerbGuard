<?php

namespace App\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (!str_contains(request()->getHost(), 'localhost') && !str_contains(request()->getHost(), '127.0.0.1')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        Validator::extend('recaptcha', function ($attribute, $value, $parameters, $validator) {
            $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('services.recaptcha.secret_key'),
                'response' => $value,
                'remoteip' => request()->ip(),
            ]);

            $body = $response->json();

            return $body['success'] ?? false;
        });

        Validator::replacer('recaptcha', function ($message, $attribute, $rule, $parameters) {
            return 'Please complete the reCAPTCHA verification.';
        });

        // Register custom database notification channel
        Notification::extend('CustomDatabaseChannel', function ($app) {
            return new \App\Notifications\Channels\CustomDatabaseChannel();
        });
    }
}
