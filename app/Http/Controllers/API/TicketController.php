<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Ticket;
use Illuminate\Support\Facades\Validator;
    use App\Models\User;
use App\Models\Attendance;
use Carbon\Carbon;


class TicketController extends Controller
{
    // ✅ Create Ticket
 public function createTicket(Request $request)
{
    $validator = Validator::make($request->all(), [
        'user_id' => 'required|exists:users,id',
        'date'    => 'required|date',
        'type'    => 'required|in:clock_in,clock_out',
        'time'    => 'required',
        'reason'  => 'required|string'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    // ✅ 1. Prevent duplicate same type (no 2 check-in / no 2 check-out)
    $existingType = Ticket::where('user_id', $request->user_id)
        ->where('date', $request->date)
        ->where('type', $request->type)
        ->first();

    if ($existingType) {
        return response()->json([
            'success' => false,
            'message' => "Already created {$request->type} ticket for this date"
        ], 400);
    }

    // ✅ 2. Check attendance
    $attendance = Attendance::where('user_id', $request->user_id)
        ->where('attendance_date', $request->date)
        ->first();

    if ($attendance) {

        if ($request->type == 'clock_in' && $attendance->check_in) {
            return response()->json([
                'success' => false,
                'message' => 'Already checked in for this date'
            ], 400);
        }

        if ($request->type == 'clock_out' && $attendance->check_out) {
            return response()->json([
                'success' => false,
                'message' => 'Already checked out for this date'
            ], 400);
        }
    }

    // ✅ Create ticket
    $ticket = Ticket::create([
        'user_id' => $request->user_id,
        'date'    => $request->date,
        'time'    => $request->time,
        'type'    => $request->type,
        'reason'  => $request->reason,
        'status'  => 'pending'
    ]);
    // =====================================================
// 🔥 SEND NOTIFICATION TO ADMIN
// =====================================================

// Get all admins (role_id = 1)
$admins = User::where('role_id', 1)->pluck('id');

foreach ($admins as $adminId) {
    $this->sendNotification(new Request([
        'user_id' => $adminId,
        'title'   => 'New Ticket Request',
        'message' => "New {$request->type} ticket created",
        'notification_type' => 'ticket',
        'notification_type_id' => $ticket->id,
        'content' => $request->reason
    ]));
}

    return response()->json([
        'success' => true,
        'message' => 'Ticket created successfully',
        'data' => $ticket
    ], 201);
}

    // ✅ Get All Tickets
  public function listTickets(Request $request)
{
    $query = Ticket::with('user:id,name')
        ->select('id', 'user_id', 'date', 'reason', 'status', 'type', 'time');

    // ✅ Apply user filter only if provided
    if ($request->filled('user_id')) {
        $query->where('user_id', $request->user_id);
    }

    // ✅ Apply year filter (optional)
    if ($request->filled('year')) {
        $query->whereYear('date', $request->year);
    }

    // ✅ Apply month filter (optional)
    if ($request->filled('month')) {
        $query->whereMonth('date', $request->month);
    }

    $tickets = $query->get();

    return response()->json([
        'success' => true,
        'data' => $tickets
    ]);
}
    // ✅ Get Single Ticket
    public function getTicket($id)
    {
        $ticket = Ticket::with('user:id,name')->find($id);

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $ticket
        ]);
    }

    // ✅ Update Status


public function updateStatus(Request $request)
{
    // ✅ Validate request
    $request->validate([
        'id'     => 'required|exists:tickets,id',
        'status' => 'required|in:pending,approved,rejected'
    ]);

    // ✅ Get logged-in user (Sanctum token)
    $admin = auth()->user();

    if (!$admin || $admin->role_id != 1) {
        return response()->json([
            'success' => false,
            'message' => 'Only admin can update ticket status'
        ], 403);
    }

    // ✅ Find Ticket
    $ticket = Ticket::find($request->id);

    if (!$ticket) {
        return response()->json([
            'success' => false,
            'message' => 'Ticket not found'
        ], 404);
    }

    // ✅ Update status
    $ticket->status = $request->status;
    $ticket->save();

// =====================================================
// 🔥 SEND NOTIFICATION TO EMPLOYEE
// =====================================================

$this->sendNotification(new Request([
    'user_id' => $ticket->user_id,
    'title'   => 'Ticket Status Updated',
    'message' => "Your ticket has been {$request->status}",
    'notification_type' => 'ticket_status',
    'notification_type_id' => $ticket->id,
    'content' => $ticket->reason
]));
    // =====================================================
    // 🔥 APPLY FULL ATTENDANCE LOGIC WHEN APPROVED
    // =====================================================
    if ($request->status === 'approved') {

        $user = User::find($ticket->user_id);
        $date = $ticket->date;

       // ✅ Get or create attendance (WITH company & branch)
$attendance = Attendance::firstOrCreate(
    [
        'user_id' => $user->id,
        'attendance_date' => $date
    ],
    [
        'company_id' => 1,
        'branch_id'  => 1
    ]
);

        // ✅ Shift timing
        $shiftStart = Carbon::createFromFormat('H:i:s', $user->start_time ?? '09:00:00');
        $shiftEnd   = Carbon::createFromFormat('H:i:s', $user->end_time ?? '18:30:00');

        // =====================================================
        // 🔹 CLOCK IN LOGIC
        // =====================================================
        if ($ticket->type === 'clock_in') {

            if (!$attendance->check_in) {

                $checkInTime = Carbon::parse($date . ' ' . $ticket->time);

                // 🔥 Late Calculation
                $shiftStartToday = Carbon::parse($date . ' ' . $shiftStart->format('H:i:s'));

                $lateMinutes = $checkInTime->gt($shiftStartToday)
                    ? $shiftStartToday->diffInMinutes($checkInTime)
                    : 0;

                $lateHours = sprintf(
                    '%02d:%02d',
                    floor($lateMinutes / 60),
                    $lateMinutes % 60
                );

                $attendance->update([
                    'check_in' => $ticket->time,
                    'late_checkin' => $lateMinutes > 0 ? 1 : 0,
                        'late_minutes' => $lateMinutes, // ✅ ADD THIS

                    'late_checkin_time' => $lateHours,
                    'type' => 'PRESENT'
                ]);
            }
        }

        // =====================================================
        // 🔹 CLOCK OUT LOGIC
        // =====================================================
        if ($ticket->type === 'clock_out') {

            if (!$attendance->check_in) {
                return response()->json([
                    'success' => false,
                    'message' => 'Check-in missing, cannot process checkout'
                ], 400);
            }

            if (!$attendance->check_out) {

                $checkinDateTime  = Carbon::parse($date . ' ' . $attendance->check_in);
                $checkoutDateTime = Carbon::parse($date . ' ' . $ticket->time);

                // ❗ Prevent invalid time
                if ($checkoutDateTime->lt($checkinDateTime)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid checkout time'
                    ], 400);
                }

                // 🔥 Worked Time
                $workedMinutes = ceil($checkinDateTime->diffInSeconds($checkoutDateTime) / 60);

                $workedHours = sprintf(
                    '%02d:%02d',
                    floor($workedMinutes / 60),
                    $workedMinutes % 60
                );

                // 🔥 Shift Time
                $shiftMinutes = ceil($shiftStart->diffInSeconds($shiftEnd) / 60);

                // 🔥 Remaining Time
                $remainingMinutes = max($shiftMinutes - $workedMinutes, 0);

                $remainingHours = sprintf(
                    '%02d:%02d',
                    floor($remainingMinutes / 60),
                    $remainingMinutes % 60
                );

                // 🔥 Overtime
                $overtimeMinutes = $workedMinutes > $shiftMinutes
                    ? $workedMinutes - $shiftMinutes
                    : 0;

                $overtimeHours = sprintf(
                    '%02d:%02d',
                    floor($overtimeMinutes / 60),
                    $overtimeMinutes % 60
                );

                $attendance->update([
                    'check_out' => $ticket->time,
                    'worked_hours' => $workedHours,
                    'remaining_hours' => $remainingHours,
                    'overtimed_hours' => $overtimeHours,
                ]);
            }
        }
    }

    // =====================================================
    // ✅ FINAL RESPONSE
    // =====================================================
    return response()->json([
        'success' => true,
        'message' => 'Status updated successfully',
        'data' => $ticket->makeHidden(['created_at', 'updated_at'])
    ]);
}
    
    public function deleteTicket($id)
    {
        $ticket = Ticket::find($id);

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket not found'
            ], 404);
        }

        $ticket->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ticket deleted successfully'
        ]);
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


public function sendNotification(Request $request)
{
    $request->validate([
        'user_id' => 'required|integer',
        'title'   => 'required|string',
        'message' => 'required|string',
        'notification_type'    => 'nullable|string',
        'notification_type_id' => 'nullable|integer',
        'content' => 'nullable|string',
        'image'   => 'nullable|string',
    ]);

    $userId = $request->user_id;

    // Fetch user
    $user = User::find($userId);
    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ], 404);
    }

    // Notification payload
    $payload = [
        'title'                => $request->title,
        'message'              => $request->message,
        'notification_type'    => $request->notification_type ?? 'general',
        'notification_type_id' => $request->notification_type_id ?? 0,
        'content'              => $request->content ?? '',
        'image'                => $request->image,
    ];

    // Get FCM tokens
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

    foreach ($tokens as $token) {
        try {
            $this->sendPushNotification($payload, $token);
            $sent++;
        } catch (\Exception $e) {

            $failed[] = [
                'token' => $token,
                'error' => $e->getMessage()
            ];

            // Remove invalid tokens
            if (str_contains($e->getMessage(), 'UNREGISTERED')) {
                \DB::table('user_devices')
                    ->where('fcm_token', $token)
                    ->delete();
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
}