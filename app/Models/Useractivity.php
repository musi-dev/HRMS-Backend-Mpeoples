<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Useractivity extends Model
{
    use HasFactory;

    
    protected $table = 'user_leaves';

    
 protected $guarded = ['id'];   
 

    public $timestamps = false;

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
}
