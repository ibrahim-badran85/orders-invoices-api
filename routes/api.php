<?php

use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::apiResource('customers', CustomerController::class)->only(['index', 'store', 'show']);

Route::get('products', [ProductController::class, 'index']);

Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show']);
Route::post('orders/{order}/place', [OrderController::class, 'place']);
Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);

Route::post('orders/{order}/invoice', [InvoiceController::class, 'store']);
Route::get('invoices/{invoice}', [InvoiceController::class, 'show']);
Route::post('invoices/{invoice}/pay', [InvoiceController::class, 'pay']);
Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void']);
