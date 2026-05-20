<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AttendancePermission;
// use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use App\Models\User; // <- Add this
use App\Models\Attendance; 
use App\Models\Leave;

use App\Models\Holiday; 
use Illuminate\Support\Facades\Log;

class AttendancePermissionController extends Controller
{


public function applyPermission(Request $request)
{
    $user = auth()->user();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated'
        ], 401);
    }

    $validator = Validator::make($request->all(), [
        'attendance_date' => 'required|date',
        'start_time' => 'required|date_format:g:i A',
        'end_time' => 'required|date_format:g:i A',
        'reason' => 'required|string'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    // ❌ NEW: Leave exists → BLOCK permission
    $leaveExists = Leave::where('user_id', $user->id)
        ->whereDate('leave_date', $request->attendance_date)
        ->exists();

    if ($leaveExists) {
        return response()->json([
            'success' => false,
            'message' => 'Leave already applied on this date. Permission cannot be applied.'
        ], 422);
    }

    try {
        $start = Carbon::createFromFormat('g:i A', $request->start_time);
        $end = Carbon::createFromFormat('g:i A', $request->end_time);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid time format'
        ], 422);
    }

    if ($end <= $start) {
        return response()->json([
            'success' => false,
            'message' => 'End time must be after start time'
        ], 422);
    }

    // ❌ Duplicate permission
    $existingPermission = AttendancePermission::where('user_id', $user->id)
        ->whereDate('attendance_date', $request->attendance_date)
        ->first();

    if ($existingPermission) {
        return response()->json([
            'success' => false,
            'message' => 'You have already applied permission for this date.'
        ], 409);
    }

$permissionMinutes = $start->diffInMinutes($end);

    $permission = AttendancePermission::create([
        'user_id' => $user->id,
        'attendance_date' => $request->attendance_date,
        'start_time' => $start->format('H:i:s'),
        'end_time' => $end->format('H:i:s'),
        'permission_hours' => $permissionMinutes,
        'reason' => $request->reason,
        'status' => 'pending'
    ]);

    // 🔔 Notify admins
    try {
        $admins = User::where('role_id', 1)->get();

        foreach ($admins as $admin) {
            $this->sendNotification(new Request([
                'user_id' => $admin->id,
                'title' => 'Permission Request',
                'message' => "{$user->name} ({$user->empid}) applied permission on {$request->attendance_date} from {$request->start_time} to {$request->end_time}",
                'notification_type' => 'permission',
                'notification_type_id' => $permission->id,
            ]));
        }
    } catch (\Exception $e) {}

    return response()->json([
        'success' => true,
        'message' => 'Permission applied successfully'
    ]);
}

public function monthlyAttendance(Request $request)
{
    $today = Carbon::today()->toDateString();
    $type  = $request->type;

$users = User::where('role_id','!=',1)
        ->where('status', 1) 

    ->select('id','name','empid','profile_img')
    ->get();
    $response = [];

    // EMPLOYEE LIST
    if ($type === 'EMPLOYEE') {

        foreach ($users as $user) {
            $response[] = [
                'empid' => $user->empid,
                'user_name' => $user->name,
                'profile_img' => $user->profile_img 
                    ? url('images/profile/public' . $user->profile_img)
                    : null
            ];
        }

        return response()->json([
            'success' => true,
            'total_employee' => $users->count(),
            'data' => $response
        ]);
    }

    foreach ($users as $user) {

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('attendance_date', $today)
            ->first();

        $checkin = null;
        $checkout = null;
        $status = 'ABSENT';

        if ($attendance) {
            $checkin = $attendance->check_in;
            $checkout = $attendance->check_out;
        }

        // -------- FILTER --------

        // PRESENT
        if ($type == 'PRESENT') {
            if (!$attendance || $attendance->type != 'PRESENT') {
                continue;
            }
            $status = 'PRESENT';
        }

        // ABSENT
        elseif ($type == 'ABSENT') {
            if ($attendance && $attendance->type != 'ABSENT') {
                continue;
            }
            $status = 'ABSENT';
        }
        elseif ($type == 'LEAVE') {
    if (!$attendance || $attendance->type != 'LEAVE') {
        continue;
    }
    $status = 'LEAVE';
}
elseif ($type == 'HALFDAY') {
    if (!$attendance || $attendance->type != 'HALFDAY') {
        continue;
    }
    $status = 'HALFDAY';
}

        // LATE
        elseif ($type == 'LATE') {
            if (!$attendance || $attendance->late_checkin != 1) {
                continue;
            }
            $status = 'LATE';
        }

        $response[] = [
            'empid' => $user->empid,
            'userid' => $user->id,
            'user_name' => $user->name,
            'profile_img' => $user->profile_img 
                ? url('/public/images/profile/' . $user->profile_img) 
                : null,
            'attendance_date' => $today,
            'check_in' => $checkin ?? '--:--:--',
            'check_out' => $checkout ?? '--:--:--',
            'type' => $status
        ];
    }

    return response()->json([
        'success' => true,
        'total_employee' => $users->count(),
        'data' => $response
    ]);
}


public function monthlyAttendanceholiday(Request $request)
{
    $today = Carbon::today()->toDateString();
    $type  = $request->type;

    $users = User::where('role_id','!=',1)
        ->select('id','name','empid','profile_img')
        ->get();

    $response = [];

    // ✅ EMPLOYEE LIST
    if ($type === 'EMPLOYEE') {

        foreach ($users as $user) {
            $response[] = [
                'empid' => $user->empid,
                'user_name' => $user->name,
                'profile_img' => $user->profile_img 
                    ? url('images/profile/public' . $user->profile_img)
                    : null
            ];
        }

        return response()->json([
            'success' => true,
            'total_employee' => $users->count(),
            'data' => $response
        ]);
    }

    foreach ($users as $user) {

        // ✅ USER-WISE HOLIDAY CHECK
        $isHoliday = Holiday::whereDate('holiday_date', $today)
            ->where(function($q) use ($user) {
                $q->whereNull('user_id') // global holiday (optional)
                  ->orWhere('user_id', $user->id); // specific user
            })
            ->exists();

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('attendance_date', $today)
            ->first();

        $checkin = null;
        $checkout = null;
        $status = 'ABSENT';

        if ($attendance) {
            $checkin = $attendance->check_in;
            $checkout = $attendance->check_out;
        }

        // ✅ HOLIDAY FILTER (user-based)
        if ($type == 'HOLIDAY') {
            if (!$isHoliday) {
                continue;
            }
            $status = 'HOLIDAY';
        }

        // ✅ PRESENT
        elseif ($type == 'PRESENT') {
            if (!$attendance || $attendance->type != 'PRESENT') {
                continue;
            }
            $status = 'PRESENT';
        }

        // ✅ ABSENT (skip only if THIS USER has holiday)
        elseif ($type == 'ABSENT') {

            if ($isHoliday) { // 👈 user-specific holiday check
                continue;
            }

            if ($attendance && $attendance->type != 'ABSENT') {
                continue;
            }

            $status = 'ABSENT';
        }

        // ✅ LEAVE
        elseif ($type == 'LEAVE') {
            if (!$attendance || $attendance->type != 'LEAVE') {
                continue;
            }
            $status = 'LEAVE';
        }

        // ✅ HALFDAY
        elseif ($type == 'HALFDAY') {
            if (!$attendance || $attendance->type != 'HALFDAY') {
                continue;
            }
            $status = 'HALFDAY';
        }

        // ✅ LATE
        elseif ($type == 'LATE') {
            if (!$attendance || $attendance->late_checkin != 1) {
                continue;
            }
            $status = 'LATE';
        }

        $response[] = [
            'empid' => $user->empid,
            'userid' => $user->id,
            'user_name' => $user->name,
            'profile_img' => $user->profile_img 
                ? url('/public/images/profile/' . $user->profile_img) 
                : null,
            'attendance_date' => $today,
            'check_in' => $checkin ?? '--:--:--',
            'check_out' => $checkout ?? '--:--:--',
            'type' => $status
        ];
    }

    return response()->json([
        'success' => true,
        'total_employee' => count($response),
        'data' => $response
    ]);
}

public function approvePermission(Request $request, $id)
{
    // ✅ AUTH USER FROM TOKEN
    $authUser = $request->user();

    // ✅ Log API call
    \Log::info('📥 Approve Permission API called', [
        'permission_id' => $id,
        'request_data' => $request->all(),
        'auth_user_id' => $authUser?->id
    ]);

    // ✅ Validate request
    $request->validate([
        'status' => 'required|in:approved,rejected'
    ]);

    // ✅ Find permission
    $permission = AttendancePermission::find($id);

    if (!$permission) {

        \Log::warning('⚠️ Permission not found', [
            'permission_id' => $id
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Permission not found'
        ], 404);
    }

    // ✅ Update status + approved by + approved time
    $permission->status = $request->status;

    // ✅ STORE TOKEN USER ID
    $permission->approved_by = $authUser?->id;

    // ✅ OPTIONAL APPROVED TIME
    $permission->approved_at = now();

    $permission->save();

    \Log::info('✅ Permission Updated', [
        'permission_id' => $permission->id,
        'status' => $permission->status,
        'approved_by' => $permission->approved_by,
        'approved_at' => $permission->approved_at
    ]);

    // =========================================================
    // ✅ REDUCE LATE MINUTES WHEN PERMISSION APPROVED
    // =========================================================

    if ($request->status == 'approved') {

        // ✅ Find attendance for same user & date
        $attendance = Attendance::where('user_id', $permission->user_id)
            ->whereDate('attendance_date', $permission->attendance_date)
            ->first();

        if ($attendance && !empty($attendance->late_checkin_time)) {

            // ================= CURRENT LATE =================

            $lateTime = explode(':', $attendance->late_checkin_time);

            $lateHours = (int) ($lateTime[0] ?? 0);
            $lateMinutes = (int) ($lateTime[1] ?? 0);

            $totalLateMinutes =
                ($lateHours * 60) + $lateMinutes;

            // ================= PERMISSION MINUTES =================

            $permissionMinutes =
                (int) ($permission->permission_hours ?? 0);

            // ================= FINAL LATE =================

            $finalLateMinutes =
                max(0, $totalLateMinutes - $permissionMinutes);

            // ================= CONVERT TO HH:MM =================

            $hours = floor($finalLateMinutes / 60);

            $minutes = $finalLateMinutes % 60;

            $formattedLate =
                str_pad($hours, 2, '0', STR_PAD_LEFT)
                . ':' .
                str_pad($minutes, 2, '0', STR_PAD_LEFT);

            // ================= UPDATE ATTENDANCE =================

            $attendance->update([
                'late_checkin_time' => $formattedLate
            ]);

            \Log::info('✅ Late minutes adjusted after permission approval', [
                'attendance_id' => $attendance->id,
                'old_late' => $attendance->late_checkin_time,
                'permission_minutes' => $permissionMinutes,
                'new_late' => $formattedLate
            ]);
        }
    }

    // ✅ Send notification
    try {

        $employeeId = $permission->user_id;

        // ✅ Safe admin name
        $adminName = optional($authUser)->name ?? 'Admin';

        if ($employeeId) {

            $this->sendNotification(new Request([
                'user_id' => $employeeId,
                'title' => 'Permission ' . ucfirst($request->status),
                'message' => "Your permission request on {$permission->attendance_date} from {$permission->start_time} to {$permission->end_time} has been {$request->status} by {$adminName}",
                'notification_type' => 'permission_status',
                'notification_type_id' => $permission->id,
            ]));
        }

    } catch (\Exception $e) {

        \Log::error('❌ Permission notification failed', [
            'permission_id' => $permission->id,
            'error' => $e->getMessage()
        ]);
    }

    // ✅ Final log
    \Log::info('✅ Permission status updated', [
        'permission_id' => $permission->id,
        'new_status' => $permission->status
    ]);

    // ✅ Response
    return response()->json([
        'success' => true,
        'message' => 'Permission status updated successfully',
        'status' => $permission->status
    ]);
}

public function approvePermissionmobile(Request $request)
{
    $user = $request->user(); // Admin user from token

    // Only admin can approve
    if (!$user || $user->role_id != 1) {
        return response()->json([
            'success' => false,
            'message' => 'Only admin can approve permission'
        ], 403);
    }

    // Validate request
    $request->validate([
        'id' => 'required|integer|exists:attendance_permissions,id',
        'status' => 'required|string|in:approved,rejected,pending',
    ]);

    $permission = AttendancePermission::find($request->id);

    // Update status
    $permission->update([
    'status'      => $request->status,
    'approved_by' => $user->id,   // token user id
    'approved_at' => now(),       // approval time
]);

    // =========================================================
    // ✅ REDUCE LATE MINUTES WHEN PERMISSION APPROVED
    // =========================================================

    if ($request->status == 'approved') {

        // ✅ Find attendance for same user & date
        $attendance = Attendance::where('user_id', $permission->user_id)
            ->whereDate('attendance_date', $permission->attendance_date)
            ->first();

        if ($attendance && !empty($attendance->late_checkin_time)) {

            // ================= CURRENT LATE =================

            $lateTime = explode(':', $attendance->late_checkin_time);

            $lateHours = (int) ($lateTime[0] ?? 0);
            $lateMinutes = (int) ($lateTime[1] ?? 0);

            $totalLateMinutes =
                ($lateHours * 60) + $lateMinutes;

            // ================= PERMISSION MINUTES =================

            $permissionMinutes =
                (int) ($permission->permission_hours ?? 0);

            // ================= FINAL LATE =================

            $finalLateMinutes =
                max(0, $totalLateMinutes - $permissionMinutes);

            // ================= CONVERT TO HH:MM =================

            $hours = floor($finalLateMinutes / 60);

            $minutes = $finalLateMinutes % 60;

            $formattedLate =
                str_pad($hours, 2, '0', STR_PAD_LEFT)
                . ':' .
                str_pad($minutes, 2, '0', STR_PAD_LEFT);

            // ================= UPDATE ATTENDANCE =================

            $attendance->update([
                'late_checkin_time' => $formattedLate
            ]);
        }
    }

    // Send notification to the employee who applied permission
    try {

        $employee = $permission->user;

        if ($employee) {

            $notificationRequest = new Request([
                'user_id' => $employee->id,
                'title' => 'Permission ' . ucfirst($request->status),
                'message' => "Your permission request on {$permission->attendance_date} from {$permission->start_time} to {$permission->end_time} has been {$request->status} by {$user->name}",
                'notification_type' => 'permission_status',
                'notification_type_id' => $permission->id,
            ]);

            $this->sendNotification($notificationRequest);
        }

    } catch (\Exception $e) {
        // Silent fail
    }

    return response()->json([
        'success' => true,
        'message' => 'Permission status updated successfully',
        'data' => $permission
    ]);
}

    // =========================
    // List Permissions
    // =========================



public function listPermissions(Request $request)
{
    $user = $request->user();

    $month = $request->month ?? Carbon::now()->month;
    $year  = $request->year ?? Carbon::now()->year;

    $query = AttendancePermission::whereMonth('attendance_date', $month)
        ->whereYear('attendance_date', $year);

    if ($user->role_id != 1) {
        $query->where('user_id', $user->id);
    }

    $permissions = $query->latest()->get();

    return response()->json([
        'success' => true,
        'month' => Carbon::create()->month($month)->format('F') . ' ' . $year,
        'data' => $permissions
    ]);
}
public function listPermissionsadmin(Request $request)
{
    $user = $request->user();

    // ✅ Load user + approved user
    $query = AttendancePermission::with([
        'user',
        'approvedUser'
    ])->latest();

    // ✅ Employee → only own permissions
    if ($user->role_id != 1) {
        $query->where('user_id', $user->id);
    }

    $permissions = $query->get();

    $data = $permissions->map(function ($permission) {
        return [

            'id' => $permission->id,
            'user_id' => $permission->user_id,

            'attendance_date' => $permission->attendance_date,
            'start_time' => $permission->start_time,
            'end_time' => $permission->end_time,

            'permission_hours' => $permission->permission_hours,

            'reason' => $permission->reason,
            'status' => $permission->status,

            'approved_by' => $permission->approved_by,
            'approved_at' => $permission->approved_at,

            'created_at' => $permission->created_at,
            'updated_at' => $permission->updated_at,

            // ✅ Employee Details
            'user_name' => $permission->user->name ?? null,
            'user_position' => $permission->user->position ?? null,
            'empid' => $permission->user->empid ?? null,

            // ✅ Approved User Details
            'approved_name' => $permission->approvedUser->name ?? null,
            'approved_position' => $permission->approvedUser->position ?? null,

        ];
    });

    return response()->json([
        'success' => true,
        'data' => $data
    ]);
}
public function listPermissionsweb(Request $request)
{
    // ✅ Convert to integer
    $month = $request->month ? (int)$request->month : now()->month;
    $year  = $request->year ? (int)$request->year : now()->year;

    $permissions = AttendancePermission::with([
            'user:id,name,empid,position',
            'approvedUser:id,name,position'
        ])
        ->whereMonth('attendance_date', $month)
        ->whereYear('attendance_date', $year)
        ->latest()
        ->get()
        ->map(function ($item) {

            return [

                'id' => $item->id,
                'user_id' => $item->user_id,

                'attendance_date' => $item->attendance_date,

                'start_time' => $item->start_time,
                'end_time' => $item->end_time,

                'permission_hours' => $item->permission_hours,

                'reason' => $item->reason,
                'status' => $item->status,

                'approved_at' => $item->approved_at,

                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,

                // Employee Details
                'name' => $item->user->name ?? null,
                'empid' => $item->user->empid ?? null,
                'position' => $item->user->position ?? null,

                // Approved User Details
                'approved_by' => $item->approvedUser->name ?? null,
                'approved_position' => $item->approvedUser->position ?? null,

            ];
        });

    return response()->json([
        'success' => true,

        'month' => \Carbon\Carbon::create()
                    ->month($month)
                    ->format('F') . ' ' . $year,

        'total_permissions' => $permissions->count(),

        'data' => $permissions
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