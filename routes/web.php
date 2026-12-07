<?php

use App\Http\Controllers\Admin\AdminGalleryController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\MerchandiseController as AdminMerchandiseController;
use App\Http\Controllers\Admin\MerchandiseOrderController as AdminMerchandiseOrderController;
use App\Http\Controllers\Admin\NotificationSettingsController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\MerchandiseController;
use App\Http\Controllers\MerchandiseOrderController;
use App\Http\Controllers\PaymentStatusController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EventController::class, 'index'])->name('home');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/events', [EventController::class, 'list'])->name('events.list');
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/gallery', [EventController::class, 'galleryPage'])->name('events.gallery');
Route::get('/contact', [EventController::class, 'contactPage'])->name('contact');
Route::get('/about', [EventController::class, 'aboutPage'])->name('about');
Route::get('/terms', [LegalController::class, 'terms'])->name('terms');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('privacy');
Route::get('/merchandise', [MerchandiseController::class, 'index'])->name('merchandise.index');
Route::get('/merchandise/{merchandise}', [MerchandiseController::class, 'show'])->name('merchandise.show');

Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

Route::post('/events/{event}/bookings', [BookingController::class, 'store'])
    ->middleware('throttle:mpesa-stk')
    ->name('bookings.store');
Route::post('/merchandise/{merchandise}/orders', [MerchandiseOrderController::class, 'store'])
    ->middleware('throttle:mpesa-stk')
    ->name('merchandise.orders.store');
Route::get('/payments/{mpesaTransaction}', PaymentStatusController::class)
    ->middleware('throttle:mpesa-status')
    ->name('payments.status');
Route::post('/events/{event}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])
    ->middleware('signed:relative')
    ->name('bookings.cancel');
Route::get('/bookings/{booking}/pass', [BookingController::class, 'downloadPass'])
    ->middleware('signed:relative')
    ->name('bookings.pass');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Admin event management
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('events', AdminEventController::class);
        Route::post('events/{event}/publish-gallery', [AdminEventController::class, 'publishGallery'])->name('events.publish-gallery');
        Route::post('events/{event}/unpublish-gallery', [AdminEventController::class, 'unpublishGallery'])->name('events.unpublish-gallery');

        // Admin event bookings & customer follow-up
        Route::resource('bookings', AdminBookingController::class)->only(['index', 'show']);
        Route::patch('bookings/{booking}/follow-up', [AdminBookingController::class, 'updateFollowUp'])->name('bookings.follow-up');

        // Notification email recipients
        Route::get('notifications', [NotificationSettingsController::class, 'edit'])->name('notifications.edit');
        Route::put('notifications', [NotificationSettingsController::class, 'update'])->name('notifications.update');
        Route::post('notifications/test', [NotificationSettingsController::class, 'sendTest'])
            ->middleware('throttle:5,1')
            ->name('notifications.test');

        // Admin merchandise management
        Route::resource('merchandise', AdminMerchandiseController::class);

        // Admin merchandise order tracking
        Route::resource('orders', AdminMerchandiseOrderController::class)->only(['index', 'show']);

        // Admin gallery management
        Route::get('gallery', [AdminGalleryController::class, 'index'])->name('gallery.index');
        Route::post('gallery', [AdminGalleryController::class, 'store'])->name('gallery.store');
        Route::post('gallery/{media}', [AdminGalleryController::class, 'update'])->name('gallery.update');
        Route::delete('gallery/{media}', [AdminGalleryController::class, 'destroy'])->name('gallery.destroy');
        Route::post('gallery/{media}/toggle-featured', [AdminGalleryController::class, 'toggleFeatured'])->name('gallery.toggle-featured');

        // Admin review management
        Route::get('reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::post('reviews/{review}/approve', [AdminReviewController::class, 'approve'])->name('reviews.approve');
        Route::post('reviews/{review}/unapprove', [AdminReviewController::class, 'unapprove'])->name('reviews.unapprove');
        Route::delete('reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');
    });
});

require __DIR__.'/settings.php';
