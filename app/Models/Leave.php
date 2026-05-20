<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Leave extends Model
{
    protected $table = 'leaves';

   protected $fillable = [
    'user_id',
    'leave_date',
    'reason',
    'duration',
    'half_day',
    'status',
    'leave_type',
        'approved_by',
        'approved_at'
];
    public function user()
{
    return $this->belongsTo(User::class, 'user_id');
}
}