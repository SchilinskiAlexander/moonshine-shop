<?php

declare(strict_types=1);

/**
 * Shop-Routen eines Kanals; wird von routes/web.php je Kanal eingebunden.
 * Präfix, Routennamen und Middleware setzt die umgebende Gruppe.
 *
 * @var Channel $channel
 */

use Illuminate\Support\Facades\Route;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\AccountController;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\AuthController;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\CartController;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\CatalogController;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\CheckoutController;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\ImpersonationController;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\OrderPayController;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\OrderReceivedController;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\ProductController;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;

// Katalog, Warenkorb, Kasse
Route::middleware($channel->storefrontMiddleware)->group(static function (): void {
    Route::get(ShopConfig::route('shop'), [CatalogController::class, 'index'])->name('index');
    Route::get(ShopConfig::route('category').'/{path}', [CatalogController::class, 'category'])
        ->where('path', '[A-Za-z0-9\-_/%]+')
        ->name('category');
    Route::get(ShopConfig::route('tag').'/{slug}', [CatalogController::class, 'tag'])->name('tag');
    Route::get(ShopConfig::route('product').'/{slug}', [ProductController::class, 'show'])->name('product');

    Route::get(ShopConfig::route('cart'), [CartController::class, 'show'])->name('cart');
    Route::post(ShopConfig::route('cart'), [CartController::class, 'add'])->name('cart.add');
    Route::patch(ShopConfig::route('cart'), [CartController::class, 'update'])->name('cart.update');
    Route::delete(ShopConfig::route('cart').'/{item}', [CartController::class, 'remove'])->whereNumber('item')->name('cart.remove');
    Route::post(ShopConfig::route('cart').'/gutschein', [CartController::class, 'applyCoupon'])->name('cart.coupon');
    Route::delete(ShopConfig::route('cart').'/gutschein/{code}', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

    Route::get(ShopConfig::route('checkout'), [CheckoutController::class, 'show'])->name('checkout');
    Route::post(ShopConfig::route('checkout'), [CheckoutController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('checkout.store');
    Route::get(ShopConfig::route('checkout').'/bestellung-erhalten/{key}', [OrderReceivedController::class, 'show'])
        ->name('order.received');
    Route::get(ShopConfig::route('checkout').'/bezahlen/{key}', [OrderPayController::class, 'show'])
        ->name('order.pay');
    Route::post(ShopConfig::route('checkout').'/bezahlen/{key}', [OrderPayController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('order.pay.store');
});

// Kundenkonto
Route::middleware($channel->accountMiddleware)->prefix(ShopConfig::route('account'))->name('account')->group(static function (): void {
    Route::middleware('guest')->group(static function (): void {
        Route::get('anmelden', [AuthController::class, 'showLogin'])->name('.login');
        Route::post('anmelden', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('.login.store');
        Route::get('registrieren', [AuthController::class, 'showRegister'])->name('.register');
        Route::post('registrieren', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('.register.store');
        Route::get('passwort-vergessen', [AuthController::class, 'showForgot'])->name('.password.request');
        Route::post('passwort-vergessen', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('.password.email');
        Route::get('passwort-zuruecksetzen/{token}', [AuthController::class, 'showReset'])->name('.password.reset');
        Route::post('passwort-zuruecksetzen', [AuthController::class, 'reset'])->middleware('throttle:10,1')->name('.password.update');
    });

    Route::middleware('auth')->group(static function (): void {
        Route::get('/', [AccountController::class, 'dashboard'])->name('');
        Route::get('bestellungen', [AccountController::class, 'orders'])->name('.orders');
        Route::get('bestellungen/{number}', [AccountController::class, 'order'])->name('.order');
        Route::get('konto-details', [AccountController::class, 'details'])->name('.details');
        Route::put('konto-details', [AccountController::class, 'updateDetails'])->name('.details.update');
        Route::post('abmelden', [AuthController::class, 'logout'])->name('.logout');
        // Admin-Ansicht als Kunde beenden (Hinweisbalken im Shop).
        Route::post('admin-ansicht-beenden', [ImpersonationController::class, 'stop'])->name('.impersonation.stop');
    });
});
