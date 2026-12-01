<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductImageController;
use Illuminate\Support\Facades\Route;

// --- Site público -------------------------------------------------------------
Route::controller(PageController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/sobre', 'about')->name('about');
    Route::get('/produtos', 'products')->name('products.index');
    Route::get('/produtos/{slug}', 'product')->where('slug', '[a-z0-9-]{1,120}')->name('products.show');
    Route::get('/atendimento', 'service')->name('service');
    Route::get('/contato', 'contact')->name('contact');
    Route::get('/privacidade', 'privacy')->name('privacy');
    Route::get('/termos', 'terms')->name('terms');
});

Route::post('/contato', [ContactMessageController::class, 'store'])
    ->middleware('throttle:contact')->name('contact.store');

Route::get('/media/produtos/{product}', [ProductImageController::class, 'show'])
    ->whereUuid('product')->name('products.image');

// --- Autenticação ---------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/auth', [LoginController::class, 'create'])->name('login');
    Route::post('/auth', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// --- Painel administrativo --------------------------------------------------------
Route::middleware(['auth', 'can:staff', 'throttle:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('index');

    Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');

    Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::post('/products', [Admin\ProductController::class, 'store'])->name('products.store');
    // POST (multipart) para permitir envio de imagem na edição.
    Route::post('/products/{product}', [Admin\ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [Admin\ProductController::class, 'destroy'])->name('products.destroy');

    Route::post('/zones', [Admin\DeliveryZoneController::class, 'store'])->name('zones.store');
    Route::put('/zones/{zone}', [Admin\DeliveryZoneController::class, 'update'])->name('zones.update');
    Route::delete('/zones/{zone}', [Admin\DeliveryZoneController::class, 'destroy'])->name('zones.destroy');

    Route::patch('/messages/{message}', [Admin\MessageController::class, 'update'])->name('messages.update');

    Route::middleware('can:admin')->group(function () {
        Route::delete('/messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');
        Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
    });
});
