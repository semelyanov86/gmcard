<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\YandexAuthController;
use App\Http\Controllers\Category\CategoryPromosController;
use App\Http\Controllers\Landing\BusinessLandingController;
use App\Http\Controllers\Landing\UserLandingController;
use App\Http\Controllers\MainController;
use App\Http\Controllers\Help\HelpController;
use App\Http\Controllers\Popup\FormSubmitController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\Promo\CreatePromoController;
use App\Http\Controllers\Tariff\TariffPlansController;
use App\Http\Controllers\Tariff\TariffRequestController;
use App\Http\Controllers\Promo\ModerationController;
use App\Http\Controllers\Promo\PlacementQuoteController;
use App\Http\Controllers\Promo\PromoController;
use App\Http\Controllers\Promo\PromoPreviewController;
use App\Http\Controllers\Promo\ShowPromoController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [MainController::class, 'index'])->name('main');
Route::get('/user-landing', [UserLandingController::class, 'index'])->name('user.landing');
Route::get('/business-landing', [BusinessLandingController::class, 'index'])->name('business.landing');
Route::get('/categories/{category}/promos', [CategoryPromosController::class, 'index'])->name('categories.promos');
Route::get('/promo/show/{promo}', [ShowPromoController::class, 'index'])->can('view', 'promo')->name('promo.show');
Route::get('/help', [HelpController::class, 'index'])->name('help');
Route::get('/help/{slug}', [HelpController::class, 'show'])->name('help.post');

Route::prefix('tariff')->group(function (): void {
    Route::get('/plans', [TariffPlansController::class, 'index'])->name('tarif.plans');
    Route::get('/plans/info-modal', [TariffPlansController::class, 'infoModal'])->name('tarif.plans.info-modal');
});

Route::post('/submit-form', [FormSubmitController::class, 'submit']);

Route::middleware(['guest'])->group(function (): void {
    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

    Route::get('auth/yandex/redirect', [YandexAuthController::class, 'redirect'])->name('auth.yandex.redirect');
    Route::get('auth/yandex/callback', [YandexAuthController::class, 'callback'])->name('auth.yandex.callback');
});

// The old address of the personal account, a message for the next page has to survive one more redirect.
Route::get('dashboard', function (Request $request): RedirectResponse {
    $request->session()->reflash();

    return to_route('profile');
})->middleware(['auth'])->name('dashboard');

Route::middleware(['auth'])->group(function (): void {
    Route::prefix('tariff')->group(function (): void {
        Route::get('/plans/{tariffPlan:slug}/request', [TariffRequestController::class, 'create'])->name('tariff.requests.create');
        // Both check promo codes, so they share a limit against guessing.
        Route::middleware('throttle:30,1,tariff-requests')->group(function (): void {
            Route::get('/plans/{tariffPlan:slug}/quote', [TariffRequestController::class, 'quote'])->name('tariff.requests.quote');
            Route::post('/plans/{tariffPlan:slug}/request', [TariffRequestController::class, 'store'])->name('tariff.requests.store');
        });
        Route::delete('/requests/{tariffRequest}', [TariffRequestController::class, 'destroy'])->can('cancel', 'tariffRequest')->name('tariff.requests.destroy');
    });

    Route::prefix('promos')->group(function (): void {
        Route::get('/create', [CreatePromoController::class, 'index'])->name('promos.create');
        Route::get('/placement-quote', PlacementQuoteController::class)->name('promos.placement-quote');
        Route::post('/preview', PromoPreviewController::class)->name('promos.preview');
        Route::get('/photo-help', [CreatePromoController::class, 'photoHelp'])->name('promos.photo-help');
        Route::post('/', [CreatePromoController::class, 'store'])->name('promos.store');
        Route::post('/{promo}/duplicate', [PromoController::class, 'duplicate'])->can('duplicate', 'promo')->name('promos.duplicate');
        Route::delete('/{promo}', [PromoController::class, 'destroy'])->can('delete', 'promo')->name('promos.destroy');
        Route::get('/{promo}/edit', [PromoController::class, 'edit'])->can('update', 'promo')->name('promos.edit');
        Route::get('/{promo}/placement-quote', PlacementQuoteController::class)->can('update', 'promo')->name('promos.edit.placement-quote');
        Route::post('/{promo}/preview', PromoPreviewController::class)->can('update', 'promo')->name('promos.edit.preview');
        Route::put('/{promo}', [PromoController::class, 'update'])->can('update', 'promo')->name('promos.update');
        Route::post('/{promo}/complete', [PromoController::class, 'complete'])->can('complete', 'promo')->name('promos.complete');
    });

    Route::get('/profile', [ProfileController::class, 'index'])->middleware(['auth'])->name('profile');

    Route::middleware('can:moderate,promo')->group(function (): void {
        Route::get('/moderation/promos/{promo}', [ShowPromoController::class, 'pending'])->name('moderation.promos.show');
        Route::get('/moderation/promos/{promo}/reject-form', [ModerationController::class, 'rejectForm'])->name('moderation.promos.reject-form');
        Route::post('/moderation/promos/{promo}/reject', [ModerationController::class, 'reject'])->name('moderation.promos.reject');
        Route::post('/moderation/promos/{promo}/approve', [ModerationController::class, 'approve'])->name('moderation.promos.approve');
    });
});

require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';
