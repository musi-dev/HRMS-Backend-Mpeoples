<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = [
        'project_name',
        'description',
        'team_id',
        'company_id',
        'branch_id',
        'created_by',
        'status'
    ];

    public function team()
    {
        return $this->belongsTo(Team::class);
    }
}