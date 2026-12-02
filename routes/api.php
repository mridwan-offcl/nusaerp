<?php

use App\Http\Controllers\ApiV1Controller;
use Illuminate\Support\Facades\Route;

// REST API v1 (baca saja) — autentikasi token: Authorization: Bearer <token>
Route::prefix('v1')->middleware(['api.token', 'throttle:60,1'])->group(function () {
    Route::get('/ping', [ApiV1Controller::class, 'ping']);
    Route::get('/kpi', [ApiV1Controller::class, 'kpi']);
    Route::get('/products', [ApiV1Controller::class, 'products']);
    Route::get('/products/{sku}', [ApiV1Controller::class, 'product']);
    Route::get('/customers', [ApiV1Controller::class, 'customers']);
    Route::get('/suppliers', [ApiV1Controller::class, 'suppliers']);
    Route::get('/invoices', [ApiV1Controller::class, 'invoices']);
    Route::get('/sales-orders', [ApiV1Controller::class, 'salesOrders']);
    Route::get('/summary/sales', [ApiV1Controller::class, 'salesSummary']);
});
