<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $table = 'tickets';

    protected $fillable = [
        'user_id',
        'date',            
           'time',   
        'type',           
        'reason',
        'status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}