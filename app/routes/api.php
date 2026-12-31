<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\PasskeyController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegistrationController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use App\Http\Controllers\Api\V1\CmsController;
use App\Http\Controllers\Api\V1\DepositController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MetaController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SelfieLinkController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer API (/api/v1)
|--------------------------------------------------------------------------
|
| Used by the Vue SPA (website and customer portal) with Sanctum's
| session-cookie authentication. Admin accounts never authenticate here:
| Sanctum only checks the customer `web` guard.
|
*/

// --- Open without login: the public website content (docs/api/cms.md) ---
Route::middleware('throttle:api')->as('api.v1.')->group(function (): void {
    Route::controller(MetaController::class)->group(function (): void {
        Route::get('/branding', 'branding')->name('branding');
        Route::get('/settings/general', 'general')->name('settings.general');
    });

    Route::controller(CmsController::class)->group(function (): void {
        Route::get('/pages/{slug}', 'page')->name('pages.show');
        Route::get('/faqs', 'faqs')->name('faqs.index');
        Route::get('/banners', 'banners')->name('banners.index');
        Route::get('/menus', 'menus')->name('menus.index');
        Route::get('/seo-meta/{pageKey}', 'seoMeta')->name('seo-meta.show');
        Route::post('/contact', 'contact')->middleware('throttle:contact')->name('contact.store');
    });
});

// --- Selfie on the phone through an emailed one-time link (no login) ---
Route::middleware('throttle:selfie-links')->prefix('selfie-links')->as('api.v1.selfie-links.')->group(function (): void {
    Route::get('/{token}', [SelfieLinkController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->name('show');
    Route::post('/{token}', [SelfieLinkController::class, 'store'])->where('token', '[A-Za-z0-9]{40}')->name('store');
});

// --- Sign-up, login and forgot password (docs/api/auth.md): strict IP-keyed limit ---
Route::middleware('throttle:auth')->prefix('auth')->as('api.v1.auth.')->group(function (): void {
    Route::controller(RegistrationController::class)->prefix('register')->as('register.')->group(function (): void {
        Route::post('/send-code', 'sendCode')->name('send-code');
        Route::post('/verify-code', 'verifyCode')->name('verify-code');
        Route::post('/', 'register')->name('store');
    });

    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::controller(PasswordResetController::class)->prefix('password')->as('password.')->group(function (): void {
        Route::post('/forgot', 'forgot')->name('forgot');
        Route::post('/verify', 'verify')->name('verify');
        Route::post('/reset', 'reset')->name('reset');
    });
});

Route::middleware(['auth:sanctum', 'throttle:api'])->as('api.v1.')->group(function (): void {
    Route::get('/me', [MeController::class, 'show'])->name('me');
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

    Route::post('/auth/confirm-password', [PasskeyController::class, 'confirmPassword'])->middleware('throttle:auth')->name('auth.confirm-password');
    Route::controller(PasskeyController::class)->prefix('auth/passkeys')->as('auth.passkeys.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::patch('/{id}', 'update')->whereNumber('id')->name('update');
    });

    Route::controller(SessionController::class)->prefix('auth/sessions')->as('auth.sessions.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::delete('/', 'destroyOthers')->name('destroy-others');
        Route::delete('/{key}', 'destroy')->where('key', '[a-f0-9]{64}')->name('destroy');
    });

    // --- Dashboard, history, statements, notifications and profile (docs/api/account.md) ---
    Route::controller(AccountController::class)->group(function (): void {
        Route::get('/account/overview', 'overview')->name('account.overview');
        Route::get('/transactions', 'transactions')->name('transactions.index');
        Route::get('/statements', 'statement')->name('statements.show');
    });
    Route::controller(NotificationController::class)->prefix('notifications')->as('notifications.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/read', 'read')->name('read-all');
        Route::post('/{id}/read', 'read')->whereUuid('id')->name('read');
    });
    Route::controller(ProfileController::class)->prefix('profile')->as('profile.')->group(function (): void {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'update')->name('update');
        Route::put('/password', 'password')->middleware('throttle:auth')->name('password');
    });

    // --- Deposits (docs/api/deposits.md): nothing here changes a balance ---
    Route::controller(DepositController::class)->prefix('deposits')->as('deposits.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:uploads')->name('store');
    });

    // --- The customer's account application (docs/api/applications.md) ---
    Route::controller(ApplicationController::class)->prefix('applications')->as('applications.')->group(function (): void {
        Route::get('/current', 'current')->name('current');
        Route::post('/', 'store')->name('store');
        Route::put('/{id}/steps/{step}', 'saveStep')->whereNumber('id')->whereAlpha('step')->name('steps.update');
        Route::post('/{id}/documents', 'uploadDocument')->whereNumber('id')->middleware('throttle:uploads')->name('documents.store');
        Route::get('/{id}/documents/{documentId}', 'documentFile')->whereNumber(['id', 'documentId'])->name('documents.show');
        Route::post('/{id}/selfie-link', 'sendSelfieLink')->whereNumber('id')->middleware('throttle:selfie-links')->name('selfie-link.send');
        Route::delete('/{id}/documents/{documentId}', 'deleteDocument')->whereNumber(['id', 'documentId'])->name('documents.destroy');
        Route::get('/{id}/agreement', 'agreement')->whereNumber('id')->name('agreement');
        Route::post('/{id}/submit', 'submit')->whereNumber('id')->name('submit');
        Route::get('/{id}/signed-copy', 'signedCopy')->whereNumber('id')->name('signed-copy');
    });
});
