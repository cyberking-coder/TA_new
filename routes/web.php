<?php

use App\Http\Controllers\AlertsController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DownloadsController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OpsController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\PaymentSimulatorController;
use App\Http\Controllers\PdfDownloadController;
use App\Http\Controllers\PlaceholderController;
use App\Http\Controllers\PreparationController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StudyController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/health', HealthController::class)->name('health');

// One-time maintenance for hosts without CLI access (InfinityFree). Gated on
// OPS_TOKEN env var; blank the var in production to disable.
Route::get('/ops/status',     [OpsController::class, 'status']);
Route::get('/ops/migrate',    [OpsController::class, 'migrate']);
Route::get('/ops/seed-admin', [OpsController::class, 'seedAdmin']);

Route::get('/notices-and-downloads', [NoticeController::class, 'index'])->name('notices.index');
Route::get('/notices/{slug}', [NoticeController::class, 'show'])->name('notices.show');

Route::get('/important-downloads', [DownloadsController::class, 'index'])->name('downloads.index');

Route::get('/preparation/previous-papers', [PreparationController::class, 'previousPapers'])->name('prep.previous');
Route::get('/preparation/practice-papers', [PreparationController::class, 'practicePapers'])->name('prep.practice');

Route::get('/books/{slug}', [BookController::class, 'show'])->name('books.show');

// Public review submission + moderation thanks page.
// State -> district -> town list for the review form's dropdowns (cached by browsers for a week).
Route::get('/data/india-locations.json', fn () => response()->file(\App\Support\IndiaLocations::path(), [
    'Content-Type' => 'application/json',
    'Cache-Control' => 'public, max-age=604800',
]))->name('data.india-locations');
Route::get('/books/{slug}/review', [ReviewController::class, 'form'])->name('reviews.form');
Route::post('/books/{slug}/review', [ReviewController::class, 'submit'])
    ->middleware('throttle:10,60')
    ->name('reviews.submit');
Route::get('/books/{slug}/review/thanks', [ReviewController::class, 'thanks'])->name('reviews.thanks');

// Checkout + payment (Phase 4)
Route::get('/checkout/confirm', [CheckoutController::class, 'confirm'])->name('checkout.confirm');
Route::get('/checkout/{slug}', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout/{slug}', [CheckoutController::class, 'submit'])->middleware('throttle:20,1')->name('checkout.submit');
Route::get('/payment/return', [PaymentCallbackController::class, 'return'])->name('payment.return');
// PRD: "Never redirect a payment POST using content-page rules."
Route::post('/payment/callback', [PaymentCallbackController::class, 'callback'])
    ->withoutMiddleware(['web'])
    ->middleware(['throttle:60,1'])
    ->name('payment.callback');

// Local simulator — only when payments.provider === 'simulator'.
// The checkout flow POSTs to the simulator with just order_ref/amount/currency
// to mimic a merchant-hosted gateway redirect, so the picker URL MUST accept
// POST as well as GET. The user then posts the picked outcome to the confirm
// URL, which is what actually drives the reconciliation callback.
Route::match(['get', 'post'], '/payment/simulator', [PaymentSimulatorController::class, 'form'])->name('payment.simulator.form');
Route::post('/payment/simulator/confirm', [PaymentSimulatorController::class, 'decide'])->name('payment.simulator.decide');

// Alerts & result registration (Phase 3)
// v2: separate GD + Officer audience pages, mobile-based subscribe/unsubscribe.
Route::get('/alerts/gd',       fn () => app(AlertsController::class)->audienceForm('gd'))->name('alerts.gd');
Route::get('/alerts/officer',  fn () => app(AlertsController::class)->audienceForm('officer'))->name('alerts.officer');
Route::get('/alerts/soldier',  fn () => redirect()->route('alerts.gd'))->name('alerts.soldier'); // legacy alias
Route::post('/alerts/subscribe',   [AlertsController::class, 'subscribeAudience'])->middleware('throttle:10,60')->name('alerts.subscribe');
Route::post('/alerts/unsubscribe', [AlertsController::class, 'unsubscribeAudience'])->middleware('throttle:10,60')->name('alerts.unsubscribe');
Route::get('/alerts/subscribed/{audience}', [AlertsController::class, 'subscribedConfirmation'])->name('alerts.subscribed');

// Result-notification registration (visibility controlled by app_settings.result_notification_enabled).
Route::get('/result/register',  [AlertsController::class, 'resultForm'])->name('result.form');
Route::post('/result/register', [AlertsController::class, 'registerResult'])->middleware('throttle:10,60')->name('result.register');
Route::get('/result/registered', [AlertsController::class, 'resultRegisteredConfirmation'])->name('result.registered');

// Shared OTP endpoints (gated by app_settings.otp_enabled).
Route::post('/alerts/otp/send',   [AlertsController::class, 'sendOtp'])->middleware('throttle:3,60')->name('alerts.otp.send');
Route::post('/alerts/otp/verify', [AlertsController::class, 'verifyOtp'])->middleware('throttle:10,60')->name('alerts.otp.verify');

// Legacy email-token verify kept so old inbox links still work.
Route::get('/alerts/verify/{token}', [AlertsController::class, 'verify'])->name('alerts.verify');

// Study / buyer (Phase 4)
Route::get('/study/login', [StudyController::class, 'loginForm'])->name('study.login');
Route::post('/study/login', [StudyController::class, 'authenticate'])
    ->middleware('throttle:buyer-login')
    ->name('study.authenticate');
Route::post('/study/logout', [StudyController::class, 'logout'])->name('study.logout');
Route::get('/study', [StudyController::class, 'index'])->name('study.index');
Route::get('/study/download/{material}', [StudyController::class, 'download'])
    ->whereNumber('material')
    ->middleware('throttle:30,1')
    ->name('study.download');
Route::get('/study/forgot', [StudyController::class, 'forgotForm'])->name('study.forgot');
Route::post('/study/forgot', [StudyController::class, 'forgotSubmit'])
    ->middleware('throttle:buyer-forgot')
    ->name('study.forgot.submit');
Route::get('/study/reset/{token}', [StudyController::class, 'resetForm'])->name('study.reset.form');
Route::post('/study/reset/{token}', [StudyController::class, 'resetSubmit'])
    ->middleware('throttle:buyer-reset')
    ->name('study.reset.submit');

// Admin-only: open an uploaded PDF (private or public) to check it.
Route::get('/'.config('app.admin_path').'/pdfs/{id}/view', \App\Http\Controllers\AdminPdfViewController::class)
    ->whereNumber('id')->name('admin.pdfs.view');

// Printable delivery labels for the admin Orders screen.
Route::get('/'.config('app.admin_path').'/orders/labels', \App\Http\Controllers\OrderLabelsController::class)
    ->name('admin.orders.labels');

// Old site's review link.
Route::post('/'.config('app.admin_path').'/editor/pdf', [\App\Http\Controllers\EditorPdfController::class, 'store'])
    ->middleware('throttle:30,1')->name('admin.editor.pdf');
Route::get('/'.config('app.admin_path').'/pages/{id}/edit-on-page', [\App\Http\Controllers\VisualEditorController::class, 'show'])
    ->whereNumber('id')->name('admin.pages.visual');
Route::post('/'.config('app.admin_path').'/pages/{id}/edit-on-page', [\App\Http\Controllers\VisualEditorController::class, 'save'])
    ->whereNumber('id')->middleware('throttle:60,1')->name('admin.pages.visual.save');
Route::post('/'.config('app.admin_path').'/pages/{id}/edit-on-page/reset', [\App\Http\Controllers\VisualEditorController::class, 'reset'])
    ->whereNumber('id')->middleware('throttle:60,1')->name('admin.pages.visual.reset');
Route::get('/'.config('app.admin_path').'/books/{id}/edit-on-page', [\App\Http\Controllers\BookVisualEditorController::class, 'show'])
    ->whereNumber('id')->name('admin.books.visual');
Route::post('/'.config('app.admin_path').'/books/{id}/edit-on-page', [\App\Http\Controllers\BookVisualEditorController::class, 'save'])
    ->whereNumber('id')->middleware('throttle:60,1')->name('admin.books.visual.save');
Route::post('/'.config('app.admin_path').'/books/{id}/edit-on-page/reset', [\App\Http\Controllers\BookVisualEditorController::class, 'reset'])
    ->whereNumber('id')->middleware('throttle:60,1')->name('admin.books.visual.reset');
Route::get('/'.config('app.admin_path').'/homepage/edit-on-page', [\App\Http\Controllers\HomeVisualEditorController::class, 'show'])
    ->name('admin.home.visual');
Route::post('/'.config('app.admin_path').'/homepage/edit-on-page', [\App\Http\Controllers\HomeVisualEditorController::class, 'save'])
    ->middleware('throttle:60,1')->name('admin.home.visual.save');
Route::post('/'.config('app.admin_path').'/homepage/edit-on-page/reset', [\App\Http\Controllers\HomeVisualEditorController::class, 'reset'])
    ->middleware('throttle:60,1')->name('admin.home.visual.reset');
Route::redirect('/submit_review', '/books/tac-examination-book/review', 301);

// Static legacy content pages, served from the Pages model.
Route::get('/pages/{slug}', [PagesController::class, 'show'])->name('pages.show');

// Preserve older /policies/{slug} links — redirect into the new /pages/{slug} space.
Route::get('/policies/{slug}', fn (string $slug) => redirect('/pages/'.$slug, 301))->name('policies.show');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/pdfs/{id}', [PdfDownloadController::class, 'publicDownload'])->whereNumber('id')->name('pdfs.public');

Route::get('/robots.txt', function () {
    $env = config('app.env');
    $body = $env === 'production'
        ? "User-agent: *\nAllow: /\nDisallow: /study\nDisallow: /checkout\nDisallow: /payment\nSitemap: ".url('/sitemap.xml')."\n"
        : "User-agent: *\nDisallow: /\n";
    return response($body, 200, ['Content-Type' => 'text/plain']);
});

// Legacy redirects (P0)
Route::redirect('/home', '/', 301);
Route::redirect('/book/5', '/books/tac-examination-book', 301);
Route::redirect('/imp_downloads', '/important-downloads', 301);
Route::redirect('/pib_question_papers', '/preparation/previous-papers', 301);
Route::redirect('/practice_test_papers', '/preparation/practice-papers', 301);
Route::redirect('/login', '/study/login', 301);
Route::get('/buy_now/5', fn () => redirect('/checkout/tac-examination-book', 301));
