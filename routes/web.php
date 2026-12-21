<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\EmployeeController;

// Protected Application Routes
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {

    // ERP Home
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Product Barcode Sticker Print
    Route::get('/products/{product}/barcode', [ProductController::class, 'barcode'])
        ->name('products.barcode');

    // Product Management
    Route::resource('products', ProductController::class);

    // Category Management
    Route::resource('categories', CategoryController::class);

    // Brand Management
    Route::resource('brands', \App\Http\Controllers\BrandController::class);

    // Unit Management
    Route::resource('units', \App\Http\Controllers\UnitController::class);

    // Employee Management
    Route::resource('employees', EmployeeController::class);
});
