<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    
    protected $table = 'company';
    
  protected $fillable = [
        'company_name',
        'company_lon',
        'company_lat',
        'company_address'
    ];


    public $timestamps = false;


      public function branches()
    {
        return $this->hasMany(Branch::class);
    }

    public function users()
    {
        
        return $this->hasMany(User::class);
    }
}
