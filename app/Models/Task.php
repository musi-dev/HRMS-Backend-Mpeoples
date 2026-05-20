<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $table = 'tasks';

    protected $fillable = [
        'project_id',
        'assigned_to',
        'assigned_by',
        'title',
        'description',
        'status',
        'start_time',
        'end_time',
        'duration',
        'priority',
        'total_minutes',
        'type',
        'reason'
    ];

    // ================= RELATIONSHIPS =================

    // ✅ Project
    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
    
    public function assignedUser()
{
    return $this->belongsTo(User::class, 'assigned_to');
}

    // ✅ Assigned To (TM)
    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    // ✅ Assigned By (TL)
    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}