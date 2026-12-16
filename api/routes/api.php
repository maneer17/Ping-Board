<?php

use App\Http\Controllers\Api\AlertChannelsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChecksController;
use App\Http\Controllers\Api\IncidentsController;
use App\Http\Controllers\Api\MonitorController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);

    Route::get('/monitors', [MonitorController::class, 'index']);
    Route::post('/monitors', [MonitorController::class, 'store'])->middleware('throttle:30,1');
    Route::get('/monitors/{monitor}', [MonitorController::class, 'show'])->where('monitor', '[0-9]{1,18}');
    Route::patch('/monitors/{monitor}', [MonitorController::class, 'update'])
        ->where('monitor', '[0-9]{1,18}')
        ->middleware('throttle:30,1');
    Route::delete('/monitors/{monitor}', [MonitorController::class, 'destroy'])->where('monitor', '[0-9]{1,18}');
    Route::get('/monitors/{monitor}/checks', [ChecksController::class, 'index'])->where('monitor', '[0-9]{1,18}');
    Route::get('/monitors/{monitor}/incidents', [IncidentsController::class, 'index'])->where('monitor', '[0-9]{1,18}');

    Route::get('/monitors/{monitor}/alert-channels', [AlertChannelsController::class, 'index'])
        ->where('monitor', '[0-9]{1,18}');
    Route::post('/monitors/{monitor}/alert-channels', [AlertChannelsController::class, 'store'])
        ->where('monitor', '[0-9]{1,18}')
        ->middleware('throttle:30,1');
    Route::patch('/monitors/{monitor}/alert-channels/{alertChannel}', [AlertChannelsController::class, 'update'])
        ->where(['monitor' => '[0-9]{1,18}', 'alertChannel' => '[0-9]{1,18}'])
        ->middleware('throttle:30,1');
    Route::delete('/monitors/{monitor}/alert-channels/{alertChannel}', [AlertChannelsController::class, 'destroy'])
        ->where(['monitor' => '[0-9]{1,18}', 'alertChannel' => '[0-9]{1,18}']);
});
