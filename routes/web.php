<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminPageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\Route;

/* ------------------------------------------------------------------ */
/* Public pages */
/* ------------------------------------------------------------------ */
Route::get('/', [WebController::class, 'home'])->name('home');

Route::get('/products', [WebController::class, 'products'])->name('products');
Route::get('/product/{slug}', [WebController::class, 'product'])->name('product');
Route::get('/category/{slug}', [WebController::class, 'category'])->name('category');

Route::get('/blog', [WebController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}', [WebController::class, 'blogPost'])->name('blog-post');

Route::get('/pages/{slug}', [WebController::class, 'pages'])->name('pages');

Route::get('/search', [WebController::class, 'search'])->name('search');

Route::get('/cart', [WebController::class, 'cart'])->name('cart');
Route::get('/checkout', [WebController::class, 'checkout'])->name('checkout');
Route::get('/order/{id}', [WebController::class, 'order'])->name('order');
Route::get('/track-order', [WebController::class, 'trackOrder'])->name('track-order');
Route::get('/wishlist', [WebController::class, 'wishlist'])->name('wishlist');
Route::get('/contact', [WebController::class, 'contact'])->name('contact');

/* ------------------------------------------------------------------ */
/* Customer auth pages */
/* ------------------------------------------------------------------ */
Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'customerLogin']);
Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
Route::post('/register', [AuthController::class, 'customerRegister']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/account', [WebController::class, 'account'])->name('account');

/* ------------------------------------------------------------------ */
/* Admin auth pages */
/* ------------------------------------------------------------------ */
Route::get('/admin/login', [AuthController::class, 'adminLoginForm'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'adminLogin']);

/* ------------------------------------------------------------------ */
/* Public API (JSON) */
/* ------------------------------------------------------------------ */
Route::prefix('api')->group(function () {
    Route::get('/products', [StoreController::class, 'products']);
    Route::get('/products/{slug}', [StoreController::class, 'product'])->where('slug', '[a-zA-Z0-9\-]+');
    Route::get('/categories', [StoreController::class, 'categories']);
    Route::get('/settings', [StoreController::class, 'settings']);
    Route::get('/coupons', [StoreController::class, 'coupons']);
    Route::post('/orders', [OrderController::class, 'place']);
    Route::get('/orders', [OrderController::class, 'lookup']);
    Route::post('/contact', [ContactController::class, 'submit']);
    Route::post('/reviews', [ReviewController::class, 'submit']);

    // Customer address book
    Route::get('/addresses', [AddressController::class, 'index']);
    Route::post('/addresses', [AddressController::class, 'store']);
    Route::post('/addresses/{id}', [AddressController::class, 'update']);
    Route::delete('/addresses/{id}', [AddressController::class, 'destroy']);
    Route::post('/addresses/{id}/default', [AddressController::class, 'setDefault']);

    // Auth API
    Route::post('/customer/register', [AuthController::class, 'apiCustomerRegister']);
    Route::post('/customer/login', [AuthController::class, 'apiCustomerLogin']);
    Route::get('/auth/me', [AuthController::class, 'apiMe']);
    Route::get('/auth/logout', [AuthController::class, 'apiLogout']);
    Route::post('/auth/refresh', [AuthController::class, 'apiRefresh']);
});

/* ------------------------------------------------------------------ */
/* Admin pages + API (auth guarded) */
/* ------------------------------------------------------------------ */
Route::prefix('admin')->middleware('auth:admin')->group(function () {
    Route::get('/', [AdminPageController::class, 'index'])->name('admin.dashboard');
    Route::get('/products', [AdminPageController::class, 'products']);
    Route::get('/products/new', [AdminPageController::class, 'productForm']);
    Route::get('/products/edit', [AdminPageController::class, 'productForm']);
    Route::get('/categories', [AdminPageController::class, 'categories']);
    Route::get('/orders', [AdminPageController::class, 'orders']);
    Route::get('/orders/track', [AdminPageController::class, 'trackOrder']);
    Route::get('/coupons', [AdminPageController::class, 'coupons']);
    Route::get('/coupons/new', [AdminPageController::class, 'couponForm']);
    Route::get('/coupons/edit', [AdminPageController::class, 'couponForm']);
    Route::get('/users', [AdminPageController::class, 'users']);
    Route::get('/reviews', [AdminPageController::class, 'reviews']);
    Route::get('/contact', [AdminPageController::class, 'contact']);
    Route::get('/deleted', [AdminPageController::class, 'deletedData']);
    Route::get('/inventory', [AdminPageController::class, 'inventory']);
    Route::get('/hero-slides', [AdminPageController::class, 'heroSlides']);
    Route::get('/hero-slides/new', [AdminPageController::class, 'heroSlideForm']);
    Route::get('/hero-slides/edit', [AdminPageController::class, 'heroSlideForm']);
    Route::get('/marquee', [AdminPageController::class, 'marquee']);
    Route::get('/payment', [AdminPageController::class, 'payment']);
    Route::get('/content', [AdminPageController::class, 'content']);
    Route::get('/logout', [AuthController::class, 'adminLogout'])->name('admin.logout');

    Route::prefix('api')->group(function () {
        Route::get('/me', [AuthController::class, 'apiAdminMe']);
        Route::get('/logout', [AuthController::class, 'apiAdminLogout']);
        Route::get('/dashboard', [AdminController::class, 'dashboard']);

        Route::get('/inventory', [AdminController::class, 'inventory']);
        Route::post('/inventory/{id}/restock', [AdminController::class, 'restockProduct']);
        Route::post('/inventory/{id}/adjust', [AdminController::class, 'adjustStock']);
        Route::get('/inventory/{id}/movements', [AdminController::class, 'stockMovements']);
        Route::get('/stock-movements', [AdminController::class, 'allStockMovements']);

        Route::get('/products', [AdminController::class, 'products']);
        Route::post('/products', [AdminController::class, 'storeProduct']);
        // Note: /products/{id} PATCH conflicts with /products?deleted; handled below.
        Route::post('/products/upload', [AdminController::class, 'uploadProductImage']);
        Route::post('/products/{id}', [AdminController::class, 'updateProduct']);
        Route::post('/products/{id}/restore', [AdminController::class, 'restoreProduct']);
        Route::delete('/products/{id}', [AdminController::class, 'deleteProduct']);

        Route::get('/categories', [AdminController::class, 'categories']);
        Route::post('/categories', [AdminController::class, 'storeCategory']);
        Route::post('/categories/{slug}', [AdminController::class, 'updateCategory']);
        Route::delete('/categories/{slug}', [AdminController::class, 'deleteCategory']);

        Route::get('/orders', [AdminController::class, 'orders']);
        Route::post('/orders/{id}', [AdminController::class, 'updateOrder']);

        Route::get('/coupons', [AdminController::class, 'coupons']);
        Route::post('/coupons', [AdminController::class, 'storeCoupon']);
        Route::post('/coupons/{code}', [AdminController::class, 'updateCoupon']);
        Route::delete('/coupons/{code}', [AdminController::class, 'deleteCoupon']);

        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users/{id}', [AdminController::class, 'updateUser']);
        Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);

        Route::get('/reviews', [AdminController::class, 'reviews']);
        Route::post('/reviews/{id}', [AdminController::class, 'updateReview']);
        Route::delete('/reviews/{id}', [AdminController::class, 'deleteReview']);

        Route::get('/contact', [AdminController::class, 'contact']);
        Route::post('/contact/{id}', [AdminController::class, 'updateContact']);

        Route::get('/settings', [AdminController::class, 'settings']);
        Route::post('/settings', [AdminController::class, 'updateSettings']);

        Route::get('/admins', [AdminController::class, 'admins']);
    });
});
