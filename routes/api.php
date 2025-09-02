<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DocumentController;

Route::prefix('auth')->group(function () {
    Route::post('register',[AuthController::class,'register']); // role required: Investor|Entrepreneur
    Route::post('login',[AuthController::class,'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout',[AuthController::class,'logout']);
        Route::get('me',[AuthController::class,'me']);
    });
});

Route::middleware(['auth:sanctum'])->group(function () {
    // Optional: restrict who can access certain endpoints by role
    // ->middleware('role:Investor|Entrepreneur')
    Route::get('profile',[ProfileController::class,'show']);
    Route::put('profile',[ProfileController::class,'update']);
});

Route::middleware('auth:sanctum')->group(function(){
    Route::apiResource('meetings', MeetingController::class);
    // Optionally add a route to get meetings for a user
    Route::get('my-meetings', [MeetingController::class,'index']);
});

Route::middleware('auth:sanctum')->group(function(){
    Route::post('video/rooms',[VideoController::class,'createRoom']);
    Route::post('video/rooms/{id}/signals',[VideoController::class,'postSignal']);
    Route::get('video/rooms/{id}/signals',[VideoController::class,'fetchSignals']);
});

Route::middleware('auth:sanctum')->group(function(){
    Route::apiResource('documents', DocumentController::class)->only(['index','store','show']);
    Route::post('documents/{document}/version', [DocumentController::class,'uploadNewVersion']);
    Route::post('documents/{document}/sign', [DocumentController::class,'sign']);
});

