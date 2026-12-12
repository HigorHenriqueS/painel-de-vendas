<?php

use App\Http\Controllers\CompraController;
use App\Http\Controllers\WooCommerceController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:120,1,recebimento')->group(function (): void {
    Route::post('/compras/registrar', [CompraController::class, 'store']);
    Route::post('/integracoes/woocommerce', [WooCommerceController::class, 'store']);
});
