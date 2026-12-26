<?php

use App\Http\Controllers\Legacy\OrderController;
use Illuminate\Support\Facades\Route;

// Old clients still call this address, so it keeps its address and its answers.
Route::post('save_order', [OrderController::class, 'save']);
