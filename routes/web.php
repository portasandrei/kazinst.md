<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ThumbnailController;
use App\Livewire\Admin;
use Illuminate\Support\Facades\Route;

/*
| Admin (Livewire). Abilities per role are defined in App\Enums\Role.
*/
Route::middleware('admin.locale')->group(function () {
    Route::get('admin/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('admin/login', [AuthController::class, 'login'])->middleware('throttle:8,1');
    Route::post('admin/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('admin/forgot-password', [AuthController::class, 'showForgot'])->middleware('guest')->name('password.request');
    Route::post('admin/forgot-password', [AuthController::class, 'sendResetLink'])->middleware(['guest', 'throttle:5,1'])->name('password.email');
    Route::get('admin/reset-password/{token}', [AuthController::class, 'showReset'])->middleware('guest')->name('password.reset');
    Route::post('admin/reset-password', [AuthController::class, 'resetPassword'])->middleware(['guest', 'throttle:5,1'])->name('password.update');
    Route::get('admin/set-password/{token}', [AuthController::class, 'showSetPassword'])->middleware('guest')->name('password.invite');
    Route::post('admin/set-password', [AuthController::class, 'setPassword'])->middleware(['guest', 'throttle:5,1'])->name('password.invite.update');
    Route::post('admin/language/{locale}', [AuthController::class, 'setLocale'])->middleware('throttle:30,1')->name('admin.locale');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin.locale', 'ability:panel'])->group(function () {
    Route::get('/', Admin\Dashboard::class)->name('dashboard')->middleware('ability:dashboard');

    Route::middleware('ability:products.content')->group(function () {
        Route::get('produse', Admin\Products\Index::class)->name('products');
        Route::get('produse/nou', Admin\Products\Edit::class)->name('products.create')->middleware('ability:products');
        Route::get('produse/{product}', Admin\Products\Edit::class)->name('products.edit');
    });
    Route::get('stocuri', Admin\Stock::class)->name('stock')->middleware('ability:stock');
    Route::get('categorii', Admin\Categories::class)->name('categories')->middleware('ability:categories');
    Route::get('atribute', Admin\Attributes::class)->name('attributes')->middleware('ability:attributes');

    Route::middleware('ability:pages')->group(function () {
        Route::get('pagini', Admin\Pages\Index::class)->name('pages');
        Route::get('pagini/nou', Admin\Pages\Edit::class)->name('pages.create');
        Route::get('pagini/{page}', Admin\Pages\Edit::class)->name('pages.edit');
    });
    Route::get('meniuri', Admin\Menus::class)->name('menus')->middleware('ability:menus');
    Route::get('slider', Admin\Slides::class)->name('slides')->middleware('ability:slides');

    Route::get('comenzi', Admin\Orders::class)->name('orders')->middleware('ability:orders');
    Route::get('lead-uri', Admin\Leads::class)->name('leads')->middleware('ability:leads');
    Route::get('mesaje', Admin\ContactMessages::class)->name('messages')->middleware('ability:messages');
    Route::get('conversatii', Admin\Chats::class)->name('chats')->middleware('ability:chats');

    Route::middleware('ability:admin')->group(function () {
        Route::get('utilizatori', Admin\Users::class)->name('users');
        Route::get('setari', Admin\Settings::class)->name('settings');
        Route::get('redirectari', Admin\Redirects::class)->name('redirects');
    });
});

/*
| Storefront. Romanian at /, Russian at /ru (same URL scheme as the WordPress site).
*/
Route::get('thumbs/{width}/{path}', ThumbnailController::class)->where(['width' => '\d+', 'path' => '.+'])->name('thumb');
Route::get('sitemap.xml', [ShopController::class, 'sitemap']);
Route::get('robots.txt', [ShopController::class, 'robots']);

$storefront = function () {
    Route::get('/', [ShopController::class, 'home'])->name('home');
    Route::get('categorie/{path}', [ShopController::class, 'category'])->where('path', '.+')->name('category');
    Route::get('produs/{path}', [ShopController::class, 'product'])->where('path', '.+')->name('product');
    Route::get('cautare', [ShopController::class, 'search'])->name('search');
    Route::get('cos', [ShopController::class, 'cart'])->name('cart');
    Route::get('categorii', [ShopController::class, 'categories'])->name('categories');
    Route::get('blog', [ShopController::class, 'blog'])->name('blog');
    Route::get('{slug}', [ShopController::class, 'page'])->where('slug', '[a-z0-9\-_]+')->name('page');
};

Route::middleware('locale:ru')->prefix('ru')->name('ru.')->group($storefront);
Route::middleware('locale:ro')->group($storefront);

// Unknown multi-segment URLs (old WordPress paths) still pass through the web middleware, so admin
// redirects (HandleRedirects) apply to them before the 404.
Route::fallback(fn () => abort(404));
