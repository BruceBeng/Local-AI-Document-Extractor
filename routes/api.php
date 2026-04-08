<?php

use App\Http\Controllers\Api\DocumentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('documents')->group(function () {
    Route::get('/', [DocumentController::class, 'index']);
    Route::post('/', [DocumentController::class, 'store']);
    Route::get('/{id}', [DocumentController::class, 'show']);
    Route::post('/{id}/process', [DocumentController::class, 'process']);
    Route::delete('/{id}', [DocumentController::class, 'destroy']);
    Route::get('/{id}/export', [DocumentController::class, 'export']);
});

// Alias for processing trigger
Route::post('/upload', [DocumentController::class, 'store']);
Route::post('/process/{id}', [DocumentController::class, 'process']);
Route::get('/documents/{id}/export', [DocumentController::class, 'export']);
