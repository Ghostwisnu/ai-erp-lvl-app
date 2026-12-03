<?php

use App\Http\Controllers\Api\MenuController;
use Illuminate\Support\Facades\Route;

// Public API routes
Route::get('/menus', [MenuController::class, 'index']);
Route::get('/menus/{menu}', [MenuController::class, 'show']);
