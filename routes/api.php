<?php

use App\Http\Controllers\Api\AboutController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DevSwitcherController;
use App\Http\Controllers\Api\EftkadController;
use App\Http\Controllers\Api\RegularCallController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth.sso_or_sanctum')->get('/user', [UserController::class, 'me']);

Route::middleware('auth.sso_or_sanctum')->patch('/user/font-size', [UserController::class, 'updateFontSize']);

Route::view('/documentation', 'vendor.l5-swagger.index', [
    'documentation' => 'default',
    'useAbsolutePath' => true,
]);

// The about text is public (shown on the sign-in page too); only editing needs a role.
Route::get('about', [AboutController::class, 'show'])->middleware('throttle:60,1');

Route::group(['prefix' => 'auth'], function () {
    // No auth middleware: signing out with an already-revoked token must still answer 200.
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('avarewase/redirect', [AuthController::class, 'avarewaseRedirect'])->middleware('throttle:20,1');
    Route::match(['get', 'post'], 'avarewase/callback', [AuthController::class, 'avarewaseCallback'])->middleware('throttle:20,1');

    if (config('app.dev_login')) {
        Route::post('dev-login', [AuthController::class, 'devLogin'])->middleware('throttle:10,1');
    }

    // Navbar DEV user switcher: local development only (the controller re-checks too).
    if (config('app.dev_switcher')) {
        Route::get('dev-switcher/users', [DevSwitcherController::class, 'users']);
        Route::post('dev-switcher/switch', [DevSwitcherController::class, 'switch']);
    }
});
Route::group(['middleware' => 'auth.sso_or_sanctum'], function () {
    Route::group(['prefix' => 'eftkads'], function () {
        Route::get('home', [EftkadController::class, 'home']);
        Route::get('detail/{id}', [EftkadController::class, 'show']);
        Route::delete('detail/{id}', [EftkadController::class, 'destroy']);
        Route::get('detail/{id}/share', [EftkadController::class, 'shareInfo']);
        Route::post('detail/{id}/share', [EftkadController::class, 'share']);
        Route::delete('detail/{id}/share/{code}', [EftkadController::class, 'unshare']);
        Route::get('{all?}', [EftkadController::class, 'index']);
        Route::post('', [EftkadController::class, 'create']);
    });

    // Regular calls for families flagged "Emergency calls" (RegularCallService checks who may do what).
    Route::group(['prefix' => 'regular-calls'], function () {
        Route::get('', [RegularCallController::class, 'index']);
        Route::get('summary', [RegularCallController::class, 'summary']);
        Route::get('{id}/logs', [RegularCallController::class, 'logs']);
        Route::put('{id}/assign', [RegularCallController::class, 'assign']);
        Route::post('{id}/logs', [RegularCallController::class, 'log'])->middleware('throttle:60,1');
        Route::delete('{id}/attention', [RegularCallController::class, 'clearAttention']);
        Route::post('{id}/close', [RegularCallController::class, 'close']);
        Route::post('{id}/reopen', [RegularCallController::class, 'reopen']);
    });

    Route::put('about', [AboutController::class, 'update'])->middleware('role:superadmin|owner');
    Route::post('about/image', [AboutController::class, 'uploadImage'])->middleware('role:superadmin|owner');

    Route::group(['prefix' => 'users', 'middleware' => 'role:admin|superadmin|owner'], function () {
        Route::get('', [UserController::class, 'index']);
        Route::post('', [UserController::class, 'store'])->middleware('throttle:30,1');
        Route::get('{id}', [UserController::class, 'show']);
        Route::patch('{id}/type', [UserController::class, 'updateType']);
        Route::patch('{id}/role', [UserController::class, 'updateRole'])->middleware('role:superadmin|owner');
        Route::delete('{id}', [UserController::class, 'destroy'])->middleware('throttle:30,1');
    });

    Route::group(['as' => 'api.', 'prefix' => 'settings'], function () {
        Route::get('/enums', [SettingController::class, 'enums']);
        Route::get('/filters', [SettingController::class, 'filters']);

        // The app icon switch on the profile page.
        Route::middleware('role:admin|superadmin|owner')->group(function () {
            Route::get('/branding', [SettingController::class, 'branding']);
            Route::put('/branding', [SettingController::class, 'updateBranding'])->middleware('throttle:30,1');
        });
    });
});
