<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use HasFactory;

    
    protected $table = 'branch';
 
  protected $fillable = [
        'company_id',     // ✅ ADD THIS
        'branch_name',
        'branch_address',
        'branch_lat',
        'branch_lon',
                'meter'

    ];

    public $timestamps = false;


    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_branches');
    }
}
