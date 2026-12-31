<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Customer;
use App\Http\Controllers\Public as PublicSite;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/
Route::get('/', PublicSite\HomeController::class)->name('home');
Route::get('/products', [PublicSite\ProductController::class, 'index'])->name('products.index');
Route::get('/products/category/{category:slug}', [PublicSite\ProductController::class, 'category'])->name('products.category');
Route::get('/products/{product:slug}', [PublicSite\ProductController::class, 'show'])->name('products.show');
Route::get('/about', [PublicSite\PageController::class, 'about'])->name('about');
Route::get('/services', [PublicSite\PageController::class, 'services'])->name('services');
Route::get('/contact', [PublicSite\ContactController::class, 'index'])->name('contact');
Route::post('/contact', [PublicSite\ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::get('/faq', [PublicSite\FaqController::class, 'index'])->name('faq');
Route::get('/blog', [PublicSite\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/category/{category:slug}', [PublicSite\BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/tag/{tag:slug}', [PublicSite\BlogController::class, 'tag'])->name('blog.tag');
Route::get('/blog/{post:slug}', [PublicSite\BlogController::class, 'show'])->name('blog.show');
Route::get('/p/{page:slug}', [PublicSite\PageController::class, 'show'])->name('pages.show');
Route::get('/support', [PublicSite\SupportController::class, 'index'])->name('support.index');
Route::get('/support/kb/{article:slug}', [PublicSite\SupportController::class, 'article'])->name('support.article');
Route::get('/feedback', [PublicSite\FeedbackController::class, 'create'])->name('feedback.create');
Route::post('/feedback', [PublicSite\FeedbackController::class, 'store'])->middleware('throttle:5,1')->name('feedback.store');
Route::get('/feedback/thanks/{code}', [PublicSite\FeedbackController::class, 'thanks'])->name('feedback.thanks');
Route::get('/on-site-service', [PublicSite\ServiceRequestController::class, 'create'])->name('service-requests.create');
Route::post('/on-site-service', [PublicSite\ServiceRequestController::class, 'store'])->middleware('throttle:5,1')->name('service-requests.store');
Route::get('/on-site-service/thanks/{code}', [PublicSite\ServiceRequestController::class, 'thanks'])->name('service-requests.thanks');
Route::get('/track', [PublicSite\TrackController::class, 'index'])->name('track.index');
Route::post('/track', [PublicSite\TrackController::class, 'lookup'])->middleware('throttle:5,1')->name('track.lookup');
Route::get('/sitemap.xml', PublicSite\SitemapController::class)->name('sitemap');
Route::get('/robots.txt', [PublicSite\SitemapController::class, 'robots'])->name('robots');

/*
|--------------------------------------------------------------------------
| Cart & checkout
|--------------------------------------------------------------------------
*/
Route::get('/cart', [PublicSite\CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{product:slug}', [PublicSite\CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/items/{item}', [PublicSite\CartController::class, 'update'])->middleware('throttle:60,1')->name('cart.update');
Route::delete('/cart/items/{item}', [PublicSite\CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/discount', [PublicSite\CartController::class, 'applyDiscount'])->middleware('throttle:10,1')->name('cart.discount');
Route::delete('/cart/discount', [PublicSite\CartController::class, 'removeDiscount'])->name('cart.discount.remove');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/checkout', [PublicSite\CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [PublicSite\CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/checkout/thanks/{order}', [PublicSite\CheckoutController::class, 'thanks'])->name('checkout.thanks');
    Route::post('/checkout/pay/{order}', [PublicSite\CheckoutController::class, 'pay'])->middleware('throttle:10,1')->name('checkout.pay');
});
Route::get('/payments/callback/{gateway}/{order}', [PublicSite\PaymentController::class, 'callback'])->middleware('throttle:30,1')->name('payments.callback');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [Auth\LoginController::class, 'show'])->name('login');
    Route::post('/login', [Auth\LoginController::class, 'login'])->middleware('throttle:20,1')->name('login.attempt');
    Route::get('/register', [Auth\RegisterController::class, 'show'])->name('register');
    Route::post('/register', [Auth\RegisterController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::get('/forgot-password', [Auth\PasswordResetLinkController::class, 'show'])->name('password.request');
    Route::post('/forgot-password', [Auth\PasswordResetLinkController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [Auth\NewPasswordController::class, 'show'])->name('password.reset');
    Route::post('/reset-password', [Auth\NewPasswordController::class, 'reset'])->middleware('throttle:5,1')->name('password.store');
    Route::get('/two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'verify'])->middleware('throttle:10,1')->name('two-factor.verify');
});
Route::post('/logout', [Auth\LoginController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Customer dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', [Customer\DashboardController::class, 'index'])->name('index');

    Route::get('/profile', [Customer\AccountController::class, 'edit'])->name('profile');
    Route::put('/profile', [Customer\AccountController::class, 'update'])->name('profile.update');
    Route::put('/password', [Customer\AccountController::class, 'updatePassword'])->name('password.update');
    Route::post('/addresses', [Customer\AccountController::class, 'storeAddress'])->name('addresses.store');
    Route::delete('/addresses/{id}', [Customer\AccountController::class, 'deleteAddress'])->name('addresses.delete');

    Route::get('/orders', [Customer\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Customer\OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/return', [Customer\OrderController::class, 'storeReturn'])->middleware('throttle:10,1')->name('orders.return');
    Route::get('/invoices', [Customer\OrderController::class, 'invoices'])->name('invoices');

    Route::get('/licenses', [Customer\LicenseController::class, 'index'])->name('licenses');
    Route::post('/licenses/{license}/devices/{activation}/deactivate', [Customer\LicenseController::class, 'deactivate'])->name('licenses.deactivate');
    Route::get('/subscriptions', [Customer\LicenseController::class, 'subscriptions'])->name('subscriptions');

    Route::get('/downloads', [Customer\DownloadController::class, 'index'])->name('downloads');
    Route::get('/downloads/{version}/file', [Customer\DownloadController::class, 'download'])->middleware('throttle:30,1')->name('downloads.download');

    Route::get('/tickets', [Customer\TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [Customer\TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [Customer\TicketController::class, 'store'])->middleware('throttle:10,1')->name('tickets.store');
    Route::get('/tickets/{ticket}', [Customer\TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/attachments/{message}/{index}', [Customer\TicketController::class, 'downloadAttachment'])->middleware('throttle:60,1')->name('tickets.attachment');
    Route::post('/tickets/{ticket}/reply', [Customer\TicketController::class, 'reply'])->middleware('throttle:20,1')->name('tickets.reply');

    Route::get('/service-requests', [Customer\WishlistController::class, 'serviceRequests'])->name('service-requests');
    Route::get('/wishlist', [Customer\WishlistController::class, 'index'])->name('wishlist');
    Route::post('/wishlist/{product:slug}', [Customer\WishlistController::class, 'toggle'])->name('wishlist.toggle');

    Route::get('/notifications', [Customer\DashboardController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/{id}/read', [Customer\DashboardController::class, 'readNotification'])->name('notifications.read');
    Route::post('/notifications/read-all', [Customer\DashboardController::class, 'readAllNotifications'])->name('notifications.read-all');
});

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'permission:admin.access', 'admin.2fa'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Products
    Route::get('/products', [Admin\ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [Admin\ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [Admin\ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product:id}/edit', [Admin\ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product:id}', [Admin\ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product:id}', [Admin\ProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/products/{id}/restore', [Admin\ProductController::class, 'restore'])->name('products.restore');
    Route::post('/products/{product:id}/images', [Admin\ProductController::class, 'uploadImage'])->name('products.images.store');
    Route::delete('/products/{product:id}/images/{image}', [Admin\ProductController::class, 'deleteImage'])->name('products.images.delete');
    Route::post('/products/{product:id}/plans', [Admin\ProductController::class, 'storePlan'])->name('products.plans.store');
    Route::delete('/products/{product:id}/plans/{plan}', [Admin\ProductController::class, 'deletePlan'])->name('products.plans.delete');
    Route::post('/products/{product:id}/variants', [Admin\ProductController::class, 'storeVariant'])->name('products.variants.store');
    Route::delete('/products/{product:id}/variants/{variant}', [Admin\ProductController::class, 'deleteVariant'])->name('products.variants.delete');
    Route::post('/products/{product:id}/versions', [Admin\ProductController::class, 'storeVersion'])->name('products.versions.store');
    Route::put('/products/{product:id}/versions/{version}', [Admin\ProductController::class, 'updateVersion'])->name('products.versions.update');
    Route::delete('/products/{product:id}/versions/{version}', [Admin\ProductController::class, 'deleteVersion'])->name('products.versions.delete');
    Route::resource('categories', Admin\ProductCategoryController::class)->except(['show']);

    // Commerce
    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::put('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/mark-paid', [Admin\OrderController::class, 'markPaid'])->name('orders.paid');
    Route::post('/orders/{order}/shipments', [Admin\OrderController::class, 'storeShipment'])->name('orders.shipments.store');
    Route::post('/orders/{order}/refund', [Admin\OrderController::class, 'refund'])->name('orders.refund');
    Route::post('/orders/{order}/payments/{payment}/resolve-duplicate', [Admin\OrderController::class, 'resolveDuplicate'])->name('orders.duplicate.resolve');
    Route::put('/orders/{order}/returns/{returnId}', [Admin\OrderController::class, 'updateReturn'])->name('orders.returns.update');
    Route::get('/invoices', [Admin\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/returns', [Admin\ReturnController::class, 'index'])->name('returns.index');
    Route::put('/returns/{return}', [Admin\ReturnController::class, 'update'])->name('returns.update');
    Route::resource('discounts', Admin\DiscountController::class)->except(['show']);
    Route::get('/inventory', [Admin\InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory/{product}/adjust', [Admin\InventoryController::class, 'adjust'])->name('inventory.adjust');

    // Licenses & subscriptions
    Route::get('/licenses', [Admin\LicenseController::class, 'index'])->name('licenses.index');
    Route::post('/licenses', [Admin\LicenseController::class, 'store'])->name('licenses.store');
    Route::get('/licenses/{license}', [Admin\LicenseController::class, 'show'])->name('licenses.show');
    Route::put('/licenses/{license}', [Admin\LicenseController::class, 'update'])->name('licenses.update');
    Route::post('/licenses/{license}/devices/{activation}/deactivate', [Admin\LicenseController::class, 'deactivateDevice'])->name('licenses.devices.deactivate');
    Route::get('/subscriptions', [Admin\SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::put('/subscriptions/{subscription}', [Admin\SubscriptionController::class, 'update'])->name('subscriptions.update');

    // Users & roles
    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [Admin\UserController::class, 'create'])->name('users.create');
    Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [Admin\UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
    Route::resource('roles', Admin\RoleController::class)->except(['show']);

    // Support
    Route::get('/tickets', [Admin\TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [Admin\TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/attachments/{message}/{index}', [Admin\TicketController::class, 'downloadAttachment'])->name('tickets.attachment');
    Route::post('/tickets/{ticket}/reply', [Admin\TicketController::class, 'reply'])->name('tickets.reply');
    Route::put('/tickets/{ticket}', [Admin\TicketController::class, 'update'])->name('tickets.update');
    Route::resource('ticket-categories', Admin\TicketCategoryController::class)->except(['show']);

    Route::get('/feedback', [Admin\FeedbackController::class, 'index'])->name('feedback.index');
    Route::get('/feedback/{feedback}', [Admin\FeedbackController::class, 'show'])->name('feedback.show');
    Route::put('/feedback/{feedback}', [Admin\FeedbackController::class, 'update'])->name('feedback.update');
    Route::delete('/feedback/{feedback}', [Admin\FeedbackController::class, 'destroy'])->name('feedback.destroy');
    Route::get('/feedback/{feedback}/attachments/{index}', [Admin\FeedbackController::class, 'downloadAttachment'])->name('feedback.attachment');

    Route::get('/messages', [Admin\ContactMessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{message}', [Admin\ContactMessageController::class, 'show'])->name('messages.show');
    Route::put('/messages/{message}', [Admin\ContactMessageController::class, 'update'])->name('messages.update');
    Route::delete('/messages/{message}', [Admin\ContactMessageController::class, 'destroy'])->name('messages.destroy');

    Route::get('/service-requests', [Admin\ServiceRequestController::class, 'index'])->name('service-requests.index');
    Route::get('/service-requests/{serviceRequest}', [Admin\ServiceRequestController::class, 'show'])->name('service-requests.show');
    Route::put('/service-requests/{serviceRequest}', [Admin\ServiceRequestController::class, 'update'])->name('service-requests.update');

    // CMS
    Route::get('/pages', [Admin\PageController::class, 'index'])->name('pages.index');
    Route::get('/pages/create', [Admin\PageController::class, 'create'])->name('pages.create');
    Route::post('/pages', [Admin\PageController::class, 'store'])->name('pages.store');
    Route::get('/pages/{page}/edit', [Admin\PageController::class, 'edit'])->name('pages.edit');
    Route::put('/pages/{page}', [Admin\PageController::class, 'update'])->name('pages.update');
    Route::delete('/pages/{page}', [Admin\PageController::class, 'destroy'])->name('pages.destroy');
    Route::get('/pages/{page}/preview', [Admin\PageController::class, 'preview'])->name('pages.preview');
    Route::post('/pages/{page}/sections', [Admin\PageController::class, 'addSection'])->name('pages.sections.store');
    Route::put('/pages/{page}/sections/{section}', [Admin\PageController::class, 'updateSection'])->name('pages.sections.update');
    Route::post('/pages/{page}/sections/{section}/toggle', [Admin\PageController::class, 'toggleSection'])->name('pages.sections.toggle');
    Route::post('/pages/{page}/sections/{section}/reorder/{direction}', [Admin\PageController::class, 'reorderSection'])->name('pages.sections.reorder');
    Route::delete('/pages/{page}/sections/{section}', [Admin\PageController::class, 'deleteSection'])->name('pages.sections.delete');
    Route::post('/pages/{page}/revisions', [Admin\PageController::class, 'saveRevision'])->name('pages.revisions.store');
    Route::post('/pages/{page}/revisions/{revision}/restore', [Admin\PageController::class, 'restoreRevision'])->name('pages.revisions.restore');

    Route::get('/menus', [Admin\MenuController::class, 'index'])->name('menus.index');
    Route::get('/menus/{menu}/edit', [Admin\MenuController::class, 'edit'])->name('menus.edit');
    Route::put('/menus/{menu}', [Admin\MenuController::class, 'update'])->name('menus.update');
    Route::post('/menus/{menu}/items', [Admin\MenuController::class, 'storeItem'])->name('menus.items.store');
    Route::put('/menus/{menu}/items/{item}', [Admin\MenuController::class, 'updateItem'])->name('menus.items.update');
    Route::delete('/menus/{menu}/items/{item}', [Admin\MenuController::class, 'deleteItem'])->name('menus.items.delete');

    Route::resource('banners', Admin\BannerController::class)->except(['show']);
    Route::resource('testimonials', Admin\TestimonialController::class)->except(['show']);
    Route::resource('faqs', Admin\FaqController::class)->except(['show']);
    Route::resource('faq-categories', Admin\FaqCategoryController::class)->except(['show']);
    Route::resource('blog-posts', Admin\BlogPostController::class)->except(['show']);
    Route::resource('blog-categories', Admin\BlogCategoryController::class)->except(['show']);
    Route::resource('kb-articles', Admin\KbArticleController::class)->except(['show']);
    Route::resource('kb-categories', Admin\KbCategoryController::class)->except(['show']);

    Route::get('/media', [Admin\MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [Admin\MediaController::class, 'store'])->name('media.store');
    Route::put('/media/{medium}', [Admin\MediaController::class, 'update'])->name('media.update');
    Route::delete('/media/{medium}', [Admin\MediaController::class, 'destroy'])->name('media.destroy');

    // Settings & logs
    Route::get('/settings', [Admin\SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    Route::get('/api-tokens', [Admin\ApiTokenController::class, 'index'])->name('api-tokens.index');
    Route::post('/api-tokens', [Admin\ApiTokenController::class, 'store'])->name('api-tokens.store');
    Route::post('/api-tokens/{token}/revoke', [Admin\ApiTokenController::class, 'revoke'])->name('api-tokens.revoke');
    Route::get('/audit', [Admin\AuditLogController::class, 'index'])->name('audit.index');

    // Administrator two-factor authentication (TOTP)
    Route::get('/security', [Admin\SecurityController::class, 'show'])->name('security.show');
    Route::post('/security/start', [Admin\SecurityController::class, 'start'])->middleware('throttle:10,1')->name('security.start');
    Route::post('/security/confirm', [Admin\SecurityController::class, 'confirm'])->middleware('throttle:10,1')->name('security.confirm');
    Route::post('/security/disable', [Admin\SecurityController::class, 'disable'])->middleware('throttle:5,1')->name('security.disable');
});
