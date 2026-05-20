<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Support\Facades\DB;
 use Carbon\Carbon;
use App\Models\Attendance;


class HolidayController extends Controller
{

    /* ============================
       API SECTION
    ============================ */

    // Create Holiday API

public function createHoliday(Request $request)
{
    $request->validate([
        'title' => 'required|string',
        'holiday_date' => 'required|date',
        'description' => 'nullable|string',
        'type' => 'nullable|in:L-H,C-H,W-H'
    ]);

    \Log::info('🚀 Create Holiday API START', [
        'request' => $request->all()
    ]);

    $holidayDate = $request->holiday_date;

    // ❌ BLOCK: Past + Today
    // if (Carbon::parse($holidayDate)->lte(Carbon::today())) {

    //     \Log::warning('❌ Holiday Blocked - Past/Today', [
    //         'date' => $holidayDate
    //     ]);

    //     return response()->json([
    //         'success' => false,
    //         'message' => 'You can only create holidays for future dates'
    //     ], 422);
    // }

    // ❌ BLOCK: Already checked-in
    $alreadyCheckedIn = Attendance::whereDate('attendance_date', $holidayDate)
        ->whereNotNull('check_in')
        ->exists();

    if ($alreadyCheckedIn) {

        \Log::warning('❌ Holiday Blocked - Employee Already Checked In', [
            'date' => $holidayDate
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Cannot create holiday. Employees already checked in'
        ], 422);
    }

    // ✅ Get company & branch from active employee
    $baseUser = User::where('role_id', 2)
        ->where('status', 1)
        ->where('employee_status', 'working')
        ->first();

    if (!$baseUser) {
        return response()->json([
            'success' => false,
            'message' => 'No active employees found'
        ], 404);
    }

    $companyId = $baseUser->company_id;
    $branchId  = $baseUser->branch_id;

    \Log::info('🏢 Company & Branch Auto Detected', [
        'company_id' => $companyId,
        'branch_id' => $branchId
    ]);

    // ✅ CREATE HOLIDAY
    $holiday = Holiday::create([
        'title' => $request->title,
        'holiday_date' => $holidayDate,
        'description' => $request->description,
        'company_id' => $companyId,
        'branch_id' => $branchId,
        'type' => $request->type
    ]);

    \Log::info('📅 Holiday Created', [
        'holiday_id' => $holiday->id
    ]);

    // ✅ INSERT ATTENDANCE FOR ALL EMPLOYEES
    if ($request->type) {

        $users = User::where('role_id', 2)
            ->where('status', 1)
            ->where('employee_status', 'working')
            ->where('company_id', $companyId)
            ->where('branch_id', $branchId)
            ->get();

        \Log::info('👥 Employees Found', [
            'count' => $users->count()
        ]);

        foreach ($users as $user) {

            Attendance::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'attendance_date' => $holidayDate,
                ],
                [
                    'company_id' => $companyId,
                    'branch_id'  => $branchId,
                    'type'       => $request->type, // L-H / C-H / W-H
                    'check_in'   => null,
                    'check_out'  => null,
                    'auto_checkout' => 'no'
                ]
            );
        }

        \Log::info('✅ Attendance Insert Completed');
    }

    // ✅ FINAL RESPONSE
    return response()->json([
        'success' => true,
        'message' => 'Holiday created successfully',
        'data' => $holiday
    ]);
}


public function sendHolidayNotification(Request $request)
{

    $request->validate([
        'id' => 'required|exists:holidays,id'
    ]);

    try {

        // ✅ 1. Get holiday
        $holiday = Holiday::find($request->id);

        if (!$holiday) {
            return response()->json([
                'success' => false,
                'message' => 'Holiday not found'
            ], 404);
        }

        // ✅ 2. Get all employees (role = 2)
        $userIds = User::where('role_id', 2)->pluck('id');

        // ✅ 3. Get FCM tokens
        $tokens = \DB::table('user_devices')
            ->whereIn('user_id', $userIds)
            ->whereNotNull('fcm_token')
            ->pluck('fcm_token')
            ->unique()
            ->toArray();

        if (empty($tokens)) {
            return response()->json([
                'success' => false,
                'message' => 'No FCM tokens found'
            ]);
        }

        // ✅ 4. Prepare message from holiday
        $payload = [
            'title' => '🎉 Holiday: ' . $holiday->title,
            'message' => 'Holiday on ' . $holiday->holiday_date,
            'notification_type' => 'holiday',
            'notification_type_id' => $holiday->id,
            'content' => $holiday->description ?? '',
            'image' => null
        ];

        $sent = 0;
        $failed = [];

        // ✅ 5. Send notification
        foreach ($tokens as $token) {
            try {
                $this->sendPushNotification($payload, $token);
                $sent++;
            } catch (\Exception $e) {

                $failed[] = [
                    'token' => $token,
                    'error' => $e->getMessage()
                ];

                // Remove invalid token
                if (str_contains($e->getMessage(), 'UNREGISTERED')) {
                    \DB::table('user_devices')
                        ->where('fcm_token', $token)
                        ->delete();
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Holiday notification sent successfully',
            'holiday' => [
                'title' => $holiday->title,
                'date' => $holiday->holiday_date
            ],
            'total_tokens' => count($tokens),
            'sent_count' => $sent,
            'failed_count' => count($failed)
        ]);

    } catch (\Exception $e) {

        \Log::error('❌ Holiday Notification Error', [
            'message' => $e->getMessage()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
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

    // \Log::info('📤 Sending FCM Notification', [
    //     'token' => $fcmToken,
    //     'payload' => $data
    // ]);

    $response = \Http::withHeaders([
        'Authorization' => 'Bearer ' . $accessToken,
        'Content-Type'  => 'application/json'
    ])->post($url, $data);

    // \Log::info('📨 FCM Response', [
    //     'token'      => $fcmToken,
    //     'status'     => $response->status(),
    //     'body'       => $response->body(),
    //     'successful' => $response->successful()
    // ]);

    if (!$response->successful()) {
        throw new \Exception('FCM request failed: ' . $response->body());
    }

    return $response->json();
}
    // List Holidays API
  public function listHoliday(Request $request)
{
    $month = $request->month ?? now()->month;
    $year  = $request->year ?? now()->year;

    $holidays = Holiday::whereMonth('holiday_date', $month)
        ->whereYear('holiday_date', $year)
        ->orderBy('holiday_date', 'asc')
        ->get(['id','title','holiday_date','description','type']); // ✅ include type

    return response()->json([
        'success' => true,
        'month'   => $month,
        'year'    => $year,
        'data'    => $holidays
    ]);
}

public function deleteHoliday($id)
{
    try {

        $holiday = Holiday::find($id);

        if (!$holiday) {
            return response()->json([
                'success' => false,
                'message' => 'Holiday not found'
            ], 404);
        }

        // ✅ Store holiday date before delete
        $holidayDate = $holiday->holiday_date;

        // ================= DELETE ATTENDANCE =================
        $deletedAttendance = Attendance::whereDate('attendance_date', $holidayDate)
            ->whereIn('type', ['L-H', 'C-H', 'W-H'])
            ->delete();

        \Log::info('🗑 Holiday related attendance deleted', [
            'date' => $holidayDate,
            'deleted_count' => $deletedAttendance
        ]);

        // ================= DELETE HOLIDAY =================
        $holiday->delete();

        return response()->json([
            'success' => true,
            'message' => 'Holiday and related attendance deleted successfully',
            'deleted_attendance_count' => $deletedAttendance
        ]);

    } catch (\Exception $e) {

        \Log::error('❌ Delete Holiday Error', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}
    // Update Holiday API
    public function updateHoliday(Request $request, $id)
    {
        $holiday = Holiday::find($id);

        if(!$holiday){
            return response()->json([
                'success'=>false,
                'message'=>'Holiday not found'
            ]);
        }

        $holiday->update([
            'title'=>$request->title,
            'holiday_date'=>$request->holiday_date,
            'description'=>$request->description
        ]);

        return response()->json([
            'success'=>true,
            'message'=>'Holiday updated successfully',
            'data'=>$holiday
        ]);
    }


    // Delete Holiday API
    // public function deleteHoliday($id)
    // {
    //     $holiday = Holiday::find($id);

    //     if(!$holiday){
    //         return response()->json([
    //             'success'=>false,
    //             'message'=>'Holiday not found'
    //         ]);
    //     }

    //     $holiday->delete();

    //     return response()->json([
    //         'success'=>true,
    //         'message'=>'Holiday deleted successfully'
    //     ]);
    // }
    
public function storeNotification(Request $request)
{
    $request->validate([
        'title' => 'required|string|max:255',
        'desc'  => 'required|string',
        'type'  => 'nullable|string|max:50',
    ]);

    try {

        // ✅ Check duplicate
        $exists = DB::table('notifications')
            ->where('title', $request->title)
            ->where('description', $request->desc)
            ->whereBetween('created_at', [
                now()->subMinute(),
                now()
            ])
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Duplicate notification already exists'
            ], 409);
        }

        // ✅ Image Upload Logic
        $imagePath = null;

        // if ($request->hasFile('image')) {
        //     $file = $request->file('image');

        //     // unique filename
        //     $filename = time() . '_' . $file->getClientOriginalName();

        //     // store in public/storage/notifications
        //     $imagePath = $file->storeAs('notifications', $filename, 'public');
        // }

        // ✅ Insert
        $id = DB::table('notifications')->insertGetId([
            'title'       => $request->title,
            'description' => $request->desc,
            'type'        => $request->type,
            // 'image'       => $imagePath, // ✅ save image path
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification created successfully',
            'data' => [
                'id'          => $id,
                'title'       => $request->title,
                'description' => $request->desc,
                'type'        => $request->type,
                // 'image'       => $imagePath ? asset('storage/app/public/' . $imagePath) : null, // ✅ full URL
                'created_at'  => now()->format('Y-m-d H:i:s')
            ]
        ]);

    } catch (\Exception $e) {

        \Log::error('❌ Notification Error', ['error' => $e->getMessage()]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}

public function notificationList(Request $request)
{

    try {

        $month = $request->month ?? now()->month;
        $year  = $request->year ?? now()->year;

        $query = DB::table('notifications')
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year);

        // ✅ Optional: filter by type (date or category)
        if ($request->type) {
            $query->where('type', $request->type);
        }

        $notifications = $query
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'description' => $item->description,
                    'type' => $item->type, // ✅ added
                    'date' => date('Y-m-d', strtotime($item->created_at)),
                    'time' => date('h:i A', strtotime($item->created_at)),
                ];
            });

        return response()->json([
            'success' => true,
            'month' => (int)$month,
            'year' => (int)$year,
            'count' => $notifications->count(),
            'data' => $notifications
        ]);

    } catch (\Exception $e) {


        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}

public function deleteNotification(Request $request)
{
    try {
        // ✅ Validate ID from query param
        $request->validate([
            'id' => 'required|integer'
        ]);

        $notification = DB::table('notifications')
            ->where('id', $request->id)
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found'
            ], 404);
        }

        // ✅ Delete
        DB::table('notifications')
            ->where('id', $request->id)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted successfully'
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}

public function sendNotificationById(Request $request)
{
    $request->validate([
        'id' => 'required|exists:notifications,id'
    ]);

    try {

        // ================= GET NOTIFICATION =================
        $notification = DB::table('notifications')
            ->where('id', $request->id)
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found'
            ], 404);
        }

        // ================= GET USERS =================
        $userIds = User::where('role_id', 2)->pluck('id');

        if ($userIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No users found'
            ]);
        }

        // ================= GET TOKENS =================
        $tokens = DB::table('user_devices')
            ->whereIn('user_id', $userIds)
            ->whereNotNull('fcm_token')
            ->pluck('fcm_token')
            ->unique()
            ->values()
            ->toArray();

        if (empty($tokens)) {
            return response()->json([
                'success' => false,
                'message' => 'No FCM tokens found'
            ]);
        }

        // ================= IMAGE SAFE =================
        $imageUrl = null;

        if (isset($notification->image) && !empty($notification->image)) {
            $imageUrl = asset('storage/' . $notification->image);
        }

        // ================= PAYLOAD =================
        $payload = [
            'title' => $notification->title ?? '',
            'message' => $notification->description ?? '',
            'notification_type' => $notification->type ?? 'general',
            'notification_type_id' => $notification->id,
            'content' => $notification->description ?? '',
            'image' => $imageUrl
        ];

        $sent = 0;
        $failed = [];

        // ================= SEND LOOP =================
        foreach ($tokens as $token) {

            try {
                $this->sendPushNotification($payload, $token);
                $sent++;

            } catch (\Exception $e) {

                $failed[] = [
                    'token' => $token,
                    'error' => $e->getMessage()
                ];

                // Remove invalid token
                if (str_contains($e->getMessage(), 'UNREGISTERED')) {
                    DB::table('user_devices')
                        ->where('fcm_token', $token)
                        ->delete();
                }
            }
        }

        // ================= RESPONSE =================
        return response()->json([
            'success' => true,
            'message' => 'Notification sent successfully',
            'notification' => [
                'id' => $notification->id,
                'title' => $notification->title,
                'description' => $notification->description,
                'type' => $notification->type
            ],
            'total_tokens' => count($tokens),
            'sent_count' => $sent,
            'failed_count' => count($failed),
            'failed_tokens' => $failed
        ]);

    } catch (\Exception $e) {

        Log::error('❌ Notification Send Error', [
            'message' => $e->getMessage(),
            'line' => $e->getLine()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}

public function sendInstantNotification(Request $request)
{

    $request->validate([
        'title' => 'required|string|max:255',
        'desc' => 'required|string',
        'type' => 'nullable|string|max:50'
    ]);

    try {

        // ✅ 1. Get all employees
        $userIds = User::where('role_id', 2)->pluck('id');

        if ($userIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No users found'
            ]);
        }

        // ✅ 2. Get FCM tokens
        $tokens = DB::table('user_devices')
            ->whereIn('user_id', $userIds)
            ->whereNotNull('fcm_token')
            ->pluck('fcm_token')
            ->unique()
            ->values()
            ->toArray();

        if (empty($tokens)) {
            return response()->json([
                'success' => false,
                'message' => 'No FCM tokens found'
            ]);
        }

        // ✅ 3. Prepare payload (from request directly)
        $payload = [
            'title' => $request->title,
            'message' => $request->desc,
            'notification_type' => $request->type ?? 'general',
            'notification_type_id' => null, // no DB ID
            'content' => $request->desc,
            'image' => null
        ];

        $sent = 0;
        $failed = [];

        // ✅ 4. Send notifications
        foreach ($tokens as $token) {
            try {
                $this->sendPushNotification($payload, $token);
                $sent++;

            } catch (\Exception $e) {

                $failed[] = [
                    'token' => $token,
                    'error' => $e->getMessage()
                ];

                // ❌ Remove invalid tokens
                if (str_contains($e->getMessage(), 'UNREGISTERED')) {
                    DB::table('user_devices')
                        ->where('fcm_token', $token)
                        ->delete();
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Instant notification sent successfully',
            'request_data' => [
                'title' => $request->title,
                'description' => $request->desc,
                'type' => $request->type
            ],
            'total_tokens' => count($tokens),
            'sent_count' => $sent,
            'failed_count' => count($failed),
            'failed_tokens' => $failed
        ]);

    } catch (\Exception $e) {

        \Log::error('❌ Instant Notification Error', [
            'message' => $e->getMessage()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}
}