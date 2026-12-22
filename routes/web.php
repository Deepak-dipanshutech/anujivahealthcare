<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ShopController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

// Give every throttle its own name (third value). Unnamed ones share a single counter per visitor,
// so a few searches could lock the same person out of login and checkout.

Route::controller(ShopController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/shop', 'index')->name('shop');
    Route::get('/combos', 'index')->defaults('combo', true)->name('combos');
    Route::get('/category/{category:slug}', 'index')->name('category');
    Route::get('/product/{product:slug}', 'product')->name('product');
    Route::post('/product/{product:slug}/review', 'review')->middleware(['auth', 'throttle:5,1,review'])->name('review');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/search/suggest', 'suggest')->middleware('throttle:60,1,suggest')->name('search.suggest');
});

Route::controller(CartController::class)->prefix('cart')->group(function () {
    Route::get('/', 'show')->name('cart');
    Route::get('/drawer', 'drawer')->name('cart.drawer');
    Route::post('/add', 'add')->name('cart.add');
    Route::post('/update', 'update')->name('cart.update');
    Route::post('/coupon', 'coupon')->middleware('throttle:20,1,coupon')->name('cart.coupon');
});

Route::controller(CheckoutController::class)->group(function () {
    Route::get('/checkout', 'show')->name('checkout');
    Route::post('/checkout', 'store')->middleware('throttle:10,1,checkout')->name('checkout.store');
    Route::get('/payment/{number}', 'payment')->name('payment.show');
    Route::post('/payment/{number}', 'verify')->name('payment.verify');
    Route::post('/webhooks/razorpay', 'webhook')->name('webhooks.razorpay');
    Route::get('/order/{number}', 'order')->name('order.show');
    Route::match(['get', 'post'], '/track-order', 'track')->middleware('throttle:20,1,track')->name('track');
});

Route::controller(AccountController::class)->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', 'loginForm')->name('login');
        Route::post('/login', 'login')->middleware('throttle:6,1,login');
        Route::get('/register', 'registerForm')->name('register');
        Route::post('/register', 'register')->middleware('throttle:6,1,register');
        Route::get('/forgot-password', 'forgotForm')->name('password.request');
        Route::post('/forgot-password', 'forgot')->middleware('throttle:4,1,forgot')->name('password.email');
        Route::get('/reset-password/{token}', 'resetForm')->name('password.reset');
        Route::post('/reset-password', 'reset')->middleware('throttle:6,1,reset')->name('password.store');
    });
    Route::middleware('auth')->group(function () {
        Route::post('/logout', 'logout')->name('logout');
        Route::get('/account', 'show')->name('account');
        Route::post('/account/orders/{number}/reorder', 'reorder')->middleware('throttle:10,1,reorder')->name('account.reorder');
        Route::post('/account', 'update')->name('account.update');
        Route::post('/account/password', 'password')->middleware('throttle:6,1,password')->name('account.password');
    });
});

Route::controller(ContactController::class)->group(function () {
    Route::get('/contact-us', 'contact')->name('contact');
    Route::get('/consultation', 'consultation')->name('consultation');
    Route::post('/enquiry', 'store')->middleware('throttle:5,1,enquiry')->name('enquiry');
});

// Old site addresses, so existing links and search results keep working.
Route::get('/product-detail.php', function () {
    $product = Product::find((int) request('id'));

    return redirect($product ? $product->url() : route('shop'), 301);
});
foreach (['index' => '/', 'products' => '/shop', 'shop' => '/shop', 'cart' => '/cart', 'checkout' => '/checkout',
    'login' => '/login', 'register' => '/register', 'profile' => '/account', 'dashboard' => '/account',
    'about-us' => '/about-us', 'contact-us' => '/contact-us', 'consultation' => '/consultation',
    'track-order' => '/track-order', 'terms-and-condition' => '/terms-and-conditions',
    'privacy-policy' => '/privacy-policy', 'refund-and-cancellation' => '/refund-and-cancellation'] as $old => $new) {
    Route::permanentRedirect("/$old.php", $new);
}

// Editable pages. Keep this last.
Route::get('/{page:slug}', [ShopController::class, 'page'])->name('page');
