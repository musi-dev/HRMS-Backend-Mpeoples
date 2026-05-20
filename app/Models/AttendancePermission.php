<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendancePermission extends Model
{
    use HasFactory;

    protected $table = 'attendance_permissions';

    protected $fillable = [
        'user_id',
        'attendance_date',
        'permission_hours',
        'start_time',
        'end_time',
        'reason',
        'status',
        'approved_by',
        'approved_at'
    ];
    public function user()
{
    return $this->belongsTo(User::class, 'user_id'); // or the correct foreign key
}
public function approvedUser()
{
    return $this->belongsTo(User::class, 'approved_by');
}
}