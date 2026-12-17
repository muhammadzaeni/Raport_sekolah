<?php

use App\Http\Controllers\Api\DapodikBridgeController;
use Illuminate\Support\Facades\Route;

Route::post('/v1/dapodik-push', [DapodikBridgeController::class, 'push'])
    ->name('api.dapodik.push');
