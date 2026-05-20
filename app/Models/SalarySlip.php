<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalarySlip extends Model
{
    protected $fillable = [

        'user_id',

        'month',

        'year',

        'base_salary',
          'per_day_salary',

        'worked_days',

        'absent_days',

        'overtime_hours',

        'overtime_pay',

        'lop_days',

        'lop_amount',

        'final_salary',

        'generated_at',

        // ✅ EXTRA FIELDS
        'present_days',

        'paid_leave_days',

        'half_leave_days',

        'lop_leave_days',

        'late_minutes',

        'late_penalty_days',

        'permission_minutes',
    ];

    protected $casts = [

        'base_salary' => 'float',

        'worked_days' => 'float',

        'absent_days' => 'float',

        'overtime_hours' => 'float',

        'overtime_pay' => 'float',

        'lop_days' => 'float',

        'lop_amount' => 'float',

        'final_salary' => 'float',

        'present_days' => 'float',

        'paid_leave_days' => 'float',

        'half_leave_days' => 'float',

        'lop_leave_days' => 'float',

        'late_minutes' => 'integer',

        'late_penalty_days' => 'float',

        'permission_minutes' => 'float',

        'generated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}