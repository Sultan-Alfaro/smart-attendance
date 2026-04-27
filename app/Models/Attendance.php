<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    // Tambahkan properti $fillable ini
    protected $fillable = [
        'user_id',
        'date',
        'time_in',
        'time_out',
        'lat_in',
        'long_in',
        'status',
        'snapshot_image' // Jika nanti kamu simpan foto wajah
    ];
}
