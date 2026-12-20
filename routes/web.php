<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminPageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\WebController;
use App\Http\Controllers\WishlistController;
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
/* Payment gateway callbacks */
/* ------------------------------------------------------------------ */
Route::match(['get', 'post'], '/payment/{gateway}/callback/{oid}', [PaymentController::class, 'callback'])->name('payment.callback');
Route::get('/payment/bkash/test/{paymentId}', [PaymentController::class, 'testCheckout'])->name('payment.bkash.test');
Route::post('/payment/bkash/test/{paymentId}', [PaymentController::class, 'testConfirm'])->name('payment.bkash.test.confirm');

/* ------------------------------------------------------------------ */
/* Customer auth pages */
/* ------------------------------------------------------------------ */
Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'customerLogin']);
Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
Route::post('/register', [AuthController::class, 'customerRegister']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/forgot-password', [AuthController::class, 'forgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'customerForgotPassword'])->middleware('throttle:public-write');
Route::get('/reset-password/{token}', [AuthController::class, 'resetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'customerResetPassword'])->middleware('throttle:public-write');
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
    Route::post('/coupons/validate', [StoreController::class, 'validateCoupon'])->middleware('throttle:public-write');

    Route::middleware('throttle:public-write')->group(function () {
        Route::post('/orders', [OrderController::class, 'place']);
        Route::post('/orders/{oid}/pay', [PaymentController::class, 'initiate']);
        Route::post('/contact', [ContactController::class, 'submit']);
        Route::post('/reviews', [ReviewController::class, 'submit']);
        Route::post('/newsletter', [NewsletterController::class, 'subscribe']);
        Route::post('/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe']);
    });

    Route::get('/orders', [OrderController::class, 'lookup']);

    // Customer address book
    Route::get('/addresses', [AddressController::class, 'index']);
    Route::post('/addresses', [AddressController::class, 'store']);
    Route::post('/addresses/{id}', [AddressController::class, 'update']);
    Route::delete('/addresses/{id}', [AddressController::class, 'destroy']);
    Route::post('/addresses/{id}/default', [AddressController::class, 'setDefault']);

    // Customer account
    Route::post('/customer/profile', [CustomerAccountController::class, 'updateProfile']);
    Route::post('/customer/password', [CustomerAccountController::class, 'updatePassword']);

    // Customer order history, cancellation and returns
    Route::get('/customer/orders', [CustomerOrderController::class, 'index']);
    Route::get('/customer/orders/{oid}', [CustomerOrderController::class, 'show']);
    Route::post('/customer/orders/{oid}/cancel', [CustomerOrderController::class, 'cancel']);
    Route::post('/customer/orders/{oid}/return', [CustomerOrderController::class, 'requestReturn']);

    // Wishlist
    Route::get('/wishlist', [WishlistController::class, 'index']);
    Route::post('/wishlist', [WishlistController::class, 'store']);
    Route::delete('/wishlist/{productId}', [WishlistController::class, 'destroy']);

    // Persisted cart
    Route::get('/cart', [CartController::class, 'index']);
    Route::put('/cart', [CartController::class, 'sync']);
    Route::delete('/cart', [CartController::class, 'clear']);

    // Auth API
    Route::post('/customer/register', [AuthController::class, 'apiCustomerRegister'])->middleware('throttle:public-write');
    Route::post('/customer/login', [AuthController::class, 'apiCustomerLogin'])->middleware('throttle:public-write');
    Route::post('/customer/forgot-password', [AuthController::class, 'apiForgotPassword'])->middleware('throttle:public-write');
    Route::post('/customer/reset-password', [AuthController::class, 'apiResetPassword'])->middleware('throttle:public-write');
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
    Route::get('/brands', [AdminPageController::class, 'brands']);
    Route::get('/blog/posts', [AdminPageController::class, 'blogPosts']);
    Route::get('/blog/posts/new', [AdminPageController::class, 'blogPostForm']);
    Route::get('/blog/posts/edit', [AdminPageController::class, 'blogPostForm']);
    Route::get('/blog/categories', [AdminPageController::class, 'blogCategories']);
    Route::get('/faq-categories', [AdminPageController::class, 'faqCategories']);
    Route::get('/faqs', [AdminPageController::class, 'faqs']);
    Route::get('/testimonials', [AdminPageController::class, 'testimonials']);
    Route::get('/newsletter', [AdminPageController::class, 'newsletter']);
    Route::get('/simple-sliders', [AdminPageController::class, 'simpleSliders']);
    Route::get('/flash-sales', [AdminPageController::class, 'flashSales']);
    Route::get('/product-labels', [AdminPageController::class, 'productLabels']);
    Route::get('/order-returns', [AdminPageController::class, 'orderReturns']);
    Route::get('/shipments', [AdminPageController::class, 'shipments']);
    Route::get('/invoices', [AdminPageController::class, 'invoices']);
    Route::get('/invoices/new', [AdminPageController::class, 'invoiceForm']);
    Route::get('/invoices/edit', [AdminPageController::class, 'invoiceForm']);
    Route::get('/pages', [AdminPageController::class, 'pagesManager']);
    Route::get('/pages/new', [AdminPageController::class, 'pageForm']);
    Route::get('/pages/edit', [AdminPageController::class, 'pageForm']);
    Route::get('/countries', [AdminPageController::class, 'countries']);
    Route::get('/states', [AdminPageController::class, 'states']);
    Route::get('/cities', [AdminPageController::class, 'cities']);
    Route::get('/media', [AdminPageController::class, 'media']);
    Route::get('/menus', [AdminPageController::class, 'menus']);
    Route::get('/ads', [AdminPageController::class, 'ads']);
    Route::get('/discounts', [AdminPageController::class, 'discounts']);
    Route::get('/payment-transactions', [AdminPageController::class, 'paymentTransactions']);
    Route::get('/transactions', [AdminPageController::class, 'transactions']);
    Route::get('/custom-fields', [AdminPageController::class, 'customFields']);
    Route::get('/widgets', [AdminPageController::class, 'widgets']);
    Route::get('/reports', [AdminPageController::class, 'reports']);
    Route::get('/attributes', [AdminPageController::class, 'attributes']);
    Route::get('/collections', [AdminPageController::class, 'collections']);
    Route::get('/languages', [AdminPageController::class, 'languages']);
    Route::get('/settings', [AdminPageController::class, 'settings']);
    Route::get('/admins', [AdminPageController::class, 'admins']);
    Route::get('/admins/profile', [AdminPageController::class, 'adminProfile']);
    Route::get('/blog/tags', [AdminPageController::class, 'blogTags']);
    Route::get('/incomplete-orders', [AdminPageController::class, 'incompleteOrders']);
    Route::get('/customers', [AdminPageController::class, 'customers']);
    Route::get('/contacts', [AdminPageController::class, 'contacts']);
    Route::get('/contacts/custom-fields', [AdminPageController::class, 'contactsCustomFields']);
    Route::get('/spec-groups', [AdminPageController::class, 'specGroups']);
    Route::get('/spec-attributes', [AdminPageController::class, 'specAttributes']);
    Route::get('/spec-tables', [AdminPageController::class, 'specTables']);
    Route::get('/product-options', [AdminPageController::class, 'productOptions']);
    Route::get('/product-prices', [AdminPageController::class, 'productPrices']);
    Route::get('/product-inventory', [AdminPageController::class, 'productInventory']);
    Route::get('/product-tags', [AdminPageController::class, 'productTags']);
    Route::get('/live-chat', [AdminPageController::class, 'liveChat']);
    Route::get('/steadfasts', [AdminPageController::class, 'steadfasts']);
    Route::get('/shipping/steadfast', fn () => redirect('/admin/steadfasts'));
    Route::get('/sms/gateways', [AdminPageController::class, 'smsGateways']);
    Route::get('/sms/logs', [AdminPageController::class, 'smsLogs']);
    Route::get('/theme/all', [AdminPageController::class, 'themes']);
    Route::get('/theme/custom-css', [AdminPageController::class, 'customCss']);
    Route::get('/theme/custom-js', [AdminPageController::class, 'customJs']);
    Route::get('/theme/custom-html', [AdminPageController::class, 'customHtml']);
    Route::get('/theme/robots-txt', [AdminPageController::class, 'robotsTxt']);
    Route::get('/theme/options', [AdminPageController::class, 'themeOptions']);
    Route::get('/barcode-generator', [AdminPageController::class, 'barcodeGenerator']);
    Route::get('/barcode-generator/templates', [AdminPageController::class, 'barcodeTemplates']);
    Route::get('/tools/qr-barcode-generator', [AdminPageController::class, 'qrBarcodeGenerator']);
    Route::get('/tools/data-synchronize', [AdminPageController::class, 'toolsDataSync']);
    Route::get('/whatsapp-floating-button', [AdminPageController::class, 'whatsappButton']);
    Route::get('/locations/bulk-import', [AdminPageController::class, 'locationImport']);
    Route::get('/locations/export', [AdminPageController::class, 'locationExport']);
    Route::get('/payments/methods', [AdminPageController::class, 'paymentMethods']);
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

        // Product Options
        Route::get('/product-options', [AdminController::class, 'productOptions']);
        Route::post('/product-options/store', [AdminController::class, 'storeProductOption']);
        Route::post('/product-options/{id}', [AdminController::class, 'updateProductOption']);
        Route::delete('/product-options/{id}', [AdminController::class, 'deleteProductOption']);

        // Product Prices
        Route::get('/product-prices', [AdminController::class, 'productPrices']);

        // Product Inventory
        Route::get('/product-inventory', [AdminController::class, 'productInventory']);
        Route::post('/product-inventory/{id}', [AdminController::class, 'updateInventory']);

        // Product Tags
        Route::get('/product-tags', [AdminController::class, 'productTags']);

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
        Route::post('/orders-filtered', [AdminController::class, 'ordersFiltered']);
        Route::post('/orders/{id}', [AdminController::class, 'updateOrder']);
        Route::post('/orders/{id}/status', [AdminController::class, 'updateOrderStatus']);

        Route::get('/coupons', [AdminController::class, 'coupons']);
        Route::post('/coupons', [AdminController::class, 'storeCoupon']);
        Route::post('/coupons/{code}', [AdminController::class, 'updateCoupon']);
        Route::delete('/coupons/{code}', [AdminController::class, 'deleteCoupon']);

        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users/{id}', [AdminController::class, 'updateUser']);
        Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);

        Route::get('/reviews', [AdminController::class, 'reviews']);
        Route::post('/reviews/{id}', [AdminController::class, 'updateReview']);
        Route::post('/reviews/{id}/status', [AdminController::class, 'updateReviewStatus']);
        Route::delete('/reviews/{id}', [AdminController::class, 'deleteReview']);

        Route::get('/contact', [AdminController::class, 'contact']);
        Route::post('/contact/{id}', [AdminController::class, 'updateContact']);

        Route::get('/contacts', [AdminController::class, 'contacts']);
        Route::post('/contacts/{id}/read', [AdminController::class, 'markContactRead']);
        Route::delete('/contacts/{id}', [AdminController::class, 'deleteContact']);

        Route::get('/contacts/custom-fields', [AdminController::class, 'customFields']);
        Route::post('/contacts/custom-fields', [AdminController::class, 'storeCustomField']);
        Route::post('/contacts/custom-fields/{id}', [AdminController::class, 'updateCustomField']);
        Route::delete('/contacts/custom-fields/{id}', [AdminController::class, 'deleteCustomField']);

        Route::get('/settings', [AdminController::class, 'settings']);
        Route::post('/settings', [AdminController::class, 'updateSettings']);

        Route::get('/admins', [AdminController::class, 'admins']);

        // Brands
        Route::get('/brands', [AdminController::class, 'brands']);
        Route::post('/brands', [AdminController::class, 'storeBrand']);
        Route::post('/brands/{id}', [AdminController::class, 'updateBrand']);
        Route::delete('/brands/{id}', [AdminController::class, 'deleteBrand']);

        // Blog
        Route::get('/blog/posts', [AdminController::class, 'blogPosts']);
        Route::post('/blog/posts', [AdminController::class, 'storeBlogPost']);
        Route::post('/blog/posts/{id}', [AdminController::class, 'updateBlogPost']);
        Route::delete('/blog/posts/{id}', [AdminController::class, 'deleteBlogPost']);
        Route::get('/blog/categories', [AdminController::class, 'blogCategories']);
        Route::post('/blog/categories', [AdminController::class, 'storeBlogCategory']);
        Route::post('/blog/categories/{id}', [AdminController::class, 'updateBlogCategory']);
        Route::delete('/blog/categories/{id}', [AdminController::class, 'deleteBlogCategory']);
        Route::get('/blog/tags', [AdminController::class, 'blogTags']);
        Route::post('/blog/tags', [AdminController::class, 'storeBlogTag']);
        Route::delete('/blog/tags/{id}', [AdminController::class, 'deleteBlogTag']);

        // FAQs
        Route::get('/faq-categories', [AdminController::class, 'faqCategories']);
        Route::post('/faq-categories', [AdminController::class, 'storeFaqCategory']);
        Route::post('/faq-categories/{id}', [AdminController::class, 'updateFaqCategory']);
        Route::delete('/faq-categories/{id}', [AdminController::class, 'deleteFaqCategory']);
        Route::get('/faqs', [AdminController::class, 'faqs']);
        Route::post('/faqs', [AdminController::class, 'storeFaq']);
        Route::post('/faqs/{id}', [AdminController::class, 'updateFaq']);
        Route::delete('/faqs/{id}', [AdminController::class, 'deleteFaq']);

        // Testimonials
        Route::get('/testimonials', [AdminController::class, 'testimonials']);
        Route::post('/testimonials', [AdminController::class, 'storeTestimonial']);
        Route::post('/testimonials/{id}', [AdminController::class, 'updateTestimonial']);
        Route::delete('/testimonials/{id}', [AdminController::class, 'deleteTestimonial']);

        // Newsletter
        Route::get('/newsletter', [AdminController::class, 'newsletterSubscribers']);
        Route::delete('/newsletter/{id}', [AdminController::class, 'deleteSubscriber']);

        // Flash Sales
        Route::get('/flash-sales', [AdminController::class, 'flashSales']);
        Route::post('/flash-sales', [AdminController::class, 'storeFlashSale']);
        Route::post('/flash-sales/{id}', [AdminController::class, 'updateFlashSale']);
        Route::delete('/flash-sales/{id}', [AdminController::class, 'deleteFlashSale']);

        // Product Labels
        Route::get('/product-labels', [AdminController::class, 'productLabels']);
        Route::post('/product-labels', [AdminController::class, 'storeProductLabel']);
        Route::post('/product-labels/{id}', [AdminController::class, 'updateProductLabel']);
        Route::delete('/product-labels/{id}', [AdminController::class, 'deleteProductLabel']);

        // Order Returns
        Route::get('/order-returns', [AdminController::class, 'orderReturns']);
        Route::post('/order-returns', [AdminController::class, 'storeOrderReturn']);
        Route::post('/order-returns/{id}', [AdminController::class, 'updateOrderReturn']);
        Route::delete('/order-returns/{id}', [AdminController::class, 'deleteOrderReturn']);

        // Shipments
        Route::get('/shipments', [AdminController::class, 'shipments']);
        Route::post('/shipments', [AdminController::class, 'storeShipment']);
        Route::post('/shipments/{id}', [AdminController::class, 'updateShipment']);
        Route::delete('/shipments/{id}', [AdminController::class, 'deleteShipment']);

        // Invoices
        Route::get('/invoices', [AdminController::class, 'invoices']);
        Route::post('/invoices', [AdminController::class, 'storeInvoice']);
        Route::post('/invoices/{id}', [AdminController::class, 'updateInvoice']);
        Route::delete('/invoices/{id}', [AdminController::class, 'deleteInvoice']);

        // Pages
        Route::get('/pages', [AdminController::class, 'pages']);
        Route::post('/pages', [AdminController::class, 'storePage']);
        Route::post('/pages/{id}', [AdminController::class, 'updatePage']);
        Route::delete('/pages/{id}', [AdminController::class, 'deletePage']);

        // Locations
        Route::get('/countries', [AdminController::class, 'countries']);
        Route::post('/countries', [AdminController::class, 'storeCountry']);
        Route::post('/countries/{id}', [AdminController::class, 'updateCountry']);
        Route::delete('/countries/{id}', [AdminController::class, 'deleteCountry']);
        Route::get('/states', [AdminController::class, 'states']);
        Route::post('/states', [AdminController::class, 'storeState']);
        Route::post('/states/{id}', [AdminController::class, 'updateState']);
        Route::delete('/states/{id}', [AdminController::class, 'deleteState']);
        Route::get('/cities', [AdminController::class, 'cities']);
        Route::post('/cities', [AdminController::class, 'storeCity']);
        Route::post('/cities/{id}', [AdminController::class, 'updateCity']);
        Route::delete('/cities/{id}', [AdminController::class, 'deleteCity']);

        // Media
        Route::get('/media', [AdminController::class, 'media']);
        Route::post('/media', [AdminController::class, 'storeMedia']);
        Route::delete('/media/{id}', [AdminController::class, 'deleteMedia']);

        // Menus
        Route::get('/menus', [AdminController::class, 'menus']);
        Route::post('/menus', [AdminController::class, 'storeMenu']);
        Route::post('/menus/{id}', [AdminController::class, 'updateMenu']);
        Route::delete('/menus/{id}', [AdminController::class, 'deleteMenu']);
        Route::post('/menus/{id}/items', [AdminController::class, 'storeMenuItem']);
        Route::delete('/menu-items/{id}', [AdminController::class, 'deleteMenuItem']);

        // Ads
        Route::get('/ads', [AdminController::class, 'ads']);
        Route::post('/ads', [AdminController::class, 'storeAd']);
        Route::post('/ads/{id}', [AdminController::class, 'updateAd']);
        Route::delete('/ads/{id}', [AdminController::class, 'deleteAd']);

        // Discounts
        Route::get('/discounts', [AdminController::class, 'discounts']);
        Route::post('/discounts', [AdminController::class, 'storeDiscount']);
        Route::post('/discounts/{id}', [AdminController::class, 'updateDiscount']);
        Route::delete('/discounts/{id}', [AdminController::class, 'deleteDiscount']);

        // Payment Transactions
        Route::get('/payment-transactions', [AdminController::class, 'paymentTransactions']);

        // Custom Fields
        Route::get('/custom-fields', [AdminController::class, 'customFields']);
        Route::post('/custom-fields', [AdminController::class, 'storeCustomField']);
        Route::post('/custom-fields/{id}', [AdminController::class, 'updateCustomField']);
        Route::delete('/custom-fields/{id}', [AdminController::class, 'deleteCustomField']);

        // Widgets
        Route::get('/widgets', [AdminController::class, 'widgets']);
        Route::post('/widgets', [AdminController::class, 'storeWidget']);
        Route::post('/widgets/{id}', [AdminController::class, 'updateWidget']);
        Route::delete('/widgets/{id}', [AdminController::class, 'deleteWidget']);

        // Reports
        Route::get('/reports', [AdminController::class, 'reports']);

        // Attributes
        Route::get('/attributes', [AdminController::class, 'attributes']);
        Route::post('/attributes', [AdminController::class, 'storeAttribute']);
        Route::post('/attributes/{id}', [AdminController::class, 'updateAttribute']);
        Route::delete('/attributes/{id}', [AdminController::class, 'deleteAttribute']);

        // Spec Groups
        Route::get('/spec-groups', [AdminController::class, 'specGroups']);
        Route::post('/spec-groups/store', [AdminController::class, 'storeSpecGroup']);
        Route::post('/spec-groups/{id}', [AdminController::class, 'updateSpecGroup']);
        Route::delete('/spec-groups/{id}', [AdminController::class, 'deleteSpecGroup']);

        // Spec Attributes
        Route::get('/spec-attributes', [AdminController::class, 'specAttributes']);
        Route::post('/spec-attributes/store', [AdminController::class, 'storeSpecAttribute']);
        Route::post('/spec-attributes/{id}', [AdminController::class, 'updateSpecAttribute']);
        Route::delete('/spec-attributes/{id}', [AdminController::class, 'deleteSpecAttribute']);

        // Collections
        Route::get('/collections', [AdminController::class, 'collections']);
        Route::post('/collections', [AdminController::class, 'storeCollection']);
        Route::post('/collections/{id}', [AdminController::class, 'updateCollection']);
        Route::delete('/collections/{id}', [AdminController::class, 'deleteCollection']);

        // Languages
        Route::get('/languages', [AdminController::class, 'languages']);
        Route::post('/languages', [AdminController::class, 'storeLanguage']);
        Route::post('/languages/{id}', [AdminController::class, 'updateLanguage']);
        Route::delete('/languages/{id}', [AdminController::class, 'deleteLanguage']);

        // Settings
        Route::post('/settings', [AdminController::class, 'updateSettings']);

        // Live Chats
        Route::get('/live-chats', [AdminController::class, 'liveChats']);
        Route::post('/live-chats/{id}/messages', [AdminController::class, 'liveChatMessages']);
        Route::post('/live-chats/{id}/reply', [AdminController::class, 'sendLiveChatReply']);

        // Steadfasts
        Route::get('/steadfasts', [AdminController::class, 'steadfasts']);
        Route::post('/steadfasts/store', [AdminController::class, 'storeSteadfast']);
        Route::post('/steadfasts/{id}', [AdminController::class, 'updateSteadfast']);
        Route::delete('/steadfasts/{id}', [AdminController::class, 'deleteSteadfast']);

        // SMS Gateways
        Route::get('/sms-gateways', [AdminController::class, 'smsGateways']);
        Route::post('/sms-gateways/store', [AdminController::class, 'storeSmsGateway']);
        Route::post('/sms-gateways/{id}', [AdminController::class, 'updateSmsGateway']);
        Route::delete('/sms-gateways/{id}', [AdminController::class, 'deleteSmsGateway']);

        // SMS Logs
        Route::get('/sms-logs', [AdminController::class, 'smsLogs']);

        // Themes
        Route::get('/themes', [AdminController::class, 'themes']);
        Route::post('/themes/{id}/activate', [AdminController::class, 'activateTheme']);
        Route::delete('/themes/{id}', [AdminController::class, 'deleteTheme']);

        // Barcode Templates
        Route::get('/barcode-templates', [AdminController::class, 'barcodeTemplates']);
        Route::post('/barcode-templates/store', [AdminController::class, 'storeBarcodeTemplate']);
        Route::post('/barcode-templates/{id}', [AdminController::class, 'updateBarcodeTemplate']);
        Route::delete('/barcode-templates/{id}', [AdminController::class, 'deleteBarcodeTemplate']);

        // Payment Methods
        Route::get('/payment-methods', [AdminController::class, 'paymentMethods']);
        Route::post('/payment-methods/store', [AdminController::class, 'storePaymentMethod']);
        Route::post('/payment-methods/{id}', [AdminController::class, 'updatePaymentMethod']);
        Route::delete('/payment-methods/{id}', [AdminController::class, 'deletePaymentMethod']);

        // Incomplete Orders
        Route::get('/incomplete-orders', [AdminController::class, 'incompleteOrders']);

        // Admin Profile
        Route::get('/admins/profile', [AdminController::class, 'adminProfile']);
        Route::post('/admins/profile', [AdminController::class, 'updateAdminProfile']);
        Route::post('/admins/password', [AdminController::class, 'updateAdminPassword']);
        Route::post('/admins', [AdminController::class, 'storeAdmin']);
        Route::post('/admins/{id}', [AdminController::class, 'updateAdmin']);
        Route::delete('/admins/{id}', [AdminController::class, 'deleteAdmin']);

        // System
        Route::post('/system/cache', [AdminController::class, 'clearCache']);
        Route::get('/system/logs', [AdminController::class, 'systemLogs']);

        // Tools
        Route::post('/tools/sync', [AdminController::class, 'toolsSync']);

        // Locations Import
        Route::post('/locations/import', [AdminController::class, 'importLocations']);
    });
});
