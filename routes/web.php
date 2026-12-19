<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderDocumentController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\CustomerAccountController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::view('/servicios', 'pages.services')->name('services');
Route::view('/nosotros', 'pages.about')->name('about');
Route::view('/contacto', 'pages.contact')->name('contact');
Route::view('/privacidad', 'pages.privacy')->name('privacy');
Route::get('/tienda', [StoreController::class, 'catalog'])->name('catalog');
Route::get('/tienda/{id}', [StoreController::class, 'product'])->where('id', '[A-Za-z0-9._-]+')->name('product');
Route::get('/carrito', [CartController::class, 'index'])->name('cart');
Route::post('/carrito/{id}', [CartController::class, 'update'])->where('id', '[A-Za-z0-9._-]+')->block()->name('cart.update');
Route::delete('/carrito/{id}', [CartController::class, 'remove'])->where('id', '[A-Za-z0-9._-]+')->block()->name('cart.remove');
Route::get('/confirmar', [CheckoutController::class, 'index'])->block()->name('checkout');
Route::post('/confirmar', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->block()->name('checkout.store');
Route::get('/pedido/{reference}', [CheckoutController::class, 'receipt'])->where('reference', '[A-Za-z0-9_-]+')->name('order.receipt');
Route::get('/pedido/{reference}/comprobante', OrderDocumentController::class)
    ->whereUuid('reference')->middleware('throttle:30,1')->name('order.document');
Route::get('/estado-pedido', OrderStatusController::class)->middleware('throttle:20,1')->name('order.status');
Route::get('/media/{filename}', function (string $filename) {
    $path = 'banners/'.$filename;
    abort_unless(Storage::disk('public')->exists($path), 404);
    return response()->file(Storage::disk('public')->path($path), ['X-Content-Type-Options' => 'nosniff']);
})->where('filename', '[A-Za-z0-9]+\.(jpg|jpeg|png|webp)')->name('media');
Route::prefix('cuenta')->name('customer.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::view('ingresar', 'customer.auth', ['registering' => false])->name('login');
        Route::post('ingresar', [CustomerAccountController::class, 'login'])
            ->middleware('throttle:8,1')->block()->name('login.store');
        Route::view('registro', 'customer.auth', ['registering' => true])->name('register');
        Route::post('registro', [CustomerAccountController::class, 'register'])
            ->middleware('throttle:5,1')->block()->name('register.store');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', [CustomerAccountController::class, 'show'])->block()->name('account');
        Route::post('salir', [CustomerAccountController::class, 'logout'])->block()->name('logout');
    });
});

Route::view('/admin/ingresar', 'admin.login')->name('login');
Route::post('/admin/ingresar', [AdminController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.content'));
    Route::get('/contenidos', [AdminController::class, 'edit'])->name('content');
    Route::put('/contenidos', [AdminController::class, 'update'])->name('content.update');
    Route::get('/pedidos-demo', [AdminController::class, 'orders'])->name('orders');
    Route::post('/salir', [AdminController::class, 'logout'])->name('logout');
});
