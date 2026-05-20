<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = [
        'title',
        'user_id',
        'holiday_date',
        'description',
        'type'
    ];
}