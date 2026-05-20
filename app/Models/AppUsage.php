<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppUsage extends Model
{
    protected $table = 'app_usages';

    protected $fillable = [
        'user_id',
        'date',
        'apps'
    ];

    protected $casts = [
        'apps' => 'array', // auto convert JSON <-> array
        'date' => 'date'
    ];
    public function user()
{
    return $this->belongsTo(User::class);
}
}