<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PassageController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\LeaderboardController;

Route::get('/passages/random', [PassageController::class, 'random']);

Route::middleware('throttle:5,1')->group(function () {
    Route::post('/results', [ResultController::class, 'store']);
});

Route::get('/leaderboard', [LeaderboardController::class, 'index']);
