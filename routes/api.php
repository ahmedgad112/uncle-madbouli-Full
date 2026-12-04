<?php

use App\Http\Controllers\Api\DeliveryAuthController;
use App\Http\Controllers\Api\DeliveryOrderController;
use App\Http\Controllers\Api\DesktopDeliveryAccountController;
use App\Http\Controllers\Api\DesktopDriverController;
use App\Http\Controllers\Api\DesktopDriverOrderController;
use App\Http\Controllers\Api\DesktopDriverUpdateController;
use App\Http\Controllers\Api\DesktopFeedController;
use App\Http\Controllers\Api\DesktopOrderStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['desktop.token', 'throttle:60,1'])
    ->prefix('desktop')
    ->group(function (): void {
        Route::get('feed', DesktopFeedController::class)->name('api.desktop.feed');
        Route::patch('orders/{orderNumber}/status', DesktopOrderStatusController::class)
            ->where('orderNumber', '[A-Za-z0-9\-]+')
            ->name('api.desktop.orders.status');
        Route::put('drivers/{driverId}', DesktopDriverController::class)
            ->whereNumber('driverId')
            ->name('api.desktop.drivers.upsert');
        Route::put('driver-orders/{orderRef}', DesktopDriverOrderController::class)
            ->where('orderRef', '[A-Za-z0-9\-]+')
            ->name('api.desktop.driver-orders.upsert');
        Route::get('driver-updates', DesktopDriverUpdateController::class)
            ->name('api.desktop.driver-updates.index');
        Route::get('delivery-accounts', [DesktopDeliveryAccountController::class, 'index'])
            ->name('api.desktop.delivery-accounts.index');
        Route::put('delivery-accounts/{userId}/link', [DesktopDeliveryAccountController::class, 'link'])
            ->whereNumber('userId')
            ->name('api.desktop.delivery-accounts.link');
    });

Route::prefix('delivery')->name('api.delivery.')->group(function (): void {
    Route::post('login', [DeliveryAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login');

    Route::middleware(['delivery.token', 'throttle:120,1'])->group(function (): void {
        Route::post('logout', [DeliveryAuthController::class, 'logout'])->name('logout');

        Route::get('orders', [DeliveryOrderController::class, 'index'])
            ->middleware('permission:delivery.orders.view')
            ->name('orders.index');
        Route::get('orders/{order}', [DeliveryOrderController::class, 'show'])
            ->middleware('permission:delivery.orders.view')
            ->name('orders.show');
        Route::patch('orders/{order}/complete', [DeliveryOrderController::class, 'complete'])
            ->middleware('permission:delivery.orders.complete')
            ->name('orders.complete');
        Route::patch('pos-orders/{desktopOrder}/complete', [DeliveryOrderController::class, 'completeDesktopOrder'])
            ->middleware('permission:delivery.orders.complete')
            ->name('pos-orders.complete');
    });
});
