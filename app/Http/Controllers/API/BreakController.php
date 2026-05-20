<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Breaks; 
use App\Models\Attendance;
use Carbon\Carbon;
use App\Models\User; 

use Illuminate\Support\Facades\Log;

class BreakController extends Controller
{

    
public function breakTime(Request $request)
{
    \Log::info('📥 Break API Called', $request->all());

    $request->validate([
        'type' => 'required|in:breakin,breakout'
    ]);

    $user = auth()->user();

    if (!$user) {
        \Log::warning('❌ Unauthorized access attempt');
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized'
        ], 401);
    }

    $userId = $user->id;

    $currentTime = Carbon::now('Asia/Kolkata');
    $currentDate = $currentTime->toDateString();
    $timeNow = $currentTime->format('H:i:s');

    \Log::info('⏰ Current Time', [
        'date' => $currentDate,
        'time' => $timeNow
    ]);

    // ✅ Get today's attendance
    $attendance = Attendance::where('user_id', $userId)
        ->whereDate('attendance_date', $currentDate)
        ->first();

    if (!$attendance) {
        \Log::error('❌ Attendance not found', ['user_id' => $userId]);
        return response()->json([
            'success' => false,
            'message' => 'Attendance not found'
        ], 404);
    }

    // ✅ Get break config
    $breakConfig = Breaks::first();

    if (!$breakConfig) {
        \Log::error('❌ Break config missing');
        return response()->json([
            'success' => false,
            'message' => 'Break settings not configured'
        ], 404);
    }

    $breakStart = Carbon::createFromFormat('H:i:s', $breakConfig->start_time);
    $breakEnd   = Carbon::createFromFormat('H:i:s', $breakConfig->end_time);
    $maxBreakMinutes = $breakStart->diffInMinutes($breakEnd);

    /*
    |------------------------------------------------------------------
    | ✅ BREAK IN
    |------------------------------------------------------------------
    */
    if ($request->type == 'breakin') {

        \Log::info('➡️ Break IN Triggered');

        // ❌ Already started
        if ($attendance->break_in && !$attendance->break_out) {
            return response()->json([
                'success' => false,
                'message' => 'Break already started'
            ]);
        }

        // ❌ Optional: Only one break per day
        if ($attendance->break_in && $attendance->break_out) {
            return response()->json([
                'success' => false,
                'message' => 'Break already completed for today'
            ]);
        }

        // ⏱ Late calculation
        $lateMinutes = $currentTime->greaterThan($breakStart)
            ? $breakStart->diffInMinutes($currentTime)
            : 0;

        // ✅ Save
        $attendance->update([
            'break_in' => $timeNow,
            'late_minutes' => $lateMinutes
        ]);

        \Log::info('✅ Break IN Saved');

        // 🔔 NOTIFICATION (ADMIN ONLY)
        try {
            $admins = User::where('role_id', 1)->pluck('id');

            foreach ($admins as $adminId) {
                $this->sendNotification(new Request([
                    'user_id' => $adminId,
                    'title' => 'Employee Break-In',
                    'message' => "{$user->name} ({$user->empid}) Break-IN at {$timeNow}",
                    'notification_type' => 'break',
                    'notification_type_id' => $user->id,
                    'content' => 'break_in'
                ]));
            }
        } catch (\Exception $e) {
            \Log::error('❌ Break-IN Notification Failed', [
                'error' => $e->getMessage()
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Break started',
            'data' => [
                'break_in' => $timeNow,
                'break_start' => $breakConfig->start_time,
                'late_minutes' => $lateMinutes
            ]
        ]);
    }

    /*
    |------------------------------------------------------------------
    | ✅ BREAK OUT
    |------------------------------------------------------------------
    */
    if ($request->type == 'breakout') {

        \Log::info('⬅️ Break OUT Triggered');

        if (!$attendance->break_in) {
            return response()->json([
                'success' => false,
                'message' => 'Break not started'
            ]);
        }

        if ($attendance->break_out) {
            return response()->json([
                'success' => false,
                'message' => 'Break already ended'
            ]);
        }

        $breakInTime = Carbon::createFromFormat('H:i:s', $attendance->break_in);
        $totalMinutes = $breakInTime->diffInMinutes($currentTime);

        $remaining = max(0, $maxBreakMinutes - $totalMinutes);
        $over = max(0, $totalMinutes - $maxBreakMinutes);

        // ✅ Save
        $attendance->update([
            'break_out' => $timeNow,
            'total_break_minutes' => $totalMinutes,
            'break_remaining_minutes' => $remaining,
            'break_over_minutes' => $over
        ]);

        \Log::info('✅ Break OUT Saved');

        // 🔔 NOTIFICATION (ADMIN ONLY)
        try {
            $admins = User::where('role_id', 1)->pluck('id');

            foreach ($admins as $adminId) {
                $this->sendNotification(new Request([
                    'user_id' => $adminId,
                    'title' => 'Employee Break-Out',
                    'message' => "{$user->name} ({$user->empid}) Break-OUT at {$timeNow}",
                    'notification_type' => 'break',
                    'notification_type_id' => $user->id,
                    'content' => 'break_out'
                ]));
            }
        } catch (\Exception $e) {
            \Log::error('❌ Break-OUT Notification Failed', [
                'error' => $e->getMessage()
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Break ended',
            'data' => [
                'break_in' => $attendance->break_in,
                'break_out' => $timeNow,
                'break_end' => $breakConfig->end_time,
                'total_break_minutes' => $totalMinutes,
                'break_remaining_minutes' => $remaining,
                'break_over_minutes' => $over,
                'late_minutes' => $attendance->late_minutes
            ]
        ]);
    }

    \Log::warning('⚠️ Invalid type passed', ['type' => $request->type]);

    return response()->json([
        'success' => false,
        'message' => 'Invalid type'
    ], 400);
}
    /*
    --------------------------------
    LIST BREAKS
    --------------------------------
    */
    public function listBreaks()
    {
        $user = auth()->user();

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('attendance_date', now())
            ->first();

        if (!$attendance) {
            return response()->json([
                'success' => false,
                'message' => 'Attendance not found'
            ]);
        }

        $breaks = Breaks::where('attendance_id', $attendance->id)->get();

        return response()->json([
            'success' => true,
            'data' => $breaks
        ]);
    }

public function updateBreak(Request $request)
{
    \Log::info('⏱️ Update Break API Called', $request->all());

    $request->validate([
        'id'         => 'required|exists:breaks,id',
        'start_time' => 'required|date_format:H:i',
        'end_time'   => 'required|date_format:H:i|after:start_time',
    ]);

    try {

        $break = Breaks::find($request->id);

        if (!$break) {
            return response()->json([
                'success' => false,
                'message' => 'Break not found'
            ], 404);
        }

        // ✅ Update
        $break->update([
            'start_time' => $request->start_time,
            'end_time'   => $request->end_time,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Break time updated successfully',
            'data' => [
                'id' => $break->id,
                'start_time' => $break->start_time,
                'end_time' => $break->end_time,
                'updated_at' => $break->updated_at
            ]
        ], 200);

    } catch (\Exception $e) {

        \Log::error('❌ Break Update Error', [
            'message' => $e->getMessage()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}

    /*
    --------------------------------
    DELETE BREAK
    --------------------------------
    */
    public function deleteBreak($id)
    {
        $break = Breaks::find($id);

        if (!$break) {
            return response()->json([
                'success' => false,
                'message' => 'Break not found'
            ]);
        }

        $break->delete();

        return response()->json([
            'success' => true,
            'message' => 'Break deleted'
        ]);
    }
}