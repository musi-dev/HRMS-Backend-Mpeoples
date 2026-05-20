<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Leave;
use App\Models\User;
use App\Models\Attendance;
use Illuminate\Support\Facades\Log;
use App\Models\AttendancePermission; // ✅ added



class LeaveController extends Controller
{


public function applyLeave(Request $request)
{
    $user = $request->user();

    // ✅ Validate
    $request->validate([
        'leave_date' => 'required|date',
        'reason' => 'required|string',
        'duration' => 'required|numeric|min:0.5',
        'half_day' => 'nullable|string|in:morning,afternoon',
        'leave_type' => 'required|in:SICK,CASUAL,LOP,ONDUTY' // ✅ ADDED ONDUTY
    ]);

    // ❌ Leave already exists
    $existingLeave = Leave::where('user_id', $user->id)
        ->whereDate('leave_date', $request->leave_date)
        ->first();

    if ($existingLeave) {
        return response()->json([
            'success' => false,
            'message' => 'You have already applied leave for this date.'
        ], 409);
    }

    // ❌ Permission exists (skip this check for ONDUTY if needed)
    $permissionExists = AttendancePermission::where('user_id', $user->id)
        ->whereDate('attendance_date', $request->leave_date)
        ->exists();

    if ($permissionExists && $request->leave_type !== 'ONDUTY') {
        return response()->json([
            'success' => false,
            'message' => 'Permission already applied on this date. Leave cannot be applied.'
        ], 422);
    }

    // ❌ Attendance exists (OPTIONAL: allow ONDUTY with attendance)
    $attendanceExists = Attendance::where('user_id', $user->id)
        ->whereDate('attendance_date', $request->leave_date)
        ->exists();

    if ($attendanceExists && $request->leave_type !== 'ONDUTY') {
        return response()->json([
            'success' => false,
            'message' => 'You have already checked in on this date. Leave cannot be applied.'
        ], 422);
    }

    // ❌ Half-day validation
    if ($request->duration == 0.5 && !$request->half_day) {
        return response()->json([
            'success' => false,
            'message' => 'Please select half day (morning or afternoon).'
        ], 422);
    }

    // ✅ Create leave (ONDUTY will also be stored here)
    $leave = Leave::create([
        'user_id'    => $user->id,
        'leave_date' => $request->leave_date,
        'reason'     => $request->reason,
        'duration'   => $request->duration,
        'half_day'   => $request->duration == 0.5 ? $request->half_day : null,
        'leave_type' => $request->leave_type, // ✅ supports ONDUTY
        'status'     => 'pending'
    ]);

    // 🔔 Notify admins
    try {
        $admins = User::where('role_id', 1)->get();

        foreach ($admins as $admin) {
            $this->sendNotification(new Request([
                'user_id' => $admin->id,
                'title' => 'Leave Request',
                'message' => "{$user->name} ({$user->empid}) applied {$request->leave_type} leave on {$request->leave_date} ({$request->duration} day(s))",
                'notification_type' => 'leave',
                'notification_type_id' => $leave->id,
            ]));
        }
    } catch (\Exception $e) {}

    return response()->json([
        'success' => true,
        'message' => 'Leave applied successfully'
    ]);
}

public function convertPermissionToLeave(Request $request)
{
    // ✅ Validate
    $request->validate([
        'id' => 'required|exists:attendance_permissions,id',
    ]);

    // ✅ Get Permission
    $permission = AttendancePermission::find($request->id);

    if (!$permission) {
        return response()->json([
            'success' => false,
            'message' => 'Permission not found.'
        ], 404);
    }

    // ✅ Only allow approved permission
    if ($permission->status !== 'approved') {
        return response()->json([
            'success' => false,
            'message' => 'Only approved permission can be converted to leave.'
        ], 422);
    }

    $userId    = $permission->user_id;
    $leaveDate = $permission->attendance_date;

    // ❌ Check Leave already exists
    $existingLeave = Leave::where('user_id', $userId)
        ->whereDate('leave_date', $leaveDate)
        ->first();

    if ($existingLeave) {
        return response()->json([
            'success' => false,
            'message' => 'Leave already exists for this date.'
        ], 409);
    }

    // ❌ Check Attendance exists
    $attendanceExists = Attendance::where('user_id', $userId)
        ->whereDate('attendance_date', $leaveDate)
        ->exists();

    if ($attendanceExists) {
        return response()->json([
            'success' => false,
            'message' => 'Attendance already marked. Cannot convert to leave.'
        ], 422);
    }

    // ✅ ALWAYS FULL DAY LEAVE
    $duration = 1;
    $halfDay  = null;

    // ✅ Create Leave
    $leave = Leave::create([
        'user_id'    => $userId,
        'leave_date' => $leaveDate,
        'reason'     => $permission->reason ?? 'Permission converted to leave',
        'duration'   => $duration,   // always 1
        'half_day'   => $halfDay,    // always null
        'status'     => 'pending'
    ]);

    // ✅ Delete Permission after creating leave
    $permission->delete();

    // 🔔 Notify Admins
    // try {
    //     $user = User::find($userId);
    //     $admins = User::where('role_id', 1)->get();

    //     foreach ($admins as $admin) {
    //         $this->sendNotification(new Request([
    //             'user_id' => $admin->id,
    //             'title' => 'Permission Converted to Leave',
    //             'message' => "{$user->name} ({$user->empid}) permission converted to leave on {$leaveDate}",
    //             'notification_type' => 'leave',
    //             'notification_type_id' => $leave->id,
    //         ]));
    //     }
    // } catch (\Exception $e) {
    //     \Log::error('❌ Notification Error: ' . $e->getMessage());
    // }

    return response()->json([
        'success' => true,
        'message' => 'Permission converted to full-day leave successfully'
    ]);
}
    // Leave List
// public function leaveList(Request $request)
// {
//     $currentMonth = now()->month;
//     $currentYear = now()->year;

//     $leaves = Leave::join('users', 'leaves.user_id', '=', 'users.id')
//         ->whereMonth('leaves.leave_date', $currentMonth)
//         ->whereYear('leaves.leave_date', $currentYear)
//         ->orderBy('leaves.leave_date', 'desc')
//         ->select(
//             'leaves.id',
//             'users.name',
//             'users.empid',
//             'leaves.leave_date',
//             'leaves.reason',
//             'leaves.status',
//             'leaves.duration',    // <-- added duration
//             'leaves.half_day',    // <-- added half_day
//             'leaves.created_at'
//         )
//         ->get();

//     return response()->json([
//         'success' => true,
//         'month' => now()->format('F Y'),
//         'total_leaves' => $leaves->count(),
//         'data' => $leaves
//     ]);
// }

public function leaveList(Request $request)
{
    // ✅ Month & Year
    $month = $request->month ? (int) $request->month : now()->month;
    $year  = $request->year ? (int) $request->year : now()->year;

    $query = Leave::join('users', 'leaves.user_id', '=', 'users.id')

        // ✅ Approved By User Join
        ->leftJoin('users as approved_users', 'leaves.approved_by', '=', 'approved_users.id')

        ->whereMonth('leaves.leave_date', $month)
        ->whereYear('leaves.leave_date', $year);

    // ✅ Optional User Filter
    if ($request->filled('user_id')) {
        $query->where('leaves.user_id', $request->user_id);
    }

    $leaves = $query->orderBy('leaves.leave_date', 'desc')
        ->select(
            'leaves.id',
            'users.name',
            'users.empid',

            'leaves.leave_date',
            'leaves.reason',
            'leaves.duration',
            'leaves.half_day',
            'leaves.leave_type',
            'leaves.status',

            // ✅ Approved User Details
            'approved_users.name as approved_by',

            // ✅ Change this column if needed
            'approved_users.position as approved_position',

            'leaves.approved_at',
            'leaves.created_at'
        )
        ->get();

    return response()->json([
        'success' => true,
        'month' => \Carbon\Carbon::create()->month($month)->format('F') . ' ' . $year,
        'total_leaves' => $leaves->count(),
        'data' => $leaves
    ]);
}

public function leaveListmobile(Request $request)
{
    $user = $request->user();

    $currentMonth = now()->month;
    $currentYear = now()->year;

    $query = Leave::join('users', 'leaves.user_id', '=', 'users.id')

        // ✅ APPROVED USER JOIN
        ->leftJoin('users as approved_users', 'leaves.approved_by', '=', 'approved_users.id')

        ->whereMonth('leaves.leave_date', $currentMonth)
        ->whereYear('leaves.leave_date', $currentYear)
        ->orderBy('leaves.leave_date', 'desc')
        ->select(
            'leaves.id',
            'users.name',
            'users.empid',
            'leaves.leave_date',
            'leaves.reason',
            'leaves.status',
            'leaves.half_day',
            'leaves.leave_type',

            // ✅ ADD ONLY THIS
            'approved_users.name as approved_by',
             // ✅ Change this column if needed
            'approved_users.position as approved_position',

            'leaves.approved_at',

            'leaves.created_at',

            \DB::raw("
                CASE 
                    WHEN leaves.duration = 0.5 THEN 'Halfday'
                    ELSE 'Full Day'
                END as duration
            ")
        );

    // Employee → only their leaves
    if ($user->role_id == 2) {
        $query->where('leaves.user_id', $user->id);
    }

    $leaves = $query->get();

    return response()->json([
        'success' => true,
        'month' => now()->format('F Y'),
        'total_leaves' => $leaves->count(),
        'data' => $leaves
    ]);
}


public function updateLeaveStatus(Request $request)
{
    \Log::info('📥 Update Leave Status API Called', [
        'request' => $request->all(),
        'auth_user_id' => $request->user()?->id
    ]);

    $request->validate([
        'leave_id' => 'required|exists:leaves,id',
        'status' => 'required|in:pending,approved,rejected'
    ]);

    // ✅ AUTH USER
    $authUser = $request->user();

    $leave = Leave::find($request->leave_id);

    if (!$leave) {

        \Log::warning('❌ Leave not found', [
            'leave_id' => $request->leave_id
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Leave not found'
        ], 404);
    }

    $leave->status = $request->status;

    $leave->approved_by = $authUser?->id;

    $leave->approved_at = now();

    $leave->save();

    \Log::info('✅ Leave Status Updated', [
        'leave_id' => $leave->id,
        'status' => $leave->status,
        'approved_by' => $leave->approved_by,
        'approved_at' => $leave->approved_at
    ]);

    /*
    |--------------------------------------------------------------
    | ✅ ATTENDANCE UPDATE
    |--------------------------------------------------------------
    */
    if ($request->status === 'approved') {

        // ✅ FIXED TYPE
        $attendanceType = ($leave->duration == 0.5)
            ? 'HALFDAY'
            : $leave->leave_type;

        $attendance = Attendance::where('user_id', $leave->user_id)
            ->where('attendance_date', $leave->leave_date)
            ->first();

        if ($attendance) {

            if ($attendance->check_in) {

                $attendance->type = $attendanceType;

                // ✅ FULL DAY RESET
                if ($leave->duration == 1) {
                    $attendance->late_minutes = 0;
                    $attendance->late_checkin_time = null;
                    $attendance->worked_hours = null;
                    $attendance->remaining_hours = null;
                    $attendance->overtimed_hours = null;
                }

                // ✅ HALF DAY MORNING FIX
                if ($leave->duration == 0.5 && $leave->half_day == 'morning') {
                    $attendance->late_minutes = 0;
                    $attendance->late_checkin_time = null;
                }

                $attendance->save();

                \Log::info('✅ Attendance Updated', [
                    'attendance_id' => $attendance->id,
                    'type' => $attendance->type
                ]);

            } else {

                $attendance->update([
                    'company_id' => $leave->company_id ?? 1,
                    'branch_id' => $leave->branch_id ?? 1,
                    'check_in' => null,
                    'check_out' => null,
                    'type' => $attendanceType,
                    'auto_checkout' => 'no',
                    'late_minutes' => 0,
                    'late_checkin_time' => null,
                    'worked_hours' => null,
                    'remaining_hours' => null,
                    'overtimed_hours' => null,
                ]);

                \Log::info('✅ Attendance Record Updated Without Checkin', [
                    'attendance_id' => $attendance->id
                ]);
            }

        } else {

            $newAttendance = Attendance::create([
                'user_id' => $leave->user_id,
                'attendance_date' => $leave->leave_date,
                'company_id' => $leave->company_id ?? 1,
                'branch_id' => $leave->branch_id ?? 1,
                'type' => $attendanceType,
                'auto_checkout' => 'no',
                'late_minutes' => 0,
                'late_checkin_time' => null
            ]);

            \Log::info('✅ New Attendance Created', [
                'attendance_id' => $newAttendance->id
            ]);
        }

    } elseif ($request->status === 'rejected') {

        Attendance::updateOrCreate(
            [
                'user_id' => $leave->user_id,
                'attendance_date' => $leave->leave_date
            ],
            [
                'company_id' => $leave->company_id ?? 1,
                'branch_id' => $leave->branch_id ?? 1,
                'type' => 'ABSENT'
            ]
        );

        \Log::info('✅ Attendance Marked As ABSENT', [
            'user_id' => $leave->user_id,
            'date' => $leave->leave_date
        ]);
    }

    /*
    |--------------------------------------------------------------
    | 🔔 NOTIFICATION
    |--------------------------------------------------------------
    */
    try {

        $this->sendNotification(new Request([
            'user_id' => $leave->user_id,
            'title'   => 'Leave ' . ucfirst($request->status),
            'message' => "Your leave request on {$leave->leave_date} has been {$request->status}",
            'notification_type' => 'leave_status',
            'notification_type_id' => $leave->id,
            'content' => $leave->leave_type
        ]));

        \Log::info('✅ Notification Sent', [
            'leave_id' => $leave->id
        ]);

    } catch (\Exception $e) {

        \Log::error('❌ Notification failed', [
            'error' => $e->getMessage()
        ]);
    }

    return response()->json([
        'success' => true,
        'message' => 'Leave status updated successfully',
        'leave_id' => $leave->id,
        'status' => $leave->status
    ]);
}

public function updateLeaveStatusmobile(Request $request)
{
    \Log::info('📥 Update Leave Status API called', $request->all());

    $user = $request->user();

    // ❌ Only admin
    if (!$user || $user->role_id != 1) {
        return response()->json([
            'success' => false,
            'message' => 'Only admin can approve or reject leave'
        ], 403);
    }

    // ✅ Validate
    $request->validate([
        'id' => 'required|exists:leaves,id',
        'status' => 'required|in:pending,approved,rejected'
    ]);

    $leave = Leave::find($request->id);

    if (!$leave) {
        return response()->json([
            'success' => false,
            'message' => 'Leave not found'
        ], 404);
    }

    // ✅ Update leave status
   $leave->status = $request->status;

// ✅ Store approved/rejected by admin user id
$leave->approved_by = $user->id;
$leave->approved_at = now();

$leave->save();
    \Log::info('✅ Leave status updated', [
        'leave_id' => $leave->id,
        'status' => $leave->status
    ]);

    /*
    |--------------------------------------------------------------------------
    | ✅ ONLY APPROVED → UPDATE ATTENDANCE
    |--------------------------------------------------------------------------
    */
    if ($request->status === 'approved') {

        $attendanceType = $leave->leave_type;

        // ✅ HALF DAY OVERRIDE
        if ($leave->duration == 0.5) {
            $attendanceType = 'HALFDAY';
        }

        $attendance = Attendance::where('user_id', $leave->user_id)
            ->where('attendance_date', $leave->leave_date)
            ->first();

        if ($attendance) {

            if ($attendance->check_in) {

                $attendance->type = $attendanceType;

                // 🔥 FULL DAY RESET
                if ($leave->duration == 1) {
                    $attendance->late_minutes = 0;
                    $attendance->late_checkin_time = null;
                    $attendance->worked_hours = null;
                    $attendance->remaining_hours = null;
                    $attendance->overtimed_hours = null;
                }

                // 🔥 HALF DAY MORNING → remove late
                if ($leave->duration == 0.5 && $leave->half_day == 'morning') {
                    $attendance->late_minutes = 0;
                    $attendance->late_checkin_time = null;
                }

                // ✅ NEW: HALF DAY AFTERNOON → REMOVE REMAINING HOURS
                if ($leave->duration == 0.5 && $leave->half_day == 'afternoon') {
                    $attendance->remaining_hours = '00:00';
                }

                $attendance->save();

            } else {

                $attendance->update([
                    'company_id' => $leave->company_id ?? 1,
                    'branch_id' => $leave->branch_id ?? 1,
                    'check_in' => null,
                    'check_out' => null,
                    'type' => $attendanceType,
                    'auto_checkout' => 'no',
                    'late_minutes' => 0,
                    'late_checkin_time' => null,
                    'worked_hours' => null,
                    'remaining_hours' => null,
                    'overtimed_hours' => null,
                ]);
            }

        } else {

            Attendance::create([
                'user_id' => $leave->user_id,
                'attendance_date' => $leave->leave_date,
                'company_id' => $leave->company_id ?? 1,
                'branch_id' => $leave->branch_id ?? 1,
                'type' => $attendanceType,
                'auto_checkout' => 'no',
                'late_minutes' => 0,
                'late_checkin_time' => null
            ]);
        }

        \Log::info('📊 Attendance updated (APPROVED)', [
            'user_id' => $leave->user_id,
            'date' => $leave->leave_date,
            'type' => $attendanceType
        ]);

    } elseif ($request->status === 'rejected') {

        Attendance::updateOrCreate(
            [
                'user_id' => $leave->user_id,
                'attendance_date' => $leave->leave_date
            ],
            [
                'company_id' => $leave->company_id ?? 1,
                'branch_id' => $leave->branch_id ?? 1,
                'type' => 'ABSENT'
            ]
        );
    }

    // 🔔 Notify employee
    try {
        $employee = $leave->user;

        if ($employee) {
            $this->sendNotification(new Request([
                'user_id' => $employee->id,
                'title' => 'Leave ' . ucfirst($request->status),
                'message' => "Your leave request on {$leave->leave_date} has been {$request->status}",
                'notification_type' => 'leave_status',
                'notification_type_id' => $leave->id,
            ]));
        }
    } catch (\Exception $e) {
        \Log::error('❌ Notification failed', [
            'error' => $e->getMessage()
        ]);
    }

    return response()->json([
        'success' => true,
        'message' => 'Leave status updated successfully',
        'leave_id' => $leave->id,
        'status' => $leave->status
    ]);
}
public function sendNotification(Request $request)
{
    \Log::info('📥 Send Notification API called', $request->all());

    $request->validate([
        'user_id' => 'required|integer', // The employee who checked in
        'title'   => 'required|string',
        'message' => 'required|string',
        'notification_type'    => 'nullable|string',
        'notification_type_id' => 'nullable|integer',
        'content' => 'nullable|string',
        'image'   => 'nullable|string',
    ]);

    $userId = $request->user_id;

    // Fetch user details
    $user = User::find($userId);
    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ], 404);
    }

    // Prepare payload
    $payload = [
        'title'                => $request->title,
        'message'              => $request->message,
        'notification_type'    => $request->notification_type ?? 'general',
        'notification_type_id' => $request->notification_type_id ?? 0,
        'content'              => $request->content ?? '',
        'image'                => $request->image ,
    ];

    // Fetch all FCM tokens for this user
    $tokens = \DB::table('user_devices')
        ->where('user_id', $userId)
        ->whereNotNull('fcm_token')
        ->pluck('fcm_token')
        ->unique()
        ->toArray();

    if (empty($tokens)) {
        return response()->json([
            'success' => false,
            'message' => 'No FCM tokens found for this user'
        ]);
    }

    $sent = 0;
    $failed = [];

    // Send notification
    foreach ($tokens as $token) {
        try {
            $this->sendPushNotification($payload, $token);
            $sent++;
        } catch (\Exception $e) {
            $failed[] = [
                'token' => $token,
                'error' => $e->getMessage()
            ];

            if (str_contains($e->getMessage(), 'UNREGISTERED')) {
                \DB::table('user_devices')->where('fcm_token', $token)->delete();
            }
        }
    }

    return response()->json([
        'success'      => true,
        'sent_count'   => $sent,
        'failed_count' => count($failed),
        'failed_tokens'=> $failed
    ]);
}

private function sendPushNotification($payload, $fcmToken)
{
    $projectId = 'mps-mykonnect';
    $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

    $accessToken = $this->getAccessToken();

    // Ensure payload values
    $image = $payload['image'];

    $data = [
        "message" => [
            "token" => $fcmToken,
            "notification" => [
                "title" => $payload['title'],
                "body"  => $payload['message'],
                "image" => $image
            ],
            "android" => [
                "priority" => "high"
            ],
            "apns" => [
                "payload" => [
                    "aps" => [
                        "mutable-content" => 1
                    ]
                ],
                "fcm_options" => [
                    "image" => $image
                ]
            ],
            "data" => [
                "notification_type"    => $payload['notification_type'] ?? 'general',
                "notification_type_id" => (string)($payload['notification_type_id'] ?? 0),
                "content"              => $payload['content'] ?? ''
            ]
        ]
    ];

    \Log::info('📤 Sending FCM Notification', [
        'token' => $fcmToken,
        'payload' => $data
    ]);

    $response = \Http::withHeaders([
        'Authorization' => 'Bearer ' . $accessToken,
        'Content-Type'  => 'application/json'
    ])->post($url, $data);

    \Log::info('📨 FCM Response', [
        'token'      => $fcmToken,
        'status'     => $response->status(),
        'body'       => $response->body(),
        'successful' => $response->successful()
    ]);

    if (!$response->successful()) {
        throw new \Exception('FCM request failed: ' . $response->body());
    }

    return $response->json();
}
private function getAccessToken()
{
    $client = new \Google_Client();
    $client->setAuthConfig(storage_path('app/firebase_credentials.json'));
    $client->addScope('https://www.googleapis.com/auth/firebase.messaging');

    $token = $client->fetchAccessTokenWithAssertion();

    if (!isset($token['access_token'])) {
        throw new \Exception('Unable to generate Firebase access token');
    }

    return $token['access_token'];
}
}