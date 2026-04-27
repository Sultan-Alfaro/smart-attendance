<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AttendanceController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/absen', [AttendanceController::class, 'store']);

Route::post('/register-face', [AttendanceController::class, 'registerFace']);
