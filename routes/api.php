<?php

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
    });
