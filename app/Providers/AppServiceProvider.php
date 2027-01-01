<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\AdminPasskey;
use App\Modules\CostsModule;
use App\Modules\MealsModule;
use App\Modules\ShoppingModule;
use App\Modules\TripModuleRegistry;
use App\Services\InvitationService;
use App\Services\LoginCodeService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Passkeys::ignoreRoutes();
        Passkeys::useUserModel(Admin::class);
        Passkeys::usePasskeyModel(AdminPasskey::class);

        $this->app->singleton(TripModuleRegistry::class, function ($app) {
            $registry = new TripModuleRegistry;

            foreach ([MealsModule::class, ShoppingModule::class, CostsModule::class] as $module) {
                $registry->register($app->make($module));
            }

            return $registry;
        });
    }

    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Event::listen(DiagnosingHealth::class, fn () => $this->app->make(InvitationService::class)->pruneDaily());

        // Signed-in people count on their own: a whole group often shares one Wi-Fi
        RateLimiter::for('app', fn (Request $request) => Limit::perMinute(240)->by($request->user()->id ?? $request->ip()));

        RateLimiter::for('login-request', fn (Request $request) => [
            Limit::perHour(30)->by('ip:'.$request->ip()),
            Limit::perHour(6)->by('email:'.hash('sha256', $this->emailOf($request))),
        ]);
        RateLimiter::for('invitation-request', fn (Request $request) => [
            Limit::perHour(10)->by('ip:'.$request->ip()),
            Limit::perHour(3)->by(InvitationService::limitKey($this->emailOf($request))),
        ]);
        RateLimiter::for('login-redeem', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('admin-passkey', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        RateLimiter::for('invite', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('invite-join', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
    }

    /** Resending uses the address from the session, so the form must not be able to name another one */
    private function emailOf(Request $request): string
    {
        return LoginCodeService::normalizeEmail($request->routeIs('login.resend') ? $request->session()->get('login.email') : $request->input('email'));
    }
}
