<?php

use Illuminate\Support\Facades\Route;
use Modules\Menu\Http\Controllers\MenuCategoryController;
use Modules\Menu\Http\Controllers\MenuItemController;

// TODO: protect the admin routes once login is ready

// customer QR menu (read only)
Route::get('menu', [MenuItemController::class, 'customerMenu']);

// categories
Route::prefix('menu-categories')->group(function () {
    Route::get('/', [MenuCategoryController::class, 'index']);
    Route::get('{id}', [MenuCategoryController::class, 'show']);
    Route::post('/', [MenuCategoryController::class, 'store']);
    Route::put('{id}', [MenuCategoryController::class, 'update']);
    Route::delete('{id}', [MenuCategoryController::class, 'destroy']);
});

// items
Route::prefix('menu-items')->group(function () {
    Route::get('/', [MenuItemController::class, 'index']);
    Route::get('{id}', [MenuItemController::class, 'show']);
    Route::post('/', [MenuItemController::class, 'store']);
    Route::put('{id}', [MenuItemController::class, 'update']);
    Route::delete('{id}', [MenuItemController::class, 'destroy']);
});
