<?php

use App\Http\Controllers\AIController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public routes (no auth)
Route::post('/auth/send-otp', [AuthController::class, 'sendOtp']);
Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);
Route::get('/listings', [ListingController::class, 'index']);
Route::get('/listings/{listing}', [ListingController::class, 'show']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/cities', [CityController::class, 'index']);
Route::get('/users/{user}', [UserController::class, 'show']);

// Protected routes (auth:sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::put('/users/me', [UserController::class, 'update']);
    Route::get('/users/me/notifications', [NotificationController::class, 'index']);

    // Listings
    Route::post('/listings', [ListingController::class, 'store']);
    Route::put('/listings/{listing}', [ListingController::class, 'update']);
    Route::delete('/listings/{listing}', [ListingController::class, 'destroy']);
    Route::post('/listings/{listing}/mark-sold', [ListingController::class, 'markSold']);
    Route::get('/users/me/listings', [ListingController::class, 'myListings']);

    // AI Analysis
    Route::post('/ai/analyze', [AIController::class, 'analyze']);

    // Bids
    Route::post('/listings/{listing}/bid', [BidController::class, 'store']);
    Route::get('/listings/{listing}/bids', [BidController::class, 'index']);

    // Chat
    Route::get('/conversations', [ChatController::class, 'index']);
    Route::post('/conversations', [ChatController::class, 'store']);
    Route::get('/conversations/{conversation}/messages', [ChatController::class, 'messages']);
    Route::post('/conversations/{conversation}/messages', [ChatController::class, 'sendMessage']);

    // Favorites
    Route::post('/favorites/{listing}', [FavoriteController::class, 'toggle']);
    Route::get('/users/me/favorites', [FavoriteController::class, 'index']);

    // Reviews & Reports
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::post('/reports', [ReportController::class, 'store']);

    // Handover flow
    Route::post('/listings/{listing}/confirm-handover', [ListingController::class, 'confirmHandover']);
    Route::post('/listings/{listing}/confirm-received', [ListingController::class, 'confirmReceived']);
    Route::post('/listings/{listing}/dispute', [ListingController::class, 'openDispute']);
});
