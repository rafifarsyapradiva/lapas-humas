<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AlbumController;
use App\Http\Controllers\Admin\AlbumPhotoController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InstagramHighlightController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\SocialLinkController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Public\AboutPageController;
use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\InstagramPageController;
use App\Http\Controllers\Public\InstagramRedirectController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\VideoPageController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/beranda/albums', [HomeController::class, 'albums'])
    ->middleware('throttle:60,1')
    ->name('home.albums');
Route::get('/galeri', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/galeri/{slug}', [GalleryController::class, 'show'])->name('gallery.show');
Route::get('/instagram', [InstagramPageController::class, 'index'])->name('instagram.index');
Route::get('/video', [VideoPageController::class, 'index'])->name('video.index');
Route::get('/tentang', [AboutPageController::class, 'index'])->name('about.index');
Route::get('/sitemap.xml', SitemapController::class)
    ->middleware('throttle:60,1')
    ->name('sitemap');
Route::get('/go/instagram/{highlight}', [InstagramRedirectController::class, 'highlight'])
    ->whereNumber('highlight')
    ->middleware('throttle:60,1')
    ->name('go.instagram.highlight');
Route::get('/go/instagram-profile', [InstagramRedirectController::class, 'profile'])
    ->middleware('throttle:60,1')
    ->name('go.instagram.profile');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', function (): RedirectResponse {
        return Auth::check()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('admin.login');
    })->name('index');

    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthController::class, 'create'])->name('login');
        Route::post('/login', [AuthController::class, 'store'])
            ->middleware('throttle:25,1')
            ->name('login.store');
    });

    Route::middleware('auth')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('albums', AlbumController::class)->except(['show']);

        Route::post('/albums/{album}/photos', [AlbumPhotoController::class, 'store'])
            ->name('albums.photos.store');
        Route::patch('/albums/{album}/cover/{photo}', [AlbumPhotoController::class, 'setCover'])
            ->scopeBindings()
            ->name('albums.cover.update');
        Route::patch('/albums/{album}/photos/reorder', [AlbumPhotoController::class, 'reorder'])
            ->name('albums.photos.reorder');
        Route::delete('/albums/{album}/photos/bulk', [AlbumPhotoController::class, 'bulkDestroy'])
            ->name('albums.photos.bulk-destroy');

        Route::patch('/photos/{photo}', [AlbumPhotoController::class, 'update'])
            ->name('photos.update');
        Route::delete('/photos/{photo}', [AlbumPhotoController::class, 'destroy'])
            ->name('photos.destroy');

        Route::resource('instagram', InstagramHighlightController::class)->except(['show']);
        Route::resource('videos', VideoController::class)->except(['show']);
        Route::resource('social-links', SocialLinkController::class)->except(['show']);
        Route::patch('/social-links/{social_link}/toggle', [SocialLinkController::class, 'toggle'])
            ->name('social-links.toggle');

        Route::get('/settings', [SiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SiteSettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/reset-defaults', [SiteSettingController::class, 'resetDefaults'])->name('settings.reset');
    });
});
