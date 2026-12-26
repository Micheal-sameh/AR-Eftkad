<?php

use App\Http\Controllers\BrandingController;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
| Auth for these pages is entirely client-side (Sanctum token kept in
| localStorage) - these routes only render the Blade shell, the page's
| own JavaScript talks to the JSON API under /api and redirects to
| /login when there is no token.
|
*/

// These routes only return static Blade shells (auth is client-side), so skip the
// session/CSRF middleware: otherwise every page view reads and writes a session file.
Route::withoutMiddleware([
    StartSession::class,
    ShareErrorsFromSession::class,
    VerifyCsrfToken::class,
])->group(function () {
    Route::redirect('/', '/visits');

    // Served by PHP so the icons follow the CHRISTMAS_ICON flag. branding.json is read by the phone apps.
    Route::get('/manifest.webmanifest', [BrandingController::class, 'manifest']);
    Route::get('/branding.json', [BrandingController::class, 'flags']);
    Route::get('/app-icon/{file}', [BrandingController::class, 'icon'])
        ->where('file', '(icon-(192|512)(-maskable)?|apple-touch-icon)\.png');

    Route::view('/login', 'auth.login')->name('login');
    Route::view('/login/avarewase/callback', 'auth.avarewase-callback')->name('login.avarewase.callback');

    // /visits is the home page (what's new for me + my recent visits); the full list with filters is /visits/all.
    Route::view('/visits', 'eftkads.home')->name('home');
    Route::view('/visits/all', 'eftkads.index')->name('visits.index');
    Route::view('/visits/create', 'eftkads.create')->name('visits.create');
    Route::view('/visits/{id}', 'eftkads.show')->name('visits.show');

    Route::view('/calls', 'calls.index')->name('calls.index');

    Route::view('/directory', 'directory.index')->name('directory.index');

    // Pages showing another site in a frame (resources/views/about/framed-site.blade.php).
    Route::view('/about-church', 'about.framed-site', ['page' => 'about_church', 'activeNav' => 'about-church', 'urlConfig' => 'services.about_church.url', 'zoomKey' => 'eftkad_church_week_zoom'])->name('about-church');
    Route::view('/service-helper', 'about.framed-site', ['page' => 'service_helper', 'activeNav' => 'service-helper', 'urlConfig' => 'services.service_helper.url', 'zoomKey' => 'eftkad_service_helper_zoom'])->name('service-helper');
    Route::permanentRedirect('/church-week', '/about-church'); // old address, kept for shared links

    Route::view('/about', 'about.index')->name('about');
    Route::view('/about/info', 'about.public')->name('about.public'); // signed-out version, linked from the login page

    Route::view('/privacy', 'legal.privacy')->name('privacy');
    Route::view('/account-deletion', 'legal.account-deletion')->name('account-deletion');

    Route::view('/profile', 'profile.index')->name('profile');

    Route::view('/users', 'users.index')->name('users.index');
    // Editing a user's type/role happens in a modal on the users list.
    Route::redirect('/users/{id}', '/users');
    Route::redirect('/users/{id}/edit', '/users');
});
