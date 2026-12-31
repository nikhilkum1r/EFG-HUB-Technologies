<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\Cms\AgreementPaperController;
use App\Http\Controllers\Admin\Cms\BannerController;
use App\Http\Controllers\Admin\Cms\ContactMessageController;
use App\Http\Controllers\Admin\Cms\FaqController;
use App\Http\Controllers\Admin\Cms\HomePageController;
use App\Http\Controllers\Admin\Cms\MenuItemController;
use App\Http\Controllers\Admin\Cms\PageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepositController;
use App\Http\Controllers\Admin\HeaderController;
use App\Http\Controllers\Admin\KycDocumentController;
use App\Http\Controllers\Admin\ReconciliationController;
use App\Http\Controllers\Admin\SeoMetaController;
use App\Http\Controllers\Admin\Settings\BrandingController;
use App\Http\Controllers\Admin\Settings\GeneralSettingController;
use App\Http\Middleware\RecordAdminAudit;
use App\Http\Middleware\UseViewerTimezone;
use Illuminate\Support\Facades\Route;

Route::get('{segment}', static function () {
    return redirect()->route('admin.login');
})->where('segment', 'ad(min)?|adm(in)?|admi(n)?|admin?')->name('admin.partial');

Route::controller(AuthController::class)->as('admin.')->group(function () {
    Route::get('/admin-login', 'index')->name('login')->middleware('admin.guest');
    Route::post('admin-authenticate', 'authenticate')->name('authenticate');
    Route::get('admin-logout', 'logout')->name('logout');
});

Route::middleware(['auth:admin', 'admin', UseViewerTimezone::class, RecordAdminAudit::class])->group(function () {
    Route::prefix('admin')->as('admin.')->group(function () {
        Route::controller(DashboardController::class)->prefix('dashboard')->group(function () {
            Route::get('/', 'index')->name('dashboard')->middleware('permission:dashboard.view');
        });

        Route::controller(HeaderController::class)->prefix('header')->group(function () {
            Route::get('/alerts', 'alerts')->name('header.alerts');
            Route::get('/search', 'search')->name('header.search');
        });

        // Customer accounts and the ledger (Phase 08).
        Route::controller(AccountController::class)->group(function () {
            Route::get('/account/list', 'index')->name('account.index')->middleware('permission:account.view');
            Route::get('/account/show/{id}', 'show')->name('account.show')->middleware('permission:account.view');
            Route::post('/ledger/adjust/{id}', 'adjust')->name('ledger.adjust')->middleware('permission:ledger.adjust');
            Route::post('/ledger/reverse/{id}/{entryId}', 'reverse')->name('ledger.reverse')->middleware('permission:ledger.reverse');
            Route::post('/ledger/approve/{id}', 'approve')->name('ledger.approve')->middleware('permission:ledger.approve');
            Route::post('/ledger/reject/{id}', 'reject')->name('ledger.reject')->middleware('permission:ledger.reject');
            Route::post('/account-hold/place/{id}', 'hold')->name('account-hold.hold')->middleware('permission:account-hold.hold');
            Route::post('/account-hold/release/{id}', 'release')->name('account-hold.release')->middleware('permission:account-hold.release');
        });

        // Deposits and reconciliation (Phase 09).
        Route::controller(DepositController::class)->group(function () {
            Route::get('/deposit/list', 'index')->name('deposit.index')->middleware('permission:deposit.view');
            Route::get('/deposit/show/{id}', 'show')->name('deposit.show')->middleware('permission:deposit.view');
            Route::get('/deposit/receipt/{id}', 'receipt')->name('deposit.receipt.show')->middleware('permission:deposit.view');
            Route::post('/deposit/declaration/reject/{id}', 'dismissDeclaration')->name('deposit.declaration.reject')->middleware('permission:deposit.reject');
            Route::post('/deposit/bank-details', 'bankDetails')->name('deposit.bank-details.update')->middleware('permission:deposit.update');
            Route::post('/deposit/approve/{id}', 'approve')->name('deposit.approve')->middleware('permission:deposit.approve');
            Route::post('/deposit/reject/{id}', 'reject')->name('deposit.reject')->middleware('permission:deposit.reject');
            Route::post('/deposit/reverse/{id}', 'reverse')->name('deposit.reverse')->middleware('permission:deposit.reverse');
            Route::post('/bank-transaction/store', 'store')->name('bank-transaction.store')->middleware('permission:bank-transaction.create');
            Route::post('/bank-transaction/correct/{id}', 'correct')->name('bank-transaction.correct')->middleware('permission:bank-transaction.update');
            Route::post('/bank-transaction/match/{id}', 'match')->name('bank-transaction.match')->middleware('permission:bank-transaction.update');
        });
        Route::controller(ReconciliationController::class)->prefix('reconciliation')->group(function () {
            Route::get('/list', 'index')->name('reconciliation.index')->middleware('permission:reconciliation.view');
            Route::get('/export', 'export')->name('reconciliation.export.show')->middleware('permission:reconciliation.view');
            Route::post('/store', 'store')->name('reconciliation.store')->middleware('permission:reconciliation.create');
            Route::post('/approve/{id}', 'approve')->name('reconciliation.approve')->middleware('permission:reconciliation.approve');
        });

        // Account opening review (Phase 07).
        Route::controller(ApplicationController::class)->prefix('application')->group(function () {
            Route::get('/list', 'index')->name('application.index')->middleware('permission:application.view');
            Route::get('/show/{id}', 'show')->name('application.show')->middleware('permission:application.view');
            Route::get('/signed-copy/{id}', 'signedCopy')->name('application.signed-copy.show')->middleware('permission:application.view');
            Route::post('/assign/{id}', 'assign')->name('application.assign')->middleware('permission:application.assign');
            Route::post('/note/{id}', 'note')->name('application.note')->middleware('permission:application.update');
            Route::post('/start-review/{id}', 'startReview')->name('application.start-review')->middleware('permission:application.update');
            Route::post('/hold/{id}', 'hold')->name('application.hold')->middleware('permission:application.hold');
            Route::post('/request-info/{id}', 'requestInfo')->name('application.request-info')->middleware('permission:application.request-info');
            Route::post('/approve/{id}', 'approve')->name('application.approve')->middleware('permission:application.approve');
            Route::post('/reject/{id}', 'reject')->name('application.reject')->middleware('permission:application.reject');
        });

        Route::controller(KycDocumentController::class)->prefix('kyc-document')->group(function () {
            Route::get('/show/{id}', 'show')->name('kyc-document.show')->middleware('permission:kyc-document.view');
            Route::post('/approve/{id}', 'approve')->name('kyc-document.approve')->middleware('permission:kyc-document.approve');
            Route::post('/reject/{id}', 'reject')->name('kyc-document.reject')->middleware('permission:kyc-document.reject');
        });

        // Website content (Phase 03) — home page, menus, pages, FAQs, banners, SEO meta and contact messages.
        Route::prefix('cms')->group(function () {
            Route::controller(HomePageController::class)->prefix('home-page')->group(function () {
                Route::get('/', 'index')->name('home-page.index')->middleware('permission:home-page.view');
                Route::post('/', 'update')->name('home-page.update')->middleware('permission:home-page.update');
            });

            Route::controller(MenuItemController::class)->prefix('menu')->group(function () {
                Route::get('/list', 'index')->name('menu-item.index')->middleware('permission:menu-item.view');
                Route::get('/create', 'create')->name('menu-item.create')->middleware('permission:menu-item.create');
                Route::post('/store', 'store')->name('menu-item.store')->middleware('permission:menu-item.create');
                Route::get('/edit/{id}', 'edit')->name('menu-item.edit')->middleware('permission:menu-item.update');
                Route::post('/update/{id}', 'update')->name('menu-item.update')->middleware('permission:menu-item.update');
                Route::post('/status/update/{id}', 'statusUpdate')->name('menu-item.status.update')->middleware('permission:menu-item.update');
                Route::delete('/delete/{id}', 'destroy')->name('menu-item.delete')->middleware('permission:menu-item.destroy');
            });

            Route::controller(PageController::class)->prefix('page')->group(function () {
                Route::get('/list', 'index')->name('page.index')->middleware('permission:page.view');
                Route::get('/create', 'create')->name('page.create')->middleware('permission:page.create');
                Route::post('/store', 'store')->name('page.store')->middleware('permission:page.create');
                Route::get('/edit/{id}', 'edit')->name('page.edit')->middleware('permission:page.update');
                Route::post('/update/{id}', 'update')->name('page.update')->middleware('permission:page.update');
                Route::post('/status/update/{id}', 'statusUpdate')->name('page.status.update')->middleware('permission:page.update');
                Route::delete('/delete/{id}', 'destroy')->name('page.delete')->middleware('permission:page.destroy');
            });

            Route::controller(FaqController::class)->prefix('faq')->group(function () {
                Route::get('/list', 'index')->name('faq.index')->middleware('permission:faq.view');
                Route::get('/create', 'create')->name('faq.create')->middleware('permission:faq.create');
                Route::post('/store', 'store')->name('faq.store')->middleware('permission:faq.create');
                Route::get('/edit/{id}', 'edit')->name('faq.edit')->middleware('permission:faq.update');
                Route::post('/update/{id}', 'update')->name('faq.update')->middleware('permission:faq.update');
                Route::post('/status/update/{id}', 'statusUpdate')->name('faq.status.update')->middleware('permission:faq.update');
                Route::delete('/delete/{id}', 'destroy')->name('faq.delete')->middleware('permission:faq.destroy');
            });

            Route::controller(BannerController::class)->prefix('banner')->group(function () {
                Route::get('/list', 'index')->name('banner.index')->middleware('permission:banner.view');
                Route::get('/create', 'create')->name('banner.create')->middleware('permission:banner.create');
                Route::post('/store', 'store')->name('banner.store')->middleware('permission:banner.create');
                Route::get('/edit/{id}', 'edit')->name('banner.edit')->middleware('permission:banner.update');
                Route::post('/update/{id}', 'update')->name('banner.update')->middleware('permission:banner.update');
                Route::post('/status/update/{id}', 'statusUpdate')->name('banner.status.update')->middleware('permission:banner.update');
                Route::delete('/delete/{id}', 'destroy')->name('banner.delete')->middleware('permission:banner.destroy');
            });

            Route::controller(SeoMetaController::class)->prefix('seo-meta')->group(function () {
                Route::get('/list', 'index')->name('seo-meta.index')->middleware('permission:seo-meta.view');
                Route::get('/create', 'create')->name('seo-meta.create')->middleware('permission:seo-meta.create');
                Route::post('/store', 'store')->name('seo-meta.store')->middleware('permission:seo-meta.create');
                Route::get('/edit/{id}', 'edit')->name('seo-meta.edit')->middleware('permission:seo-meta.update');
                Route::post('/update/{id}', 'update')->name('seo-meta.update')->middleware('permission:seo-meta.update');
                Route::delete('/delete/{id}', 'destroy')->name('seo-meta.delete')->middleware('permission:seo-meta.destroy');
            });

            Route::controller(AgreementPaperController::class)->prefix('agreement-paper')->group(function () {
                Route::get('/', 'index')->name('agreement-paper.index')->middleware('permission:agreement-paper.view');
                Route::post('/', 'update')->name('agreement-paper.update')->middleware('permission:agreement-paper.update');
            });

            Route::controller(ContactMessageController::class)->prefix('contact-message')->group(function () {
                Route::get('/list', 'index')->name('contact-message.index')->middleware('permission:contact-message.view');
                Route::get('/show/{id}', 'show')->name('contact-message.show')->middleware('permission:contact-message.view');
                Route::post('/mark-handled/{id}', 'markHandled')->name('contact-message.mark-handled')->middleware('permission:contact-message.update');
            });
        });

        // Settings — its own sidebar section.
        Route::prefix('settings')->group(function () {
            Route::controller(GeneralSettingController::class)->prefix('general')->group(function () {
                Route::get('/', 'index')->name('general-setting.index')->middleware('permission:general-setting.view');
                Route::post('/', 'update')->name('general-setting.update')->middleware('permission:general-setting.update');
            });

            Route::controller(BrandingController::class)->prefix('branding')->group(function () {
                Route::get('/', 'index')->name('branding.index')->middleware('permission:branding.view');
                Route::post('/', 'update')->name('branding.update')->middleware('permission:branding.update');
                Route::delete('/logo', 'removeLogo')->name('branding.remove-logo')->middleware('permission:branding.update');
                Route::delete('/favicon', 'removeFavicon')->name('branding.remove-favicon')->middleware('permission:branding.update');
            });
        });
    });
});
