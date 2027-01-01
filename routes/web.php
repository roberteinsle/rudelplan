<?php

use App\Enums\LegalKind;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminLinkController;
use App\Http\Controllers\AdminPasskeyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CostController;
use App\Http\Controllers\DietController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\MealController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\SearchEngineController;
use App\Http\Controllers\SettlementController;
use App\Http\Controllers\ShoppingController;
use App\Http\Controllers\StartController;
use App\Http\Controllers\TripController;
use App\Models\Trip;
use Illuminate\Support\Facades\Route;

Route::get('/', StartController::class)->middleware('throttle:app')->name('start');

// Without "web": crawlers need no session and no cookies
Route::controller(SearchEngineController::class)->withoutMiddleware('web')->middleware('throttle:app')->group(function () {
    Route::get('/robots.txt', 'robots')->name('robots');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/llms.txt', 'llms')->name('llms');
});

// Only /impressum and /datenschutz, see LegalKind
Route::get('/{kind}', LegalController::class)->whereIn('kind', LegalKind::cases())->middleware('throttle:app')->name('legal');

Route::middleware(['guest', 'throttle:app'])->controller(AuthController::class)->group(function () {
    Route::get('/starten', 'register')->name('register');
    Route::post('/starten', 'sendRegister')->middleware('throttle:login-request');
    Route::get('/anmelden', 'login')->name('login');
    Route::post('/anmelden', 'sendLogin')->middleware('throttle:login-request');
    Route::get('/anmelden/code', 'code')->name('login.code');
    Route::post('/anmelden/code', 'redeem')->middleware('throttle:login-redeem');
    Route::post('/anmelden/code/neu', 'resend')->middleware('throttle:login-request')->name('login.resend');
});

// Invitations to an account of one's own; the links of trips follow below
Route::controller(InvitationController::class)->name('invitation.')->group(function () {
    Route::get('/einladung-anfragen', 'create')->middleware('throttle:app')->name('request');
    Route::post('/einladung-anfragen', 'store')->middleware('throttle:invitation-request');
    Route::where(['token' => '[0-9a-f]{64}'])->group(function () {
        Route::get('/einladung-anfragen/{token}', 'confirmation')->middleware('throttle:invite')->name('confirm');
        Route::post('/einladung-anfragen/{token}', 'confirm')->middleware('throttle:login-redeem');
        Route::get('/zugang/{token}', 'show')->middleware('throttle:invite')->name('show');
        Route::post('/zugang/{token}', 'redeem')->middleware('throttle:login-redeem');
    });
});

// The token format is checked before any query runs
Route::controller(InviteController::class)->where(['token' => '[0-9a-f]{64}'])->group(function () {
    Route::get('/einladung/{token}', 'show')->middleware('throttle:invite')->name('invite.show');
    Route::post('/einladung/{token}', 'join')->middleware('throttle:invite-join')->name('invite.join');
});

// Sign-in to the admin area, next to the pages of the Filament panel
Route::prefix('verwaltung')->name('admin.')->group(function () {
    Route::controller(AdminLinkController::class)->where(['token' => '[0-9a-f]{64}'])->group(function () {
        Route::post('/anmelden/link', 'send')->middleware('throttle:login-request')->name('link.send');
        Route::get('/anmelden/link/{token}', 'show')->middleware('throttle:app')->name('link');
        Route::post('/anmelden/link/{token}', 'redeem')->middleware('throttle:login-redeem');
    });

    Route::controller(AdminPasskeyController::class)->middleware('throttle:admin-passkey')->name('passkey.')->group(function () {
        Route::get('/anmelden/passkey', 'loginOptions')->name('login');
        Route::post('/anmelden/passkey', 'login');
        Route::middleware('auth:admin')->group(function () {
            Route::get('/passkeys/neu', 'registrationOptions')->name('register');
            Route::post('/passkeys/neu', 'register');
        });
    });
});

Route::middleware(['auth', 'throttle:app'])->group(function () {
    Route::post('/abmelden', [AuthController::class, 'logout'])->name('logout');

    Route::controller(AccountController::class)->prefix('konto')->name('account.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'update')->name('update');
        Route::delete('/', 'destroy')->name('destroy');
        Route::post('/email', 'sendEmailCode')->middleware('throttle:login-request')->name('email');
        Route::get('/email/code', 'emailCode')->name('email.code');
        Route::post('/email/code', 'redeemEmailCode')->middleware('throttle:login-redeem');
    });

    Route::get('/reisen', [TripController::class, 'index'])->name('trips.index');
    Route::get('/reisen/neu', [TripController::class, 'create'])->name('trips.create');
    Route::post('/reisen', [TripController::class, 'store'])->name('trips.store');

    Route::prefix('reisen/{trip}')->where(array_fill_keys(['trip', 'member', 'item', 'expense', 'settlement'], Trip::PUBLIC_ID_PATTERN))
        ->middleware('trip.member')->scopeBindings()->group(function () {
            Route::controller(TripController::class)->name('trips.')->group(function () {
                Route::get('/', 'show')->name('show');
                Route::get('/mehr', 'more')->name('more');
                Route::get('/bearbeiten', 'edit')->name('edit');
                Route::put('/', 'update')->name('update');
                Route::delete('/', 'destroy')->name('destroy');
            });

            Route::controller(InviteController::class)->name('invite.')->group(function () {
                Route::post('/einladung/erneuern', 'renew')->name('renew');
                Route::put('/einladung', 'toggle')->name('toggle');
                Route::get('/einstieg', 'finish')->name('finish');
            });

            Route::controller(MemberController::class)->name('members.')->group(function () {
                Route::get('/gruppe', 'index')->name('index');
                Route::post('/gruppe', 'store')->name('store');
                Route::post('/kinder', 'storeChildren')->name('children');
                Route::post('/verlassen', 'leave')->name('leave');
                Route::get('/personen/{member}', 'edit')->name('edit');
                Route::put('/personen/{member}', 'update')->name('update');
                Route::delete('/personen/{member}', 'destroy')->name('destroy');
                Route::post('/personen/{member}/zugang', 'releaseAccess')->name('release');
            });

            Route::get('/personen/{member}/ernaehrung', [DietController::class, 'edit'])->name('diet.edit');
            Route::put('/personen/{member}/ernaehrung', [DietController::class, 'update'])->name('diet.update');

            Route::controller(MealController::class)->name('meals.')
                ->where(['date' => '\d{4}-\d{2}-\d{2}'])->group(function () {
                    Route::get('/essen', 'index')->name('index');
                    Route::get('/essen/{date}/{slot}', 'edit')->name('edit');
                    Route::put('/essen/{date}/{slot}', 'update')->name('update');
                    Route::post('/essen/{date}/{slot}', 'claim')->name('claim');
                });

            Route::controller(ShoppingController::class)->name('shopping.')->group(function () {
                Route::get('/einkauf', 'index')->name('index');
                Route::post('/einkauf', 'store')->name('store');
                Route::get('/einkauf/{item}', 'edit')->name('edit');
                Route::put('/einkauf/{item}', 'update')->name('update');
                Route::delete('/einkauf/{item}', 'destroy')->name('destroy');
                Route::put('/einkauf/{item}/erledigt', 'done')->name('done');
                Route::put('/einkauf/{item}/zustaendig', 'assign')->name('assign');
            });

            Route::get('/kosten', CostController::class)->name('costs.index');
            Route::controller(ExpenseController::class)->prefix('kosten/ausgaben')->name('expenses.')->group(function () {
                Route::get('/neu', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{expense}', 'show')->name('show');
                Route::get('/{expense}/bearbeiten', 'edit')->name('edit');
                Route::put('/{expense}', 'update')->name('update');
                Route::delete('/{expense}', 'destroy')->name('destroy');
            });
            Route::post('/kosten/zahlungen', [SettlementController::class, 'store'])->name('settlements.store');
            Route::delete('/kosten/zahlungen/{settlement}', [SettlementController::class, 'destroy'])->name('settlements.destroy');
        });

    // Outdated trip links: only inside a route does the 404 page know who is signed in and lead back to their trips
    Route::get('/reisen/{path}', fn () => abort(404))->where('path', '.*');
});
