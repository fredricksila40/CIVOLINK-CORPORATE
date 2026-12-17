<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ContentRecordController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DomainController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PageAdminController;
use App\Http\Controllers\Admin\PreviewController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RevisionController;
use App\Http\Controllers\Admin\StatusController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CIVOLINK Corporate Website — Routes
|--------------------------------------------------------------------------
| Clean extensionless routes per CORPORATE_WEBSITE_TARGET_ARCHITECTURE.md:
|
|   /                 home (canonical apex)
|   /about            company story
|   /services         services overview
|   /platforms        platform directory (canonical; solutions alias)
|   /solutions        alias of /platforms
|   /technology       engineering principles
|   /contact          contact + inert form (G-02)
|   /privacy-policy   draft (G-01)
|   /terms            draft (G-01)
|   /sitemap.xml      SEO sitemap
|   /robots.txt       crawler rules
|
| Legacy .html URLs issue exact one-hop 301 redirects to the clean routes.
*/

/* ---------- Clean page routes ---------- */

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/services', [PageController::class, 'services'])->name('services');
Route::get('/platforms', [PageController::class, 'solutions'])->name('platforms');
Route::get('/solutions', [PageController::class, 'solutions'])->name('solutions');
Route::get('/technology', [PageController::class, 'technology'])->name('technology');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
Route::get('/privacy-policy', [PageController::class, 'privacyPolicy'])->name('privacy-policy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');

/* ---------- SEO static files (routed so tests and app agree) ---------- */

Route::get('/sitemap.xml', function () {
    return response(file_get_contents(public_path('sitemap.xml')), 200)
        ->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

Route::get('/robots.txt', function () {
    return response(file_get_contents(public_path('robots.txt')), 200)
        ->header('Content-Type', 'text/plain; charset=UTF-8');
})->name('robots');

/* ---------- Legacy .html → clean 301 redirects (single hop) ---------- */

$legacyMap = [
    '/index.html' => '/',
    '/about.html' => '/about',
    '/services.html' => '/services',
    '/contact.html' => '/contact',
    '/platforms.html' => '/platforms',
    '/our-platforms.html' => '/platforms',
    '/technology.html' => '/technology',
];

foreach ($legacyMap as $legacy => $canonical) {
    Route::get($legacy, function () use ($canonical) {
        return redirect()->to($canonical, 301);
    });
}

/* Alias kept for legacy internal links */
Route::get('/our-platforms', fn () => redirect('/platforms', 301));

/* ---------- Administration (local content management, /admin) ---------- */

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('admin.login.store');
});

Route::prefix('admin')->middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('admin.logout');
    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');

    /* Governed key/value records */
    Route::get('/content', [ContentRecordController::class, 'index'])->name('admin.content.index');
    Route::get('/content/{record}/edit', [ContentRecordController::class, 'edit'])->name('admin.content.edit');
    Route::put('/content/{record}', [ContentRecordController::class, 'update'])->name('admin.content.update');

    /* Products */
    Route::get('/products', [ProductController::class, 'index'])->name('admin.products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('admin.products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('admin.products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('admin.products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('admin.products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('admin.products.destroy');

    /* Planned / operational destinations */
    Route::get('/domains', [DomainController::class, 'index'])->name('admin.domains.index');
    Route::get('/domains/create', [DomainController::class, 'create'])->name('admin.domains.create');
    Route::post('/domains', [DomainController::class, 'store'])->name('admin.domains.store');
    Route::get('/domains/{domain}/edit', [DomainController::class, 'edit'])->name('admin.domains.edit');
    Route::put('/domains/{domain}', [DomainController::class, 'update'])->name('admin.domains.update');
    Route::delete('/domains/{domain}', [DomainController::class, 'destroy'])->name('admin.domains.destroy');

    /* Pages and sections */
    Route::get('/pages', [PageAdminController::class, 'index'])->name('admin.pages.index');
    Route::get('/pages/{page}/edit', [PageAdminController::class, 'edit'])->name('admin.pages.edit');
    Route::put('/pages/{page}', [PageAdminController::class, 'update'])->name('admin.pages.update');
    Route::post('/pages/{page}/sections', [PageAdminController::class, 'storeSection'])->name('admin.pages.sections.store');
    Route::get('/sections/{section}/edit', [PageAdminController::class, 'editSection'])->name('admin.sections.edit');
    Route::put('/sections/{section}', [PageAdminController::class, 'updateSection'])->name('admin.sections.update');
    Route::post('/sections/{section}/move', [PageAdminController::class, 'moveSection'])->name('admin.sections.move');
    Route::delete('/sections/{section}', [PageAdminController::class, 'destroySection'])->name('admin.sections.destroy');

    /* Publication workflow + preview + media + history */
    Route::post('/status', StatusController::class)->name('admin.status');
    Route::get('/preview/{slug}', [PreviewController::class, 'show'])->name('admin.preview');
    Route::get('/media', [MediaController::class, 'index'])->name('admin.media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('admin.media.store');
    Route::put('/media/{medium}', [MediaController::class, 'update'])->name('admin.media.update');
    Route::delete('/media/{medium}', [MediaController::class, 'destroy'])->name('admin.media.destroy');
    Route::get('/history', [RevisionController::class, 'index'])->name('admin.revisions');
});
