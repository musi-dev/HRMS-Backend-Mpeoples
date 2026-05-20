<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendance';

    protected $guarded = ['id'];

    public $timestamps = false;

    /*
    --------------------------------
    RELATIONSHIPS
    --------------------------------
    */

    // User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Company
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    // Branch
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    // Employee (same as user, optional alias)
    public function employee()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /*
    --------------------------------
    BREAK RELATIONSHIP (NEW)
    --------------------------------
    */

    // One attendance → many breaks
    public function breaks()
    {
return $this->hasMany('App\Models\Breaks', 'attendance_id');    }

    /*
    --------------------------------
    HELPER FUNCTIONS (OPTIONAL - BEST PRACTICE)
    --------------------------------
    */

    // Get total break minutes
    public function getTotalBreakMinutes()
    {
        return $this->breaks()->sum('break_minutes');
    }

    // Get remaining break
    public function getRemainingBreakMinutes()
    {
        $max = \App\Models\BreakSetting::value('max_minutes') ?? 45;

        return max(0, $max - $this->getTotalBreakMinutes());
    }

    // Get over break
    public function getOverBreakMinutes()
    {
        $max = \App\Models\BreakSetting::value('max_minutes') ?? 45;

        return max(0, $this->getTotalBreakMinutes() - $max);
    }
}
