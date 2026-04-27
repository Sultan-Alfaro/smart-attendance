<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Location;
use App\Models\Attendance;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    // Fungsi ajaib untuk hitung jarak (dalam satuan Meter)
    private function calculateDistance($lat1, $lon1, $lat2, $lon2) {
        $theta = $lon1 - $lon2;
        $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) +  cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
        $dist = acos($dist);
        $dist = rad2deg($dist);
        $miles = $dist * 60 * 1.1515;
        return round(($miles * 1.609344) * 1000); // Ubah ke Meter dan bulatkan
    }

   public function store(Request $request)
{
    $request->validate([
        'user_id' => 'required|exists:users,id',
        'latitude' => 'required',
        'longitude' => 'required',
        'face_descriptor' => 'required' // Kita minta kiriman wajah dari HP
    ]);

    $user = \App\Models\User::find($request->user_id);
    
    // 1. CEK APAKAH USER SUDAH DAFTAR WAJAH?
    if (!$user->face_descriptor) {
        return response()->json(['status' => 'error', 'message' => 'Wajah belum terdaftar! Silakan daftar dulu.'], 403);
    }

    // 2. LOGIKA VERIFIKASI WAJAH (EUCLIDEAN DISTANCE)
    // LOGIKA VERIFIKASI WAJAH (EUCLIDEAN DISTANCE)
    $storedDescriptor = json_decode($user->face_descriptor);
    $currentDescriptor = $request->face_descriptor;

    $distance = 0;
    for ($i = 0; $i < count($storedDescriptor); $i++) {
        $distance += pow($storedDescriptor[$i] - $currentDescriptor[$i], 2);
    }
    $distance = sqrt($distance);

    // KITA BIKIN LEBIH KETAT! Ubah dari 0.6 menjadi 0.45 atau 0.40
    if ($distance > 0.45) { 
        return response()->json([
            'status' => 'error', 
            'message' => 'Wajah tidak cocok! (Skor: ' . round($distance, 2) . ')',
        ], 403);
    }

    // 3. CEK GEOFENCING (Tetap biarkan seperti sebelumnya)
    $kampus = \App\Models\Location::first();
    $jarak = $this->calculateDistance($request->latitude, $request->longitude, $kampus->latitude, $kampus->longitude);

    if ($jarak > $kampus->radius) {
        return response()->json(['status' => 'error', 'message' => 'Di luar radius kampus!'], 403);
    }

    // 4. SIMPAN ABSENSI
    \App\Models\Attendance::create([
        'user_id' => $user->id,
        'date' => now()->toDateString(),
        'time_in' => now()->toTimeString(),
        'lat_in' => $request->latitude,
        'long_in' => $request->longitude,
        'status' => 'hadir'
    ]);

    // TAMBAHKAN SKOR DI PESAN SUKSES BIAR BISA KITA PANTAU
    return response()->json([
        'status' => 'success', 
        'message' => 'Absen Berhasil! (Skor: ' . round($distance, 2) . ')'
    ]);

    // 3. CEK GEOFENCING (Logika lama tetap jalan)
    $kampus = \App\Models\Location::first();
    $jarak = $this->calculateDistance($request->latitude, $request->longitude, $kampus->latitude, $kampus->longitude);

    if ($jarak > $kampus->radius) {
        return response()->json(['status' => 'error', 'message' => 'Di luar radius kampus!'], 403);
    }

    // 4. SIMPAN ABSENSI
    \App\Models\Attendance::create([
        'user_id' => $user->id,
        'date' => now()->toDateString(),
        'time_in' => now()->toTimeString(),
        'lat_in' => $request->latitude,
        'long_in' => $request->longitude,
        'status' => 'hadir'
    ]);

    return response()->json(['status' => 'success', 'message' => 'Absen Berhasil! Wajah Terverifikasi.']);
}
    public function registerFace(Request $request)
{
    $request->validate([
        'user_id' => 'required|exists:users,id',
        'face_descriptor' => 'required' // Ini nanti isinya array angka wajah
    ]);

    $user = \App\Models\User::find($request->user_id);
    // Kita simpan descriptor dalam bentuk JSON
    $user->face_descriptor = json_encode($request->face_descriptor);
    $user->save();

    return response()->json([
        'status' => 'success',
        'message' => 'Wajah berhasil didaftarkan! Sekarang kamu bisa absen pakai wajah.'
    ]);
}


}