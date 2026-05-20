<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Breaks extends Model
{
    use HasFactory;

    protected $table = 'breaks';

    protected $guarded = ['id'];

    // public function attendance()
    // {
    //     return $this->belongsTo('App\Models\Attendance', 'attendance_id');
    // }
}