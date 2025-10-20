<?php

use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\PassageController;
use App\Http\Controllers\ResultController;
use Illuminate\Support\Facades\Route;

Route::get('/passages/random', [PassageController::class, 'random']);

Route::middleware('throttle:5,1')->group(function () {
    Route::post('/results', [ResultController::class, 'store']);
});

Route::get('/leaderboard', [LeaderboardController::class, 'index']);
