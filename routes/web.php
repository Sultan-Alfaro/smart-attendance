<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/absen', function () {
    // Ingat, pura-puranya ini mahasiswa dengan ID 1 yang lagi login
    return view('absen'); 
});