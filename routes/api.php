<?php
use App\Http\Controllers\EpisodeController;
use App\Http\Controllers\EpisodeDuplicateController;

Route::get('/episodes', [EpisodeController::class, 'index']);
Route::get('/episodes/{id}', [EpisodeController::class, 'show']);
Route::post('/episodes', [EpisodeController::class, 'store']);
Route::put('/episodes/{id}', [EpisodeController::class, 'update']);
Route::delete('/episodes/{id}', [EpisodeController::class, 'destroy']);

Route::post('/episodes/{id}/duplicate', [EpisodeDuplicateController::class, 'duplicate']);
Route::get('/jobs/{id}/status', [EpisodeDuplicateController::class, 'jobStatus']);