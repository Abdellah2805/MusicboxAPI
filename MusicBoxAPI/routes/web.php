<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\ArtistController;
use App\Http\Controllers\Api\V1\AlbumController;
use App\Http\Controllers\Api\V1\SongController;

Route::get('/', function () {
    return view('welcome');
});

// API Routes
Route::group(['prefix' => 'api/v1'], function () {
    Route::apiResource('artists', ArtistController::class);
    Route::apiResource('albums', AlbumController::class);
    Route::apiResource('songs', SongController::class);

    // Relation routes
    Route::get('artists/{artist}/albums', [ArtistController::class, 'albums']);
    Route::get('albums/{album}/songs', [AlbumController::class, 'songs']);

    // Search route
    Route::get('songs/search', [SongController::class, 'search']);
});