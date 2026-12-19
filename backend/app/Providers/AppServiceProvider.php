<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use App\Services\Push\FcmPushSender;
use App\Services\Push\LogPushSender;
use App\Services\Push\PushSender;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Cache;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PushSender::class, function () {
            $config = config('services.fcm');

            if (($config['driver'] ?? 'log') !== 'fcm') {
                return new LogPushSender;
            }

            return new FcmPushSender($config['project_id'], function () use ($config) {
                return Cache::remember('fcm.access_token', now()->addMinutes(50), function () use ($config) {
                    $credentials = new ServiceAccountCredentials(
                        'https://www.googleapis.com/auth/firebase.messaging',
                        json_decode(file_get_contents($config['credentials']), true),
                    );

                    return $credentials->fetchAuthToken()['access_token'];
                });
            });
        });
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return Limit::perMinute(10)->by($email.'|'.$request->ip());
        });
    }
}