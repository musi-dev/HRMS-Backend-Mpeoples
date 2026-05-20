<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LunchBreak extends Model
{
    use HasFactory;

    protected $table = 'lunch_breaks';

    protected $fillable = [
        'user_id',
        'break_date',
        'lunch_check_in',
        'lunch_check_out',
        'total_minutes',
        'remaining_minutes',
        'late_minutes'
    ];

    protected $casts = [
        'break_date' => 'date:Y-m-d'
    ];
}