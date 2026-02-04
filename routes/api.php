<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DispatchCommandController;
use App\Http\Controllers\DispatchTargetControllerV2;

Route::post('/dispatch/commands', [DispatchCommandController::class, 'store']);

Route::post('/dispatch/target-commands', [DispatchTargetControllerV2::class, 'store']);
