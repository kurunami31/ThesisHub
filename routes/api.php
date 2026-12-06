<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProposalController;
use App\Http\Controllers\Api\QueueController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Sanctum token authentication. The same policies and state machine that
| power the web UI are used here, so the API is a first-class consumer,
| not a second-class copy.
|
*/

Route::post('/auth/token', [AuthController::class, 'store'])->middleware('throttle:login');
Route::delete('/auth/token', [AuthController::class, 'destroy'])->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return [
            'id' => $request->user()->id,
            'name' => $request->user()->name,
            'email' => $request->user()->email,
            'role' => $request->user()->role->value,
        ];
    });

    Route::apiResource('proposals', ProposalController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy']);

    Route::post('/proposals/{proposal}/submit', [ProposalController::class, 'submit']);

    // The preview compares against the whole archive on every pause in
    // typing, so it carries its own tighter budget.
    Route::post('/similarity/preview', [ProposalController::class, 'preview'])
        ->middleware('throttle:similarity-preview');

    Route::get('/queue/status', [QueueController::class, 'status']);
});
