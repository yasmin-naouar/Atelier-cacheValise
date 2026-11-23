<?php

use App\Http\Controllers\CashController;
use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LotController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettlementController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Reachable while the initial password still has to be changed.
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Every business module goes in this group.
Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::controller(ProductController::class)->prefix('modeles')->name('products.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{product}', 'update')->name('update');
        Route::patch('/{product}/etat', 'setActive')->name('set-active');
    });

    Route::controller(LotController::class)->prefix('lots')->name('lots.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{lot}', 'show')->name('show');
        Route::put('/{lot}', 'update')->name('update');
        Route::post('/{lot}/terminer', 'finish')->name('finish');
        Route::post('/{lot}/reouvrir', 'reopen')->name('reopen');
        Route::post('/{lot}/annuler', 'cancel')->name('cancel');
    });

    Route::controller(SupplierController::class)->prefix('fournisseurs')->name('suppliers.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{supplier}', 'show')->whereNumber('supplier')->name('show');
        Route::put('/{supplier}', 'update')->name('update');
        Route::delete('/{supplier}', 'destroy')->name('destroy');
    });

    Route::controller(ChargeController::class)->prefix('charges')->name('charges.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{charge}', 'show')->whereNumber('charge')->name('show');
        Route::put('/{charge}', 'update')->name('update');
        Route::post('/{charge}/annuler', 'cancel')->name('cancel');
        Route::post('/{charge}/paiements', 'pay')->name('pay');
        Route::post('/{charge}/paiements/{payment}/annuler', 'cancelPayment')->scopeBindings()->name('payments.cancel');
    });

    Route::controller(ClientController::class)->prefix('clients')->name('clients.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{client}', 'show')->whereNumber('client')->name('show');
        Route::put('/{client}', 'update')->name('update');
        Route::delete('/{client}', 'destroy')->name('destroy');
    });

    Route::controller(SaleController::class)->prefix('factures')->name('sales.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nouvelle', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{sale}', 'show')->whereNumber('sale')->name('show');
        Route::get('/{sale}/modifier', 'edit')->name('edit');
        Route::put('/{sale}', 'update')->name('update');
        Route::delete('/{sale}', 'destroy')->name('destroy');
        Route::get('/{sale}/pdf', 'pdf')->whereNumber('sale')->name('pdf');
        Route::post('/{sale}/valider', 'validateSale')->name('validate');
        Route::post('/{sale}/annuler', 'cancel')->name('cancel');
        Route::post('/{sale}/paiements', 'pay')->name('pay');
        Route::post('/{sale}/paiements/{payment}/annuler', 'cancelPayment')->scopeBindings()->name('payments.cancel');
    });

    Route::get('/reglements', [SettlementController::class, 'index'])->name('settlements.index');

    Route::controller(ReportController::class)->prefix('rapports')->name('reports.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{report}', 'show')->name('show');
        Route::get('/{report}/pdf', 'pdf')->name('pdf');
        Route::get('/{report}/excel', 'excel')->name('excel');
    });

    Route::controller(CashController::class)->prefix('caisse')->name('cash.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/{movement}/annuler', 'cancel')->name('cancel');
    });
});

require __DIR__.'/auth.php';
