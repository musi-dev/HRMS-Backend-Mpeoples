<?php
namespace App\Http\Controllers\API;
   
use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController as BaseController;
use App\Http\Resources\UserResource;
use App\Http\Resources\ActivityResource;
use App\Models\User;
use App\Models\Leave;
use App\Models\Holiday;
use App\Models\Usercompany;
use App\Models\Useractivity;
use App\Models\Role;
use App\Models\AttendancePermission;
use App\Models\Attendance;
use Illuminate\Support\Facades\Auth;
use Validator;
use Illuminate\Http\JsonResponse;
   use Carbon\Carbon;
// use App\Models\Attendance;
   use Illuminate\Support\Facades\Mail;
   use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;   
//   use Carbon\Carbon;
use App\Models\Company;
use App\Models\Branch;
use Illuminate\Support\Facades\Http; // ADD THIS LINE
use Illuminate\Support\Facades\Log;
use Google\Client;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class EmployeeController extends BaseController
{
    /**
     * Register api
     *
     * @return \Illuminate\Http\Response
     */


// public function profile(Request $request): JsonResponse
// {
//     \Log::info('👤 Profile API called');

//     $user = $request->user();

//     if (!$user) {
//         return response()->json([
//             'success' => false,
//             'message' => 'Unauthenticated'
//         ], 401);
//     }

//     // Get company
//     $company = \App\Models\Company::where('id', $user->company_id)->first();

//     // Get branch
//     $branch = \App\Models\Branch::where('id', $user->branch_id)->first();

//     return response()->json([
//         'success' => true,
//         'profile' => [

//             // USER BASIC
//             'id' => $user->id,
//             'empid' => $user->empid,
//             'name' => $user->name,
//             'email' => $user->email,
//             'mobile' => $user->mobile,
//             'address' => $user->address,
//             'status' => $user->status,
//             'salary' => $user->salary,
//             'position' => $user->position,
//             'role_id' => $user->role_id,

//             // IMAGE
//             'profile_image' => $user->FullImgPath,

//             // COMPANY
//             'company_id' => $user->company_id,
//             'company_name' => $company->company_name ?? null,

//             // BRANCH
//             'branch_id' => $user->branch_id,
//             'branch_name' => $branch->branch_name ?? null,

//             // SHIFT
//             'start_time' => $user->start_time,
//             'end_time' => $user->end_time,

//             // CREATED
//             'created_at' => $user->created_at,
//             'updated_at' => $user->updated_at
//         ]
//     ]);
// }


public function profile(Request $request): JsonResponse
{
    $user = $request->user();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated'
        ], 401);
    }
    
    // Get company
    $company = \App\Models\Company::where('id', $user->company_id)->first();

//     // Get branch
    $branch = \App\Models\Branch::where('id', $user->branch_id)->first();

    return response()->json([
        'success' => true,
        'message' => 'Profile fetched successfully',
        'user' => [
            'id' => $user->id,
            // 'branch_id' => $user->branch_id,
            'empid' => $user->empid,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at,
            'mobile' => $user->mobile,
            // 'profile_img' => $user->profile_img,
            'address' => $user->address,
            // 'company_id' => $user->company_id,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
            'status' => $user->status,
            // 'FullImgPath' => $user->FullImgPath,
            'salary' => $user->salary,
            'temporary_password' => $user->temporary_password,
            'otp_expires_at' => $user->otp_expires_at,
            'start_time' => $user->start_time,
            'end_time' => $user->end_time,
            'position' => $user->position,
            'role_id' => $user->role_id,
            
         // IMAGE
            'profile_image' => $user->FullImgPath,

            // COMPANY
            // 'company_id' => $user->company_id,
            'company_name' => $company->company_name ?? null,

            // BRANCH
            // 'branch_id' => $user->branch_id,
            'branch_name' => $branch->branch_name ?? null,
            'branch_lat' => $branch->branch_lat ?? null,
            'branch_lon' => $branch->branch_lon ?? null,

        ]
    ]);
}

public function profileuser(Request $request): JsonResponse
{
    $userId = $request->user_id;

    if(!$userId){
        return response()->json([
            'success' => false,
            'message' => 'user_id is required'
        ],400);
    }

    $user = \App\Models\User::find($userId);

    if(!$user){
        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ],404);
    }

    // Get company
    $company = \App\Models\Company::where('id', $user->company_id)->first();

    // Get branch
    $branch = \App\Models\Branch::where('id', $user->branch_id)->first();

    return response()->json([
        'success' => true,
        'message' => 'Profile fetched successfully',
        'user' => [
            'id' => $user->id,
            'empid' => $user->empid,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at,
            'mobile' => $user->mobile,
            'address' => $user->address,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
            'status' => $user->status,
            'salary' => $user->salary,
            'temporary_password' => $user->temporary_password,
            'otp_expires_at' => $user->otp_expires_at,
            'start_time' => $user->start_time,
            'end_time' => $user->end_time,
            'position' => $user->position,
            'role_id' => $user->role_id,

            // Profile Image
            'profile_image' => $user->FullImgPath,

            // Company
            'company_name' => $company->company_name ?? null,

            // Branch
            'branch_name' => $branch->branch_name ?? null,
        ]
    ]);
}

public function updateEmployeeStatus(Request $request): JsonResponse
{
    \Log::info('📥 Update Employee Status API called', ['request' => $request->all()]);

    $userId = $request->user_id;
    $status = $request->status;

    if(!$userId){
        return response()->json([
            'success' => false,
            'message' => 'user_id is required'
        ],400);
    }

    if(!isset($status)){
        return response()->json([
            'success' => false,
            'message' => 'status is required'
        ],400);
    }

    $user = \App\Models\User::find($userId);

    if(!$user){
        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ],404);
    }

    // Update status
    $user->status = $status;
    $user->save();

    return response()->json([
        'success' => true,
        'message' => 'Employee status updated successfully',
        'data' => [
            'user_id' => $user->id,
            'name' => $user->name,
            'status' => $user->status
        ]
    ]);
}

public function attendanceList(Request $request)
{
    if ($request->date) {
        $date  = Carbon::parse($request->date);
        $month = $date->month;
        $year  = $date->year;
    } else {
        $month = Carbon::now()->month;
        $year  = Carbon::now()->year;
    }

    $query = Attendance::select(
        'attendance.id',
        'users.name',
        'attendance.attendance_date',
        'attendance.check_in',
        'attendance.check_out',
        'attendance.late_checkin_time',
        'attendance.late_checkin',
        'attendance.worked_hours',
        'attendance.remaining_hours',
        'attendance.overtimed_hours',
        'attendance.type',

        // ✅ BREAK FIELDS
        'attendance.break_in',
        'attendance.break_out',
        'attendance.total_break_minutes',

        'attendance.selfie_img',
        'attendance.checkout_selfie_img'
    )
    ->join('users', 'users.id', '=', 'attendance.user_id')
    ->where('users.role_id', 2)

    // ✅ ONLY CHECK-IN RECORDS
    ->whereNotNull('attendance.check_in');

    if ($request->date) {
        $query->whereDate('attendance.attendance_date', $request->date);
    } else {
        $query->whereMonth('attendance.attendance_date', $month)
              ->whereYear('attendance.attendance_date', $year);
    }

    $attendance = $query->orderBy('attendance.attendance_date', 'desc')->get();

    // ✅ Convert to full URL
    $attendance->transform(function ($item) {
        $item->selfie_img = $item->selfie_img 
            ? url('storage/app/public/' . $item->selfie_img) 
            : null;

        $item->checkout_selfie_img = $item->checkout_selfie_img 
            ? url('storage/app/public/' . $item->checkout_selfie_img) 
            : null;

        return $item;
    });

    return response()->json([
        'success' => true,
        'month'   => $month,
        'year'    => $year,
        'data'    => $attendance
    ]);
}

public function attendanceListDatewise(Request $request)
{
    $request->validate([
        'start_date' => 'required|date',
        'end_date'   => 'required|date|after_or_equal:start_date'
    ]);

    $startDate = Carbon::parse($request->start_date);
    $endDate   = Carbon::parse($request->end_date);

    $query = Attendance::select(
        'attendance.id',
        'users.name',
        'attendance.attendance_date',
        'attendance.check_in',
        'attendance.check_out',
        'attendance.late_checkin_time',
        'attendance.late_checkin',
        'attendance.worked_hours',
        'attendance.remaining_hours',
        'attendance.overtimed_hours',
        'attendance.type',

        // ✅ BREAK FIELDS
        'attendance.break_in',
        'attendance.break_out',
        'attendance.total_break_minutes',

        'attendance.selfie_img',
        'attendance.checkout_selfie_img'
    )
    ->join('users', 'users.id', '=', 'attendance.user_id')
    ->where('users.role_id', 2)

    // ✅ ONLY CHECK-IN RECORDS
    ->whereNotNull('attendance.check_in')

    // ✅ DATE FILTER
    ->whereBetween('attendance.attendance_date', [
        $startDate->format('Y-m-d'),
        $endDate->format('Y-m-d')
    ]);

    $attendance = $query
        ->orderBy('attendance.attendance_date', 'desc')
        ->get();

    // ✅ Convert to full URL
    $attendance->transform(function ($item) {

        $item->selfie_img = $item->selfie_img
            ? url('storage/app/public/' . $item->selfie_img)
            : null;

        $item->checkout_selfie_img = $item->checkout_selfie_img
            ? url('storage/app/public/' . $item->checkout_selfie_img)
            : null;

        return $item;
    });

    return response()->json([
        'success' => true,
        'start_date' => $request->start_date,
        'end_date'   => $request->end_date,
        'data'       => $attendance
    ]);
}

public function attendanceListRole3(Request $request)
{
    if ($request->date) {
        $date  = Carbon::parse($request->date);
        $month = $date->month;
        $year  = $date->year;
    } else {
        $month = Carbon::now()->month;
        $year  = Carbon::now()->year;
    }

    $query = Attendance::select(
            'attendance.id',
            'users.name',
            'attendance.attendance_date',
            'attendance.check_in',
            'attendance.check_out',
            'attendance.late_checkin_time',
            'attendance.late_checkin',
            'attendance.worked_hours',
            'attendance.remaining_hours',
            'attendance.overtimed_hours',
            'attendance.type',
             'attendance.selfie_img',              
            'attendance.checkout_selfie_img'      
            )
        ->join('users', 'users.id', '=', 'attendance.user_id')
        ->where('users.role_id', 3); // ✅ only change

    if ($request->date) {
        $query->whereDate('attendance.attendance_date', $request->date);
    } else {
        $query->whereMonth('attendance.attendance_date', $month)
              ->whereYear('attendance.attendance_date', $year);
    }

    $attendance = $query->orderBy('attendance.attendance_date', 'desc')->get();

 $attendance->transform(function ($item) {
        $item->selfie_img = $item->selfie_img 
            ? url('storage/app/public/' . $item->selfie_img) 
            : null;

        $item->checkout_selfie_img = $item->checkout_selfie_img 
            ? url('storage/app/public/' . $item->checkout_selfie_img) 
            : null;

        return $item;
    });

    return response()->json([
        'success' => true,
        'month'   => $month,
        'year'    => $year,
        'data'    => $attendance
    ]);
}
public function dashboard()
{
    $today = Carbon::now()->format('Y-m-d');
    $month = Carbon::now()->month;
    $year = Carbon::now()->year;

    // Active Users
    $activeUserIds = User::where('role_id', 2)
        ->where('status', 1)
        ->pluck('id');

    $totalEmployees = $activeUserIds->count();

    // ✅ PRESENT COUNT (ONLY PRESENT + ONDUTY)
    $presentCount = Attendance::whereDate('attendance_date', $today)
->whereIn('type', ['PRESENT', 'ONDUTY', 'HALFDAY'])
->whereIn('user_id', $activeUserIds)
        ->count();

    // ✅ ABSENT COUNT (everything else automatically counted)
    $absentCount = $totalEmployees - $presentCount;

    // ✅ LATE COUNT
    $lateCount = Attendance::whereDate('attendance_date', $today)
        ->where('late_checkin', 1)
        ->whereIn('user_id', $activeUserIds)
        ->count();

    return response()->json([
        'success' => true,
        'date' => $today,
        'data' => [
            'total_employees' => $totalEmployees,
            'present_count' => $presentCount,
            'absent_count' => $absentCount,
            'late_checkin_count' => $lateCount,
        ]
    ]);
}
public function employeeList()
{
    $employees = User::with('role:id,name') // 👈 load role
        ->where('role_id', 2)
        ->where('status', 1)
        ->select(
            'id','name','empid','email','mobile','profile_img',
            'dob','position','address','designation',
            'qualification','joining_date','experience','salary',
            'employee_status','status','start_time','end_time','role_id'
        )
        ->get()
        ->map(function ($employee) {

            // ✅ Profile Image
            $employee->profile_img = $employee->profile_img
                ? url('public/images/profile/' . $employee->profile_img)
                : url('public/images/profile/avatar.png');

            // ✅ Add role name
            $employee->role_name = $employee->role->name ?? null;

            // Optional: remove relation object if not needed
            unset($employee->role);

            return $employee;
        });

    return response()->json([
        'success' => true,
        'total_employees' => $employees->count(),
        'data' => $employees
    ]);
}


public function employeeListrole()
{
    $employees = User::where('role_id', 3)
        ->where('status', 1) 

        ->select('id','name','empid','email','mobile','profile_img','dob','salary','position','address','designation','qualification','joining_date','experience','employee_status','status','start_time','end_time')
        ->get()
        ->map(function ($employee) {

            $employee->profile_img = $employee->profile_img
    ? url('public/images/profile/' . $employee->profile_img)
    : url('public/images/profile/avatar.png');

            return $employee;
        });

    return response()->json([
        'success' => true,
        'total_employees' => $employees->count(),
        'data' => $employees
    ]);
}

public function inactiveEmployeeList()
{
    $employees = User::where('role_id', 2)
        ->where('status', 0) // ❌ inactive employees
        ->select('id','name','empid','email','mobile','profile_img','dob','position','salary','address','designation','qualification','joining_date','experience','employee_status','status','start_time','end_time')
        ->get()
        ->map(function ($employee) {

           $employee->profile_img = $employee->profile_img
    ? url('public/images/profile/' . $employee->profile_img)
    : url('public/images/profile/avatar.png');

            return $employee;
        });

    return response()->json([
        'success' => true,
        'total_employees' => $employees->count(),
        'data' => $employees
    ]);
}

public function inactiveEmployeeListroles()
{
    $employees = User::where('role_id', 3)
        ->where('status', 0) // ❌ inactive employees
        ->select('id','name','empid','email','mobile','profile_img','dob','position','salary','address','designation','qualification','joining_date','experience','employee_status','status','start_time','end_time')
        ->get()
        ->map(function ($employee) {

            $employee->profile_img = $employee->profile_img
    ? url('public/images/profile/' . $employee->profile_img)
    : url('public/images/profile/avatar.png');
            return $employee;
        });

    return response()->json([
        'success' => true,
        'total_employees' => $employees->count(),
        'data' => $employees
    ]);
}

// use Illuminate\Support\Facades\Log;

public function updateProfile(Request $request): JsonResponse
{
    Log::info("🔄 updateProfile API called", [
        'ip' => $request->ip(),
        'time' => now()->toDateTimeString(),
        'payload' => $request->except(['password'])
    ]);

    // ✅ Normalize email
    if ($request->email) {
        $request->merge([
            'email' => strtolower(trim($request->email))
        ]);
    }

    // ================= VALIDATION =================
    $validator = Validator::make($request->all(), [
        'id' => 'required|exists:users,id',

        'name' => 'sometimes|string|max:255',
        'empid' => 'sometimes|unique:users,empid,' . $request->id,

        'email' => [
            'sometimes',
            'email',
            'max:255',
            Rule::unique('users')->ignore($request->id)->where(function ($query) use ($request) {
                return $query->whereRaw('LOWER(email) = ?', [strtolower($request->email)]);
            })
        ],

        'mobile' => 'sometimes|digits:10|unique:users,mobile,' . $request->id,
        'address' => 'sometimes|string',

        'company_id' => 'sometimes',
        'branch_id' => 'sometimes',
        'role_id' => 'sometimes|exists:roles,id',

        'dob' => 'sometimes|date',

        'start_time' => 'sometimes|date_format:H:i:s',
        'end_time'   => 'sometimes|date_format:H:i:s|after:start_time',

        'designation' => 'sometimes|in:TL,TM',
        'team_id' => 'sometimes|exists:teams,id',

        'qualification' => 'nullable|string',
        'joining_date' => 'nullable|date',
        'experience' => 'nullable|string',
'salary' => 'nullable|integer',
        'employee_status' => 'sometimes|in:working,notice_period,relieved',

'profile_img' => 'sometimes|image|mimes:jpg,jpeg,png,webp|max:2048',    ]);

    if ($validator->fails()) {
        Log::warning("❌ Validation failed", [
            'errors' => $validator->errors()
        ]);

        if ($validator->errors()->has('email')) {
            return response()->json([
                'success' => false,
                'message' => 'Email already exists'
            ], 422);
        }

        return response()->json([
            'success' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    try {

        // ================= FETCH USER =================
        $user = User::find($request->id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ]);
        }

        // ================= IMAGE =================
       if ($request->hasFile('profile_img')) {

    Log::info("📸 Image upload detected");

    $imageFile = $request->file('profile_img');
    $imageName = time().'_'.$imageFile->getClientOriginalName();
    $imageFile->move(public_path("images/profile"), $imageName);

    $user->profile_img = $imageName;

    Log::info("✅ Image updated", ['image' => $imageName]);
}
        // ================= UPDATE FIELDS =================
        $fields = [
    'name',
    'email',
    'empid',
    'mobile',
    'dob',
    'address',
    'company_id',
    'branch_id',
    'start_time',
    'end_time',
    'position',
    'designation',
    'team_id',
    'qualification',
    'joining_date',
    'experience',
    'salary',
    'employee_status'
];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                $user->$field = $request->$field;
            }
        }

        // ================= PASSWORD =================
        if ($request->password) {
            $user->password = bcrypt($request->password);
        }

        // ================= SAVE =================
        $user->save();

        // ================= ROLE SYNC =================
       if ($request->role_id) {

    Log::info("🔄 Updating Role", [
        'role_id' => $request->role_id
    ]);

    // ✅ Update DB column
    $user->role_id = $request->role_id;
    $user->save(); // important

    // ✅ Sync Spatie role
    $role = Role::find($request->role_id);

    if (!$role) {
        Log::error("❌ Role not found", [
            'role_id' => $request->role_id
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Invalid role'
        ], 400);
    }

    $user->syncRoles([$role->name]);

    Log::info("✅ Role updated", [
        'role_name' => $role->name
    ]);
}

        // ================= BRANCH SYNC =================
        if ($request->branch_id) {
            $user->branches()->sync([$request->branch_id]);
        }

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => [
                'id' => $user->id,
                'name' => $user->name
            ]
        ]);

    } catch (\Exception $e) {

        Log::error("🔥 Exception in updateProfile", [
            'message' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}

public function attendanceListabsent(Request $request)
{
    $date = $request->date 
        ? Carbon::parse($request->date)->format('Y-m-d') 
        : Carbon::now()->format('Y-m-d');

    $month = Carbon::parse($date)->month;
    $year  = Carbon::parse($date)->year;

    // Employees
    $employees = User::where('role_id', 2)
        ->where('status', 1)
        ->get();

    $data = collect();

    foreach ($employees as $employee) {

        // Attendance record
        $attendance = Attendance::where('user_id', $employee->id)
            ->whereDate('attendance_date', $date)
            ->first();

        // Leave record (approved)
        $leave = Leave::where('user_id', $employee->id)
            ->whereDate('leave_date', $date)
            ->where('status', 'approved')
            ->first();

        /*
        |----------------------------------------------------------
        | ✅ CASE 1: NO ATTENDANCE + NO LEAVE → ABSENT
        |----------------------------------------------------------
        */
        if (!$attendance && !$leave) {

            $data->push([
                'id' => null,
                'name' => $employee->name,
                'attendance_date' => $date,
                'check_in' => null,
                'check_out' => null,
                'late_checkin_time' => null,
                'late_checkin' => null,
                'worked_hours' => null,
                'remaining_hours' => null,
                'overtimed_hours' => null,
                'type' => 'ABSENT'
            ]);
        }

        /*
        |----------------------------------------------------------
        | ✅ CASE 2: ONLY FULL DAY LEAVE → SHOW
        | ❌ SKIP HALF DAY
        |----------------------------------------------------------
        */
        elseif ($leave && $leave->duration == 1) {

            $type = $leave->leave_type;

            $data->push([
                'id' => $attendance->id ?? null,
                'name' => $employee->name,
                'attendance_date' => $date,
                'check_in' => $attendance->check_in ?? null,
                'check_out' => $attendance->check_out ?? null,
                'late_checkin_time' => $attendance->late_checkin_time ?? null,
                'late_checkin' => $attendance->late_checkin ?? null,
                'worked_hours' => $attendance->worked_hours ?? null,
                'remaining_hours' => $attendance->remaining_hours ?? null,
                'overtimed_hours' => $attendance->overtimed_hours ?? null,
                'type' => $type // ✅ ONLY FULL DAY LEAVE
            ]);
        }
    }

    return response()->json([
        'success' => true,
        'month'   => $month,
        'year'    => $year,
        'count'   => $data->count(),
        'data'    => $data
    ]);
}

public function attendanceListabsentinten(Request $request)
{
    $date = $request->date 
        ? Carbon::parse($request->date)->format('Y-m-d') 
        : Carbon::now()->format('Y-m-d');

    $month = Carbon::parse($date)->month;
    $year  = Carbon::parse($date)->year;

    // ✅ Get employees
    $employees = User::where('role_id', 3)
    ->where('status', 1)
    ->get();

    $data = collect();

    foreach ($employees as $employee) {

        // ✅ Check attendance (exists or not)
        $attendanceExists = Attendance::where('user_id', $employee->id)
            ->whereDate('attendance_date', $date)
            ->exists();

        // ✅ Check leave using MODEL (correct column: leave_date)
        $leaveExists = Leave::where('user_id', $employee->id)
            ->whereDate('leave_date', $date)
            ->where('status', 'approved') // adjust if needed
            ->exists();

        // ✅ ABSENT condition
        if (!$attendanceExists && !$leaveExists) {

            $data->push([
                'id' => null,
                'name' => $employee->name,
                'attendance_date' => $date,
                'check_in' => null,
                'check_out' => null,
                'late_checkin_time' => null,
                'late_checkin' => null,
                'worked_hours' => null,
                'remaining_hours' => null,
                'overtimed_hours' => null,
                'type' => 'ABSENT'
            ]);
        }
    }

    return response()->json([
        'success' => true,
        'month'   => $month,
        'year'    => $year,
        'count'   => $data->count(), // ✅ total absent count
        'data'    => $data
    ]);
}
public function removeuser(Request $request): JsonResponse
{
    \Log::info("🗑️ removeUser API called", [
        'ip' => $request->ip(),
        'timestamp' => now()->toDateTimeString()
    ]);

    $validator = Validator::make($request->all(), [
        'id' => 'required|exists:users,id'
    ]);

    if ($validator->fails()) {
        return $this->sendError('Validation Error.', $validator->errors());
    }

    try {

        $user = User::find($request->id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ]);
        }

        // ✅ Prevent admin delete
        if ($user->role_id == 1) {
            return response()->json([
                'success' => false,
                'message' => 'Admin cannot be deleted'
            ]);
        }

        // ✅ Delete related records FIRST
        DB::table('user_branch')->where('user_id', $user->id)->delete();
       
    //   Attendance::where('user_id', $user->id)->delete();
    //   Leave::where('user_id', $user->id)->delete();

        // ✅ Delete profile image
        if ($user->profile_img && file_exists(public_path('images/profile/' . $user->profile_img))) {
            unlink(public_path('images/profile/' . $user->profile_img));
        }

        // ✅ Delete user
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);

    } catch (\Exception $e) {

        \Log::error("🔥 removeUser Exception Error", [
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

public function getTeamById(Request $request)
{
    $request->validate([
        'team_id' => 'required|integer'
    ]);

    try {

        $teamId = $request->team_id;

        $users = User::where('team_id', $teamId)
            ->whereIn('designation', ['TL', 'TM'])
            ->orderByRaw("FIELD(designation, 'TL', 'TM')")
            ->get()
            ->map(function ($user) {

                // 👇 append full image URL
                $user->profile_img = $user->profile_img 
                    ? url('public/images/profile/' . $user->profile_img)
                    : null;

                return $user;
            });
            
            
        return response()->json([
            'success' => true,
            'data' => $users
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}

public function addUser(Request $request): JsonResponse
{
    Log::info('🚀 addUser API called', [
        'ip' => $request->ip(),
        'time' => now()->toDateTimeString(),
        'payload' => $request->except(['password', 'c_password'])
    ]);

    // ✅ Normalize email (IMPORTANT)
    $request->merge([
        'email' => strtolower(trim($request->email))
    ]);

    // ================= VALIDATION =================
    $validator = Validator::make($request->all(), [
        'name' => 'required',
        'empid' => 'required|unique:users,empid',

        'email' => [
            'required',
            'email',
            'max:255',
            Rule::unique('users')->where(function ($query) use ($request) {
                return $query->whereRaw('LOWER(email) = ?', [strtolower($request->email)]);
            })
        ],

        'mobile' => 'required|digits:10|unique:users,mobile',
        'password' => 'required',
        'c_password' => 'required|same:password',

        'company_id' => 'required',
        'branch_id' => 'required',
        'address' => 'required',

        'role_id'=> 'required|exists:roles,id',
        'dob' => 'required|date',

        'start_time' => 'required|date_format:H:i:s',
        'end_time'   => 'required|date_format:H:i:s|after:start_time',

        'designation' => 'required|in:TL,TM',
        'team_id' => 'required|exists:teams,id',

        'qualification' => 'nullable|string',
        'joining_date' => 'nullable|date',
        'experience' => 'nullable|string',
'salary' => 'nullable|integer',
'employee_status' => 'required|in:working,notice_period,relieved',
    ]);

    if ($validator->fails()) {

        Log::warning('❌ Validation failed', [
            'errors' => $validator->errors()
        ]);

        // ✅ Custom email error
        if ($validator->errors()->has('email')) {
            return response()->json([
                'success' => false,
                'message' => 'Email already exists'
            ], 422);
        }

        return response()->json([
            'success' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    Log::info('✅ Validation passed');

    try {

        // ================= PROFILE IMAGE =================
        $imageName = null;

        if ($request->hasFile('profileimg')) {
            Log::info('📸 Uploading profile image');

            $imageFile = $request->file('profileimg');
            $imageName = time().'_'.$imageFile->getClientOriginalName();
            $imageFile->move(public_path("images/profile"), $imageName);

            Log::info('📸 Image uploaded', ['image' => $imageName]);
        }

        // ================= CREATE USER =================
        Log::info('🧑 Creating user');

        $user = User::create([
            'name' => $request->name, 
            'email' => $request->email, 
            'empid' => $request->empid,
            'password' => bcrypt($request->password),
            'mobile' => $request->mobile,
            'dob' => $request->dob,
            'profile_img' => $imageName,
            'address' => $request->address,
            'company_id' => $request->company_id,
            'branch_id' => $request->branch_id,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'role_id' => $request->role_id,
            'position' => $request->position,
            'designation' => $request->designation,
            'team_id' => $request->team_id,
'salary' => $request->salary,

            'qualification' => $request->qualification,
            'joining_date' => $request->joining_date,
            'experience' => $request->experience,
            'employee_status' => $request->employee_status ?? 'working',
        ]);

        Log::info('✅ User created', ['user_id' => $user->id]);

        // ================= ROLE ASSIGN =================
        $role = Role::find($request->role_id);

        if (!$role) {
            Log::error('❌ Role not found', ['role_id' => $request->role_id]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid role'
            ], 400);
        }

        $user->assignRole($role->name);

        Log::info('🎭 Role assigned', [
            'role' => $role->name
        ]);

        // ================= BRANCH ATTACH =================
        $user->branches()->attach($request->branch_id);

        Log::info('🏢 Branch attached', [
            'branch_id' => $request->branch_id
        ]);

        // ================= SUCCESS =================
        Log::info('🎉 User created successfully', [
            'user_id' => $user->id
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User Created successfully',
            'data' => [
                'id' => $user->id,
                'name' => $user->name
            ]
        ]);

    } catch (\Exception $e) {

        Log::error('🔥 Exception in addUser', [
            'message' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}
// use Illuminate\Support\Facades\Log;

public function updateUser(Request $request, $id): JsonResponse
{
    Log::info("🚀 updateUser API called", [
        'user_id' => $id,
        'ip' => $request->ip(),
        'time' => now()->toDateTimeString(),
        'payload' => $request->except(['password', 'c_password'])
    ]);

    $user = User::find($id);

    if (!$user) {
        Log::warning("❌ User not found", ['user_id' => $id]);

        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ], 404);
    }

    // ================= VALIDATION =================
    $validator = Validator::make($request->all(), [
        'name' => 'required',
        'empid' => 'required',
        'email' => 'required|email',
        'mobile' => 'required|digits:10',

        'password' => 'nullable',
        'c_password' => 'nullable|same:password',

        'company_id' => 'required',
        'branch_id' => 'required',
        'address' => 'required',

        'role_id'=> 'required',
        'dob' => 'required|date',

        'start_time' => 'required|date_format:H:i:s',
        'end_time'   => 'required|date_format:H:i:s|after:start_time',

        'designation' => 'required|in:TL,TM',
        'team_id' => 'required|exists:teams,id',

        'qualification' => 'nullable|string',
        'joining_date' => 'nullable|date',
        'experience' => 'nullable|string',
        'employee_status' => 'required|in:working,notice_period,relieved',
    ]);

    if ($validator->fails()) {

        Log::warning("❌ Validation failed", [
            'errors' => $validator->errors(),
            'user_id' => $id
        ]);

        return response()->json([
            'success' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    Log::info("✅ Validation passed", ['user_id' => $id]);

    try {

        // ================= IMAGE =================
        if ($request->hasFile('profileimg')) {

            Log::info("📸 Updating profile image", ['user_id' => $id]);

            $imageFile = $request->file('profileimg');
            $imageName = time().'_'.$imageFile->getClientOriginalName();
            $imageFile->move(public_path("images/profile"), $imageName);

            $user->profile_img = $imageName;

            Log::info("📸 Image updated", [
                'user_id' => $id,
                'image' => $imageName
            ]);
        }

        // ================= UPDATE =================
        Log::info("✏️ Updating user fields", ['user_id' => $id]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->empid = $request->empid;
        $user->mobile = $request->mobile;
        $user->dob = $request->dob;
        $user->address = $request->address;
        $user->company_id = $request->company_id;
        $user->branch_id = $request->branch_id;
        $user->start_time = $request->start_time;
        $user->end_time = $request->end_time;
        $user->role_id = $request->role_id;
        $user->position = $request->position;
        $user->designation = $request->designation;
        $user->team_id = $request->team_id;

        $user->qualification = $request->qualification;
        $user->joining_date = $request->joining_date;
        $user->experience = $request->experience;
        $user->employee_status = $request->employee_status;

        // ================= PASSWORD =================
        if (!empty($request->password)) {

            Log::info("🔐 Updating password", ['user_id' => $id]);

            $user->password = bcrypt($request->password);
        }

        $user->save();

        Log::info("💾 User saved successfully", ['user_id' => $id]);

        // ================= ROLE =================
        Log::info("🎭 Syncing role", [
            'user_id' => $id,
            'role_id' => $request->role_id
        ]);

        $user->syncRoles([$request->role_id]);

        // ================= BRANCH =================
        Log::info("🏢 Syncing branch", [
            'user_id' => $id,
            'branch_id' => $request->branch_id
        ]);

        $user->branches()->sync([$request->branch_id]);

        Log::info("🎉 User updated successfully", ['user_id' => $id]);

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => [
                'id' => $user->id,
                'name' => $user->name
            ]
        ]);

    } catch (\Exception $e) {

        Log::error("🔥 updateUser Error", [
            'user_id' => $id,
            'message' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}
    
    
    
    
         public function listActivityUser(Request $request): JsonResponse
    {
         $input = $request->all();

         $type = $input['activity_type'];
     $user_id = $input['user_id'];
        $userInfo = Useractivity::where('activity_type', $type)->where('user_id', $user_id)->get();
 $apiResponse = ['useractivityInfo' => ActivityResource::collection($userInfo)];

        
        return $this->sendResponse($apiResponse, 'Report retrieved successfully.');
        
    }
    
        public function listActivity(Request $request): JsonResponse
    {
         $input = $request->all();

         $type = $input['activity_type'];
     
        $userInfo = Useractivity::where('activity_type', $type)->get();
 $apiResponse = ['useractivityInfo' => ActivityResource::collection($userInfo)];

        
        return $this->sendResponse($apiResponse, 'Report retrieved successfully.');
        
    }
    
        public function updateActivityStatus(Request $request): JsonResponse
    {  $input = $request->all();
             $inputData = ['status' => $input['status']];
        
        $affectedRows = Useractivity::where("id", $input['activity_id'])->update($inputData);
        
         return $this->sendResponse($input['status'], 'Status Updated successfully.');
       
    }
    public function addActivity(Request $request): JsonResponse
    {
    
              $input = $request->all();
            $validator = Validator::make($request->all(), [
            'user_id' => 'required',
            'activity_type' => 'required',
            'from_date' => 'required',
            'to_date' => 'required',
            'comments' => 'required',
            'status' => 'required',
            ]);

            // if($validator->fails()){
            //     return $this->sendError('Validation Error.', $validator->errors());       
            // }


        
            $inputData = ['user_id'=> $input['user_id'], 
            'activity_type'=>  $input['activity_type'], 
            'to_date'=>  $input['to_date'], 
            'from_date'=>  $input['from_date'], 
            'comments'=>  $input['comments'], 
            'permission_timing'=>  $input['permission_timing'], 
            'status' =>  $input['status']];
            $attendance = Useractivity::create($inputData);
            $success['date'] = $attendance->activity_type;
            return $this->sendResponse($success, 'Activity Added successfully.');
         
          

    }
   




// public function markAttendance(Request $request)
// {
//     $user = auth()->user();

//     if (!$user) {
//         return response()->json(['message' => 'Unauthorized'], 401);
//     }

//     $validator = Validator::make($request->all(), [
//         'type' => 'required|in:checkin,checkout',
//         'checkin_lat' => 'nullable',
//         'checkin_lon' => 'nullable',
//         'checkout_lat' => 'nullable',
//         'checkout_lon' => 'nullable',
//         'selfieimgin' => 'nullable|string',
//         'selfieimgout' => 'nullable|string',
//     ]);

//     if ($validator->fails()) {
//         return response()->json($validator->errors(), 422);
//     }

//     $today = Carbon::today()->toDateString();
//     $now   = Carbon::now();

//     // SHIFT TIME
//     $shiftStart = Carbon::createFromFormat('H:i:s', $user->start_time ?? '09:00:00');
//     $shiftEnd   = Carbon::createFromFormat('H:i:s', $user->end_time ?? '18:30:00');

//     // TOTAL SHIFT MINUTES
//     $shiftMinutes = $shiftStart->diffInMinutes($shiftEnd);

//     // GET TODAY ATTENDANCE
//     $attendance = Attendance::where('user_id', $user->id)
//         ->where('attendance_date', $today)
//         ->first();

// // ================= CHECK-IN =================
// if ($request->type === 'checkin') {

//     if ($attendance && $attendance->check_in) {
//         return response()->json(['message' => 'Already checked in']);
//     }

//     // ================= LATE CALCULATION =================
//     $lateMinutes = $now->gt($shiftStart) ? $shiftStart->diffInMinutes($now) : 0;

//     // ================= CHECK PERMISSION =================
//     $permission = AttendancePermission::where('user_id', $user->id)
//         ->whereDate('attendance_date', $today)
//         ->where('status', 'approved')
//         ->first();

//     $permissionMinutes = 0;

//     if ($permission && $permission->permission_hours) {

//         if (str_contains($permission->permission_hours, ':')) {

//             [$h, $m] = explode(':', $permission->permission_hours);
//             $permissionMinutes = ($h * 60) + $m;

//         } else {

//             $permissionMinutes = $permission->permission_hours * 60;
//         }
//     }

//     // ================= FINAL LATE =================
//     $finalLateMinutes = max($lateMinutes - $permissionMinutes, 0);

//     $lateHours = sprintf(
//         '%02d:%02d',
//         floor($finalLateMinutes / 60),
//         $finalLateMinutes % 60
//     );

//     Attendance::updateOrCreate(
//         [
//             'user_id' => $user->id,
//             'attendance_date' => $today,
//         ],
//         [
//             'company_id' => $user->company_id ?? 1,
//             'branch_id'  => $user->branch_id ?? 1,
//             'check_in'   => $now->format('H:i:s'),
//             'checkin_lat'=> $request->checkin_lat,
//             'checkin_lon'=> $request->checkin_lon,
//             'selfie_img' => $request->selfieimgin ?? null,
//             'late_checkin' => $finalLateMinutes > 0 ? 1 : 0,
//             'late_checkin_time' => $lateHours,
//             'type' => 'PRESENT',
//             'auto_checkout' => 'no',
//         ]
//     );

//     return response()->json([
//         'message' => 'Check-in successful',
//         'check_in_time' => $now->format('H:i'),
//         'late_hours' => $lateHours,
//         'permission_used' => $permission ? $permission->permission_hours : '00:00'
//     ]);
// }
// // ===================== CHECK-OUT =====================
// if ($request->type === 'checkout') {

//     if (!$attendance || !$attendance->check_in) {
//         return response()->json(['message' => 'Check-in not found']);
//     }

//     if ($attendance->check_out) {
//         return response()->json(['message' => 'Already checked out']);
//     }

//     $checkinDateTime  = Carbon::parse($today . ' ' . $attendance->check_in);
//     $checkoutDateTime = Carbon::now();

//     // ================= WORKED TIME =================
//     $workedSeconds = $checkinDateTime->diffInSeconds($checkoutDateTime);
//     $workedMinutes = ceil($workedSeconds / 60); // round up to include all seconds

//     $workedHours = sprintf(
//         '%02d:%02d',
//         floor($workedMinutes / 60),
//         $workedMinutes % 60
//     );

//     // ================= SHIFT TIME =================
//     $shiftStart = Carbon::createFromFormat('H:i:s', $user->start_time ?? '09:00:00');
//     $shiftEnd   = Carbon::createFromFormat('H:i:s', $user->end_time ?? '18:30:00');

//     $shiftSeconds = $shiftStart->diffInSeconds($shiftEnd);
//     $shiftMinutes = ceil($shiftSeconds / 60);

//     // ================= REMAINING TIME =================
//     $remainingMinutes = max($shiftMinutes - $workedMinutes, 0);
//     $remainingHours = sprintf(
//         '%02d:%02d',
//         floor($remainingMinutes / 60),
//         $remainingMinutes % 60
//     );

//     // ================= OVERTIME =================
//     $overtimeMinutes = $workedMinutes > $shiftMinutes
//         ? $workedMinutes - $shiftMinutes
//         : 0;

//     $overtimeHours = sprintf(
//         '%02d:%02d',
//         floor($overtimeMinutes / 60),
//         $overtimeMinutes % 60
//     );

//     // ================= UPDATE ATTENDANCE =================
//     $attendance->update([
//         'check_out' => $checkoutDateTime->format('H:i:s'),
//         'checkout_lat' => $request->checkout_lat,
//         'checkout_lon' => $request->checkout_lon,
//         'checkout_selfie_img' => $request->selfieimgout ?? null,
//         'worked_hours' => $workedHours,
//         'remaining_hours' => $remainingHours,
//         'overtimed_hours' => $overtimeHours,
//         'auto_checkout' => 'no',
//     ]);

//     return response()->json([
//         'message' => 'Check-out successful',
//         'worked_hours' => $workedHours,
//         'remaining_hours' => $remainingHours,
//         'overtime_hours' => $overtimeHours
//     ]);
// }
// }

public function markAttendance(Request $request)
{
    \Log::info('🚀 markAttendance API START', [
        'request' => $request->all(),
        'user_id' => auth()->id()
    ]);

    $user = auth()->user();

    if (!$user) {
        \Log::warning('❌ Unauthorized');
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $validator = Validator::make($request->all(), [
        'type' => 'required|in:checkin,checkout',
        'checkin_lat' => 'nullable',
        'checkin_lon' => 'nullable',
        'checkout_lat' => 'nullable',
        'checkout_lon' => 'nullable',
        'selfieimgin' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        'selfieimgout' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
    ]);

    if ($validator->fails()) {
        \Log::error('❌ Validation Failed', [
            'errors' => $validator->errors()
        ]);
        return response()->json($validator->errors(), 422);
    }

    \Log::info('✅ Validation Passed');

    $today = Carbon::today()->toDateString();
    $now   = Carbon::now();

    $shiftStart = Carbon::createFromFormat('H:i:s', $user->start_time ?? '09:00:00');
    $shiftEnd   = Carbon::createFromFormat('H:i:s', $user->end_time ?? '18:30:00');

    $shiftMinutes = $shiftStart->diffInMinutes($shiftEnd);

    $attendance = Attendance::where('user_id', $user->id)
        ->where('attendance_date', $today)
        ->first();

    /*
    |------------------------------------------------------------------
    | CHECK-IN
    |------------------------------------------------------------------
    */
    if ($request->type === 'checkin') {

        if ($attendance && $attendance->check_in) {
            return response()->json(['message' => 'Already checked in']);
        }

        // ✅ NEW: CHECK LEAVE
        $leave = Leave::where('user_id', $user->id)
            ->whereDate('leave_date', $today)
            ->where('status', 'approved')
            ->first();

        $attendanceType = 'PRESENT';

        if ($leave && $leave->half_day === 'afternoon') {
            $attendanceType = 'HALFDAY'; // ✅ SET TYPE
            \Log::info('🌓 Afternoon Half Day Leave → Mark HALFDAY');
        }

        // ✅ FILE UPLOAD
        $selfieInPath = null;
        if ($request->hasFile('selfieimgin')) {
            $selfieInPath = $request->file('selfieimgin')
                ->store('attendance/selfie_in', 'public');
        }

        // ✅ LATE CALCULATION
        $shiftStartToday = Carbon::parse($today . ' ' . $shiftStart->format('H:i:s'));

        $lateMinutes = 0;
        if ($now->gt($shiftStartToday)) {
            $shiftStartRounded = $shiftStartToday->copy()->seconds(0);
            $nowRounded = $now->copy()->seconds(0);
            $lateMinutes = $shiftStartRounded->diffInMinutes($nowRounded);
        }

        // ✅ PERMISSION
        $permission = AttendancePermission::where('user_id', $user->id)
            ->whereDate('attendance_date', $today)
            ->where('status', 'approved')
            ->first();

        $permissionMinutes = 0;

        if ($permission && $permission->permission_hours) {
            if (str_contains($permission->permission_hours, ':')) {
                [$h, $m] = explode(':', $permission->permission_hours);
                $permissionMinutes = ($h * 60) + $m;
            } else {
                $permissionMinutes = $permission->permission_hours * 60;
            }
        }

        $finalLateMinutes = max($lateMinutes - $permissionMinutes, 0);

        $lateHours = sprintf('%02d:%02d',
            floor($finalLateMinutes / 60),
            $finalLateMinutes % 60
        );

        // ✅ SAVE
        Attendance::updateOrCreate(
            [
                'user_id' => $user->id,
                'attendance_date' => $today,
            ],
            [
                'company_id' => $user->company_id ?? 1,
                'branch_id'  => $user->branch_id ?? 1,
                'check_in'   => $now->format('H:i:s'),
                'checkin_lat'=> $request->checkin_lat,
                'checkin_lon'=> $request->checkin_lon,
                'selfie_img' => $selfieInPath,
                'late_checkin' => $finalLateMinutes > 0,
                'late_checkin_time' => $lateHours,
                'type' => $attendanceType, // ✅ UPDATED
                'auto_checkout' => 'no',
            ]
        );

        return response()->json([
            'message' => 'Check-in successful',
            'check_in_time' => $now->format('H:i'),
            'late_hours' => $lateHours
        ]);
    }

    /*
    |------------------------------------------------------------------
    | CHECK-OUT
    |------------------------------------------------------------------
    */
    if ($request->type === 'checkout') {

        if (!$attendance || !$attendance->check_in) {
            return response()->json(['message' => 'Check-in not found']);
        }

        if ($attendance->check_out) {
            return response()->json(['message' => 'Already checked out']);
        }

        // ✅ CHECK LEAVE AGAIN
        $leave = Leave::where('user_id', $user->id)
            ->whereDate('leave_date', $today)
            ->where('status', 'approved')
            ->first();

        $selfieOutPath = null;
        if ($request->hasFile('selfieimgout')) {
            $selfieOutPath = $request->file('selfieimgout')
                ->store('attendance/selfie_out', 'public');
        }

        $checkin = Carbon::parse($today . ' ' . $attendance->check_in);
        $checkout = Carbon::now();

        $workedMinutes = ceil($checkin->diffInSeconds($checkout) / 60);

        $remainingMinutes = max($shiftMinutes - $workedMinutes, 0);
        $overtimeMinutes = max($workedMinutes - $shiftMinutes, 0);

        // ✅ NEW: HALF DAY FIX
        if ($leave && $leave->half_day === 'afternoon') {
            $remainingMinutes = 0; // ❗ IGNORE remaining
            \Log::info('🌓 Half Day Afternoon → Remaining forced 0');
        }

        $workedHours = sprintf('%02d:%02d', floor($workedMinutes / 60), $workedMinutes % 60);
        $remainingHours = sprintf('%02d:%02d', floor($remainingMinutes / 60), $remainingMinutes % 60);
        $overtimeHours = sprintf('%02d:%02d', floor($overtimeMinutes / 60), $overtimeMinutes % 60);

        $attendance->update([
            'check_out' => $checkout->format('H:i:s'),
            'checkout_lat' => $request->checkout_lat,
            'checkout_lon' => $request->checkout_lon,
            'checkout_selfie_img' => $selfieOutPath,
            'worked_hours' => $workedHours,
            'remaining_hours' => $remainingHours,
            'overtimed_hours' => $overtimeHours,
            'auto_checkout' => 'no',
        ]);

        return response()->json([
            'message' => 'Check-out successful',
            'worked_hours' => $workedHours,
            'remaining_hours' => $remainingHours,
            'overtime_hours' => $overtimeHours
        ]);
    }

    return response()->json(['message' => 'Invalid type'], 400);
}
public function getAttendanceByDate(Request $request)
{
    $user = auth()->user();
    if (!$user) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $validator = Validator::make($request->all(), [
        'attendance_date' => 'required|date',
    ]);

    if ($validator->fails()) {
        return response()->json($validator->errors(), 422);
    }

    $attendance = Attendance::where('user_id', $user->id)
        ->where('attendance_date', $request->attendance_date)
        ->first();

    if (!$attendance) {
        return response()->json(['message' => 'Attendance not found for this date']);
    }

    return response()->json([
        'attendance_date' => $attendance->attendance_date,
        'check_in' => $attendance->check_in,
        'check_out' => $attendance->check_out,
        'worked_hours' => $attendance->worked_hours,
        'remaining_hours' => $attendance->remaining_hours,
        'overtimed_hours' => $attendance->overtimed_hours,
        'late_checkin' => $attendance->late_checkin,
        'late_checkin_time' => $attendance->late_checkin_time,
        'selfie_img' => $attendance->selfie_img,
        'checkout_selfie_img' => $attendance->checkout_selfie_img,
    ]);
}

public function getTodayAttendance(Request $request)
{
    $user = auth()->user();

    if (!$user) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $today = Carbon::today()->toDateString();

    $attendance = Attendance::where('user_id', $user->id)
        ->where('attendance_date', $today)
        ->first();

    $shiftStart = Carbon::createFromFormat('H:i:s', $user->start_time ?? '09:00:00');
    $shiftEnd   = Carbon::createFromFormat('H:i:s', $user->end_time ?? '18:30:00');

    // Total shift seconds
    $shiftSeconds = $shiftStart->diffInSeconds($shiftEnd);

    $workedSeconds = 0;

    if ($attendance && $attendance->check_in) {

        $checkinTime = Carbon::parse($today . ' ' . $attendance->check_in);
        $now = Carbon::now();

$workedSeconds = $checkinTime->lessThan($now)
    ? $checkinTime->diffInSeconds($now)
    : 0;    }

    $remainingSeconds = max($shiftSeconds - $workedSeconds, 0);

    // Convert to minutes
    $workedMinutes = floor($workedSeconds / 60);
    $remainingMinutes = floor($remainingSeconds / 60);

    // Format HH:MM
    $workedHours = sprintf(
        '%02d:%02d',
        floor($workedMinutes / 60),
        $workedMinutes % 60
    );

    $remainingHours = sprintf(
        '%02d:%02d',
        floor($remainingMinutes / 60),
        $remainingMinutes % 60
    );

    return response()->json([
        'attendance_date' => $today,
        'check_in' => $attendance->check_in ?? '--:--',
        'worked_hours_so_far' => $workedHours,
        'remaining_hours' => $remainingHours,
        'status' => ($attendance && $attendance->check_out) ? 'Checked out' : 'Checked in'
    ]);
}

public function addCheckin(Request $request): JsonResponse
{
    $user = auth()->user(); // 👈 Get user from token

    if (!$user) {
        return $this->sendError('Unauthorized.');
    }

    $input = $request->all();

    // ------------------------------
    // Validation
    // ------------------------------
    $validator = Validator::make($input, [
        'check_in' => 'required|date_format:H:i:s',
        'company_id' => 'required',
        'branch_id' => 'required',
        'checkin_lat' => 'required',
        'checkin_lon' => 'required',
        'attendance_date' => 'required|date',
    ]);

    if ($validator->fails()) {
        return $this->sendError('Validation Error.', $validator->errors());
    }

    // ------------------------------
    // Prevent Duplicate Check-in Same Date
    // ------------------------------
    $alreadyCheckedIn = Attendance::where('user_id', $user->id)
        ->where('attendance_date', $input['attendance_date'])
        ->first();

    if ($alreadyCheckedIn) {
        return $this->sendError('Already checked in for this date.');
    }

    // ------------------------------
    // Late Check Logic
    // ------------------------------
    $shiftStartTime = \Carbon\Carbon::parse($user->start_time);
    $checkInTime = \Carbon\Carbon::parse($input['check_in']);

    $lateCheckin = 0;
    $lateCheckinTime = null;

    if ($checkInTime->gt($shiftStartTime)) {
        $lateCheckin = 1;
        $lateMinutes = $shiftStartTime->diffInMinutes($checkInTime);
        $lateCheckinTime = gmdate("H:i:s", $lateMinutes * 60);
    }

    // ------------------------------
    // Handle Selfie
    // ------------------------------
    $imageName = null;
    if ($request->hasFile('selfie_img')) {
        $imageFile = $request->file('selfie_img');
        $imageName = time().'_'.$imageFile->getClientOriginalName();
        $imageFile->move(public_path("images/selfie"), $imageName);
    }

    // ------------------------------
    // Store Attendance
    // ------------------------------
    $attendance = Attendance::create([
        'user_id' => $user->id, // 👈 From token
        'check_in' => $input['check_in'],
        'company_id' => $input['company_id'],
        'branch_id' => $input['branch_id'],
        'selfie_img' => $imageName,
        'checkin_lat' => $input['checkin_lat'],
        'checkin_lon' => $input['checkin_lon'],
        'attendance_date' => $input['attendance_date'],
        'late_checkin' => $lateCheckin,
        'late_checkin_time' => $lateCheckinTime,
    ]);

    return $this->sendResponse([
        'date' => $attendance->attendance_date,
        'late_checkin' => $lateCheckin,
        'late_time' => $lateCheckinTime
    ], 'Check-In Successful.');
}

    //  public function resetPassword(Request $request): JsonResponse
    // {
    //     $validator = Validator::make($request->all(), [
    //         'user_id' => 'required',
    //         'password' => 'required',
    //     ]);
   
    //     if($validator->fails()){
    //         return $this->sendError('Validation Error.', $validator->errors());       
    //     }
   
    //     $input = $request->all();
    //     $passwordUp= bcrypt($input['password']);
    //     $user = User::where('id', $input['user_id'])->update(['password' =>  $passwordUp]);
    //     $success['name'] =  'success';
   
    //     return $this->sendResponse($success, 'User register successfully.');
    // }
    
  


public function forgotPassword(Request $request)
{
    Log::info('🚀 forgotPassword API START', [
        'request' => $request->all(),
        'ip' => $request->ip()
    ]);

    $validator = Validator::make($request->all(), [
        'email' => 'required|string'
    ]);

    if ($validator->fails()) {
        Log::error('❌ Validation Failed', [
            'errors' => $validator->errors()
        ]);

        return response()->json([
            'success' => false,
            'message' => $validator->errors()->first()
        ], 422);
    }

    Log::info('✅ Validation Passed');

    $input = $request->email;

    // ✅ Check email or empid
    if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
        $user = User::where('email', $input)->first();
        Log::info('🔍 Searching by EMAIL', ['value' => $input]);
    } else {
        $user = User::where('empid', $input)->first();
        Log::info('🔍 Searching by EMPID', ['value' => $input]);
    }

    if (!$user) {
        Log::warning('❌ User Not Found', ['input' => $input]);

        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ], 404);
    }

    Log::info('👤 User Found', [
        'user_id' => $user->id,
        'email' => $user->email
    ]);

    // ✅ Generate strong 6-character password
    $newPassword = strtoupper(Str::random(3)) . rand(10, 99) . strtolower(Str::random(1));

    Log::info('🔐 New Password Generated');

    // ✅ Save hashed password
    $user->password = Hash::make($newPassword);
    $user->save();

    Log::info('💾 Password Updated in DB');

    // ✅ Send email
    try {
        Mail::html("
    <div style='font-family: Arial, sans-serif; line-height: 1.6;'>
        
        <h2>Hello {$user->name},</h2>
        
        <p>Your password has been successfully reset.</p>
        
        <p><strong>Your New Password:</strong></p>
        
        <div style='
            background: #f4f6f8;
            padding: 12px;
            border-radius: 6px;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 2px;
            display: inline-block;
        '>
            {$newPassword}
        </div>

        <p style='margin-top:15px; color:red;'>
            Please login and change your password immediately.
        </p>

        <hr>

        <p style='font-size:12px;color:#777;'>
            If you did not request this, contact admin.
        </p>

        <p>Regards,<br>Your Company Team</p>

    </div>
", function ($message) use ($user) {
    $message->to($user->email)
        ->subject('🔐 Password Reset - New Login Details');
});

        Log::info('📧 Email Sent Successfully', [
            'to' => $user->email
        ]);

    } catch (\Exception $e) {
        Log::error('❌ Email Sending Failed', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to send email'
        ], 500);
    }

    return response()->json([
        'success' => true,
        'message' => 'New password sent to registered email'
    ]);
}



public function changePassword(Request $request)
{
    $request->validate([
        'email' => 'required|email',
        'old_password' => 'required',
        'new_password' => 'required|min:6|confirmed'
    ]);

    $user = User::where('email', $request->email)->first();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ], 404);
    }

    // Check old password
    if (!Hash::check($request->old_password, $user->password)) {
        return response()->json([
            'success' => false,
            'message' => 'Old password is incorrect'
        ], 400);
    }

    // ❌ Prevent same password reuse
    if (Hash::check($request->new_password, $user->password)) {
        return response()->json([
            'success' => false,
            'message' => 'New password cannot be same as old password'
        ], 400);
    }

    // Update password
    $user->password = Hash::make($request->new_password);
    $user->save();

    return response()->json([
        'success' => true,
        'message' => 'Password changed successfully'
    ]);
}

public function verifyOtp(Request $request)
{
    $validator = Validator::make($request->all(), [
        'email' => 'required|string',
        'otp' => 'required|digits:4'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => $validator->errors()->first()
        ], 422);
    }

    $input = $request->email;

    if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
        $user = User::where('email', $input)->first();
    } else {
        $user = User::where('empid', $input)->first();
    }

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ], 404);
    }

    // OTP Check
    if ($user->otp == $request->otp) {
        return response()->json([
            'success' => true,
            'message' => 'OTP verified successfully'
        ]);
    }

    return response()->json([
        'success' => false,
        'message' => 'Invalid OTP'
    ], 400);
}

public function resetPassword(Request $request)
{
    $validator = Validator::make($request->all(), [
        'email' => 'required|string',
        'password' => 'required|min:6',
        'confirm_password' => 'required|same:password'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => $validator->errors()->first()
        ], 422);
    }

    $input = $request->email;

    if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
        $user = User::where('email', $input)->first();
    } else {
        $user = User::where('empid', $input)->first();
    }

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ], 404);
    }

    $user->password = Hash::make($request->password);
    $user->otp = null;
    $user->otp_expires_at = null;
    $user->save();

    return response()->json([
        'success' => true,
        'message' => 'Password changed successfully'
    ]);
}

// public function verifyOtp(Request $request)
// {
//     $validator = Validator::make($request->all(), [
//         'email' => 'required|string',
//         'otp'   => 'required|digits:4'
//     ]);

//     if ($validator->fails()) {
//         return response()->json([
//             'success' => false,
//             'message' => $validator->errors()->first()
//         ], 422);
//     }

//     $input = $request->email;

//     if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
//         $user = User::where('email', $input)->first();
//     } else {
//         $user = User::where('empid', $input)->first();
//     }

//     if (!$user || $user->temporary_password != $request->otp) {
//         return response()->json([
//             'success' => false,
//             'message' => 'Invalid OTP'
//         ], 400);
//     }

//     if (Carbon::now()->greaterThan($user->otp_expires_at)) {
//         return response()->json([
//             'success' => false,
//             'message' => 'OTP expired'
//         ], 400);
//     }

//     return response()->json([
//         'success' => true,
//         'message' => 'OTP verified successfully'
//     ]);
// }
     public function addCheckout(Request $request): JsonResponse
    {
         $input = $request->all();
            $validator = Validator::make($request->all(), [
            'user_id' => 'required',
            'check_out' => 'required',
            'company_id' => 'required',
            'branch_id' => 'required',
            'checkout_lat' => 'required',
            'checkout_lon' => 'required',
            'attendance_date' => 'required',
            ]);

            if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
            }

        $checkinValid = Attendance::where('attendance_date', $input['attendance_date'])->where('user_id', $input['user_id'])->whereNull('check_out')->get();
          if($checkinValid){
                $imageName = null;
            if ($request->hasFile('checkout_selfie_img')) {
            $imageFile = $request->file('checkout_selfie_img');
            $imageName = $imageFile->getClientOriginalName(); // Added timestamp to avoid overwriting files
            $imageFile->move(public_path("images/checkoutselfie"), $imageName);
            }

            $inputData = ['user_id'=> $input['user_id'], 
            
            'check_out'=>  $input['check_out'], 
            'company_id'=>  $input['company_id'], 
            'branch_id'=>  $input['branch_id'], 
            'checkout_selfie_img'=>  $imageName, 
            'checkout_lat'=>  $input['checkout_lat'], 
            'checkout_lon' =>  $input['checkout_lon'],
            'attendance_date'=> $input['attendance_date'],
            'worked_hours' => $input['worked_hours'], 'type' => $input['type']];
            $attendance = Attendance::where('id', $checkinValid[0]->id)->update($inputData);
            $success['date'] = "updated";
            return $this->sendResponse($success, 'Check-Out Updated successfully.');
          }else{
             return $this->sendError('Validation Error.', ['errmsg' => "No Checkin's Found"]); 
          }
        
        
    }

    public function listUser(Request $request): JsonResponse
    {
        $users = User::with('company')->get();
        $activeCount =  User::where('status', 1)->count();
        $inActiveCount =  User::where('status',0)->count();
        $totalCount = User::count();

        $returnArray = ['active' => $activeCount, 'inactive'=> $inActiveCount, 'total' => $totalCount, 'userList'=> UserResource::collection($users) ];



        return $this->sendResponse($returnArray, 'Users retrieved successfully.');
        // $out = [];
        // foreach($user as $userObj){

        //     $out[]= ['name' => $userObj->name, 
        //             'company_info' => $userObj->company, 
        //             'branch_info' => $userObj->branches];
        // }
        //return $this->sendResponse($out, 'Check-Out Updated successfully.');
    }


   public function getRoles(Request $request): JsonResponse
{
    $roles = Role::select('id', 'name')->get();

    return response()->json([
        'success' => true,
        'message' => 'Roles retrieved successfully.',
        'data' => $roles
    ]);
}

    public function updateUserStatus(Request $request): JsonResponse
    {
        $input = $request->all();
        $affectedRows = User::where("id", $input['user_id'])->update(['status' => $input['status']]);
        return $this->sendResponse(['success'=>'true'], 'Status Updated successfully.');
        //$user = User::find($input['user_id']);
    }

public function homepagelistadmin(Request $request): JsonResponse
{
    \Log::info('📥 HomePage Dashboard API called');

    $user = $request->user(); // Authenticated user via token

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated'
        ], 401);
    }

    $today = Carbon::now()->format('Y-m-d');

    $employees = User::where('role_id', '!=', 1)
        ->where('status', 1) 

        ->when($user->role_id != 1, function ($query) use ($user) {
            $query->where('id', $user->id);
        })
        ->get();

    $totalEmployees = $employees->count();

    $presentCount = 0;
    $absentCount = 0;
    $lateCheckinCount = 0;
$leaveCount=0;
$halfdayCount=0;
foreach ($employees as $employee) {

    $attendance = Attendance::where('user_id', $employee->id)
        ->whereDate('attendance_date', $today)
        ->first();

  if ($attendance) {

    if ($attendance->type === 'PRESENT') {

        $presentCount++;

        if ($attendance->late_checkin && $attendance->late_checkin > 0) {
            $lateCheckinCount++;
        }

    } 
    elseif ($attendance->type === 'LEAVE') {

        $leaveCount++;

    } 
    elseif ($attendance->type === 'HALFDAY') {

        $halfdayCount++; // halfday considered present

    } 
    elseif ($attendance->type === 'ABSENT') {

        $absentCount++;

    }

} else {

    // No attendance record → absent
    $absentCount++;

}
}
    return response()->json([
        'success' => true,
        'date' => $today,
        'total_employees' => $totalEmployees,
        'present_count' => $presentCount,
        'absent_count' => $absentCount,
        'leave_count'=>$leaveCount,
        'halfday_count' => $halfdayCount,
        'late_checkin_count' => $lateCheckinCount
    ]);
}

// public function homepagelistadmin(Request $request): JsonResponse
// {
//     \Log::info('📥 HomePage Dashboard API called');

//     $user = $request->user(); // Authenticated user via token

//     if (!$user) {
//         return response()->json([
//             'success' => false,
//             'message' => 'Unauthenticated'
//         ], 401);
//     }

//     $today = Carbon::now()->format('Y-m-d');

//     $employees = User::where('role_id', '!=', 1)
//         ->where('status', 1)
//         ->when($user->role_id != 1, function ($query) use ($user) {
//             $query->where('id', $user->id);
//         })
//         ->get();

//     $totalEmployees = $employees->count();

//     $presentCount = 0;
//     $leaveCount = 0;
//     $halfdayCount = 0;
//     $lateCheckinCount = 0;

//     foreach ($employees as $employee) {

//         $attendance = Attendance::where('user_id', $employee->id)
//             ->whereDate('attendance_date', $today)
//             ->first();

//         if ($attendance) {

//             if ($attendance->type === 'PRESENT') {

//                 $presentCount++;

//                 if ($attendance->late_checkin && $attendance->late_checkin > 0) {
//                     $lateCheckinCount++;
//                 }

//             } elseif ($attendance->type === 'LEAVE') {

//                 $leaveCount++;

//             } elseif ($attendance->type === 'HALFDAY') {

//                 $halfdayCount++;
//             }
//         }
//     }

//     // ✅ Correct absent calculation (no double count, no missing)
//     $absentCount = $totalEmployees - ($presentCount + $leaveCount + $halfdayCount);

//     return response()->json([
//         'success' => true,
//         'date' => $today,
//         'total_employees' => $totalEmployees,
//         'present_count' => $presentCount,
//         'absent_count' => $absentCount,
//         'leave_count' => $leaveCount,
//         'halfday_count' => $halfdayCount,
//         'late_checkin_count' => $lateCheckinCount
//     ]);
// }
public function empadmindate(Request $request): JsonResponse
{
    \Log::info('📥 HomePage Dashboard API called (No Auth)');

    $request->validate([
        'date' => 'nullable|date'
    ]);

    $date = $request->date ?? Carbon::now()->format('Y-m-d');

   $employees = User::where('role_id', '!=', 1)
    ->where('status', 1)
    ->get();
    $totalEmployees = $employees->count();

    $presentCount = 0;
    $absentCount = 0;
    $lateCheckinCount = 0;
    $leaveCount = 0;
    $halfdayCount = 0;

    $attendanceList = [];

    foreach ($employees as $employee) {

        $attendance = Attendance::where('user_id', $employee->id)
            ->whereDate('attendance_date', $date)
            ->first();

        $permission = AttendancePermission::where('user_id', $employee->id)
    ->whereDate('attendance_date', $date)
    ->where('status', 'approved')
    ->first();
        // ✅ Convert hours → minutes
$permissionHours = $permission ? $permission->permission_hours : 0;
        if ($attendance) {

            if ($attendance->type === 'PRESENT') {
                $presentCount++;

                if ($attendance->late_checkin && $attendance->late_checkin > 0) {
                    $lateCheckinCount++;
                }

            } elseif ($attendance->type === 'LEAVE') {
                $leaveCount++;

            } elseif ($attendance->type === 'HALFDAY') {
                $halfdayCount++;

            } elseif ($attendance->type === 'ABSENT') {
                $absentCount++;
            }

            $attendanceList[] = [
                'employee_id' => $employee->empid,
                'employee_name' => $employee->name,
                'type' => $attendance->type,
                'check_in' => $attendance->check_in ?? '--:--',
                'check_out' => $attendance->check_out ?? '--:--',
                'late_checkin' => $attendance->late_checkin ?? 0,

                // ✅ Permission fields
                'permission_minutes' => $permissionHours,
                'permission_start' => $permission->start_time ?? '--:--',
                'permission_end' => $permission->end_time ?? '--:--',
                'permission_reason' => $permission->reason ?? null,

                'attendance_date' => $attendance->attendance_date
            ];

        } else {

            $absentCount++;

            $attendanceList[] = [
                'employee_id' => $employee->empid,
                'employee_name' => $employee->name,
                'type' => 'ABSENT',
                'check_in' => '--:--',
                'check_out' => '--:--',
                'late_checkin' => 0,

                // ✅ Permission fields
                'permission_minutes' => $permissionHours,
                'permission_start' => $permission->start_time ?? '--:--',
                'permission_end' => $permission->end_time ?? '--:--',
                'permission_reason' => $permission->reason ?? null,

                'attendance_date' => $date
            ];
        }
    }

    return response()->json([
        'success' => true,
        'date' => $date,
        'total_employees' => $totalEmployees,
        'present_count' => $presentCount,
        'absent_count' => $absentCount,
        'leave_count' => $leaveCount,
        'halfday_count' => $halfdayCount,
        'late_checkin_count' => $lateCheckinCount,
        'attendance_list' => $attendanceList
    ]);
}

public function homepagelistadminholiday(Request $request): JsonResponse
{
    \Log::info('📥 HomePage Dashboard API called');

    $user = $request->user(); // Authenticated user via token

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated'
        ], 401);
    }

    $today = Carbon::now()->format('Y-m-d');

    $employees = User::where('role_id', '!=', 1)
        ->when($user->role_id != 1, function ($query) use ($user) {
            $query->where('id', $user->id);
        })
        ->get();
        
        $startOfMonth = Carbon::now()->startOfMonth();
$endOfMonth = Carbon::now()->endOfMonth();

        
        $holidayCount = Holiday::whereBetween('holiday_date', [$startOfMonth, $endOfMonth])
    ->count();

    $totalEmployees = $employees->count();

    $presentCount = 0;
    $absentCount = 0;
    $lateCheckinCount = 0;
$leaveCount=0;
$halfdayCount=0;
foreach ($employees as $employee) {

    $attendance = Attendance::where('user_id', $employee->id)
        ->whereDate('attendance_date', $today)
        ->first();

   if ($attendance) {

    if ($attendance->type === 'PRESENT') {

        $presentCount++;

        if ($attendance->late_checkin && $attendance->late_checkin > 0) {
            $lateCheckinCount++;
        }

    } 
    elseif ($attendance->type === 'LEAVE') {

        $leaveCount++;

    } 
    elseif ($attendance->type === 'HALFDAY') {

        $halfdayCount++; // halfday considered present

    } 
    elseif ($attendance->type === 'ABSENT') {

        $absentCount++;

    }

} else {

    // No attendance record → absent
    $absentCount++;

}
}
    return response()->json([
        'success' => true,
        'date' => $today,
        'total_employees' => $totalEmployees,
        'present_count' => $presentCount,
        'absent_count' => $absentCount,
        'leave_count'=>$leaveCount,
        'halfday_count' => $halfdayCount,
        'holiday_count' => $holidayCount,
        'late_checkin_count' => $lateCheckinCount
    ]);
}

// public function homepagelist(Request $request): JsonResponse
// {
//     \Log::info('📥 HomePage API called');

//     $employee = $request->user();

//     if (!$employee) {
//         return response()->json([
//             'success' => false,
//             'message' => 'Unauthenticated'
//         ], 401);
//     }

//     $date = Carbon::now()->format('Y-m-d');

//     // Today's attendance
//     $attendance = Attendance::where('user_id', $employee->id)
//         ->whereDate('attendance_date', $date)
//         ->first();

//     // ================= SHIFT CALCULATION =================

//     $workedHours = '--:--';
//     $remainingHours = '--:--';

//     $shiftStart = Carbon::createFromFormat('H:i:s', $employee->start_time ?? '09:00:00');
//     $shiftEnd   = Carbon::createFromFormat('H:i:s', $employee->end_time ?? '18:30:00');

//     $shiftSeconds = $shiftStart->diffInSeconds($shiftEnd);

//     if ($attendance && $attendance->check_in) {

//     // IF EMPLOYEE ALREADY CHECKED OUT → TAKE DB VALUES
//     if ($attendance->check_out && $attendance->check_out != '00:00:00') {

//         $workedHours = $attendance->worked_hours ?? '--:--';
//         $remainingHours = $attendance->remaining_hours ?? '--:--';

//     } else {

//         // LIVE CALCULATION (CHECKED-IN BUT NOT CHECKED-OUT)
//         $checkinTime = Carbon::parse($date . ' ' . $attendance->check_in);
//         $now = Carbon::now();

//         $workedSeconds = $checkinTime->diffInSeconds($now);
//         $remainingSeconds = max($shiftSeconds - $workedSeconds, 0);

//         $workedMinutes = floor($workedSeconds / 60);
//         $remainingMinutes = floor($remainingSeconds / 60);

//         $workedHours = sprintf(
//             '%02d:%02d',
//             floor($workedMinutes / 60),
//             $workedMinutes % 60
//         );

//         $remainingHours = sprintf(
//             '%02d:%02d',
//             floor($remainingMinutes / 60),
//             $remainingMinutes % 60
//         );
//     }
// }
//     // ================= MONTHLY TOTALS =================

//     $currentMonth = Carbon::now()->month;
//     $currentYear  = Carbon::now()->year;

//     $allAttendances = Attendance::where('user_id', $employee->id)
//         ->whereMonth('attendance_date', $currentMonth)
//         ->whereYear('attendance_date', $currentYear)
//         ->get();

//     $totalPresent = $allAttendances->where('type', 'PRESENT')->count();
//     $totalAbsent  = $allAttendances->where('type', 'ABSENT')->count();

//     $totalWorkedMinutes = 0;
//     $totalLateMinutes = 0;

//     foreach ($allAttendances as $att) {

//         if ($att->check_in && $att->check_out && $att->check_out !== '00:00:00') {

//             $checkIn = Carbon::parse($att->check_in);
//             $checkOut = Carbon::parse($att->check_out);

//             $workedMinutesDay = $checkOut->diffInMinutes($checkIn);

//             $totalWorkedMinutes += $workedMinutesDay;
//         }

//         if ($att->late_checkin_time) {

//             [$h, $m] = explode(':', $att->late_checkin_time);

//             $totalLateMinutes += intval($h) * 60 + intval($m);
//         }
//     }

//     $lateHours = floor($totalLateMinutes / 60);
//     $lateMinutes = $totalLateMinutes % 60;

//     $totalLateHHMM = sprintf('%02d:%02d', $lateHours, $lateMinutes);

//     // ================= PERMISSION =================

//     $permission = AttendancePermission::where('user_id', $employee->id)
//         ->whereDate('attendance_date', $date)
//         ->where('status', 'approved')
//         ->first();

//     $totalPermissionHours = AttendancePermission::where('user_id', $employee->id)
//         ->where('status', 'approved')
//         ->sum('permission_hours');

//     // ================= LEAVES =================

//     $totalLeaves = Leave::where('user_id', $employee->id)
//         ->where('status', 'approved')
//         ->whereMonth('leave_date', $currentMonth)
//         ->whereYear('leave_date', $currentYear)
//         ->count();

//     // ================= RESPONSE =================

//     $attendanceData = [
//         'check_in' => [
//             'time' => ($attendance && $attendance->check_in && $attendance->check_in !== '00:00:00')
//                 ? $attendance->check_in
//                 : '--:--:--',
//             'lat'  => $attendance->checkin_lat ?? '--',
//             'lon'  => $attendance->checkin_lon ?? '--',
//         ],
//         'check_out' => [
//             'time' => $attendance->check_out ?? '--:--:--',
//             'lat'  => $attendance->checkout_lat ?? '--',
//             'lon'  => $attendance->checkout_lon ?? '--',
//         ],

//         'worked_hours' => $workedHours,
//         'overtime_hours' => $attendance->overtimed_hours ?? '--:--:--',
//         'late_checkin_time' => $attendance->late_checkin_time ?? '--:--',
//         'late_checkin' => $attendance ? (bool) $attendance->late_checkin : false,
//         'remaining_hours' => $remainingHours,
//         'type' => $attendance->type ?? 'ABSENT',

//         'permission_status' => $permission ? true : false,
//         'permission_time' => $permission->permission_hours ?? '00:00',

//         'totals' => [
//             'total_present' => $totalPresent,
//             'total_absent' => $totalAbsent,
//             'total_permission' => $totalPermissionHours,
//             'total_late_hours' => $totalLateHHMM
//         ]
//     ];

//     return response()->json([
//         'success' => true,
//         'date' => $date,
//         'attendance' => $attendanceData,
//     ]);
// }

public function homepagelist(Request $request): JsonResponse
{
    \Log::info('📥 HomePage API called');

    $employee = $request->user();

    if (!$employee) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated'
        ], 401);
    }

    $date = Carbon::now()->format('Y-m-d');

    // Today's attendance
    $attendance = Attendance::where('user_id', $employee->id)
        ->whereDate('attendance_date', $date)
        ->first();

    // ================= SHIFT CALCULATION =================
    $workedHours = '--:--';
    $remainingHours = '--:--';

    $shiftStart = Carbon::createFromFormat('H:i:s', $employee->start_time ?? '09:00:00');
    $shiftEnd   = Carbon::createFromFormat('H:i:s', $employee->end_time ?? '18:30:00');
    $shiftSeconds = $shiftStart->diffInSeconds($shiftEnd);

    if ($attendance && $attendance->check_in) {
        // IF EMPLOYEE ALREADY CHECKED OUT → TAKE DB VALUES
        if ($attendance->check_out && $attendance->check_out != '00:00:00') {
            $workedHours = $attendance->worked_hours ?? '--:--';
            $remainingHours = $attendance->remaining_hours ?? '--:--';
        } else {
            // LIVE CALCULATION (CHECKED-IN BUT NOT CHECKED-OUT)
            $checkinTime = Carbon::parse($date . ' ' . $attendance->check_in);
            $now = Carbon::now();

$workedSeconds = $checkinTime->lessThan($now)
    ? $checkinTime->diffInSeconds($now)
    : 0;            $remainingSeconds = max($shiftSeconds - $workedSeconds, 0);

            $workedMinutes = floor($workedSeconds / 60);
            $remainingMinutes = floor($remainingSeconds / 60);

            $workedHours = sprintf('%02d:%02d', floor($workedMinutes / 60), $workedMinutes % 60);
            $remainingHours = sprintf('%02d:%02d', floor($remainingMinutes / 60), $remainingMinutes % 60);
        }
    }

    // ================= MONTHLY TOTALS =================
    $currentMonth = Carbon::now()->month;
    $currentYear  = Carbon::now()->year;

    $allAttendances = Attendance::where('user_id', $employee->id)
        ->whereMonth('attendance_date', $currentMonth)
        ->whereYear('attendance_date', $currentYear)
        ->get();

    $totalPresent = $allAttendances->where('type', 'PRESENT')->count();
    $totalAbsent  = $allAttendances->where('type', 'ABSENT')->count();

    $totalWorkedMinutes = 0;
    $totalLateMinutes = 0;

    foreach ($allAttendances as $att) {
        if ($att->check_in && $att->check_out && $att->check_out !== '00:00:00') {
            $checkIn = Carbon::parse($att->check_in);
            $checkOut = Carbon::parse($att->check_out);
            $workedMinutesDay = $checkOut->diffInMinutes($checkIn);
            $totalWorkedMinutes += $workedMinutesDay;
        }

        if ($att->late_checkin_time) {
            [$h, $m] = explode(':', $att->late_checkin_time);
            $totalLateMinutes += intval($h) * 60 + intval($m);
        }
    }

    $lateHours = floor($totalLateMinutes / 60);
    $lateMinutesVal = $totalLateMinutes % 60;
    $totalLateHHMM = sprintf('%02d:%02d', $lateHours, $lateMinutesVal);

    // ================= BREAK MINUTES =================
    $totalBreakMinutes = $attendance->total_break_minutes ?? 0;
    $breakRemainingMinutes = $attendance->break_remaining_minutes ?? 0;
    $breakOverMinutes = $attendance->break_over_minutes ?? 0;

    $breakTotalHHMM = sprintf('%02d:%02d', floor($totalBreakMinutes / 60), $totalBreakMinutes % 60);
    $breakRemainingHHMM = sprintf('%02d:%02d', floor($breakRemainingMinutes / 60), $breakRemainingMinutes % 60);
    $breakOverHHMM = sprintf('%02d:%02d', floor($breakOverMinutes / 60), $breakOverMinutes % 60);

    // ================= PERMISSION =================
    $permission = AttendancePermission::where('user_id', $employee->id)
        ->whereDate('attendance_date', $date)
        ->where('status', 'approved')
        ->first();

  $totalPermissionHours = AttendancePermission::where('user_id', $employee->id)
    ->where('status', 'approved')
    ->whereDate('attendance_date', $date) // 🔥 better than where()
    ->sum('permission_hours');

    // ================= LEAVES =================
    $totalLeaves = Leave::where('user_id', $employee->id)
        ->where('status', 'approved')
        ->whereMonth('leave_date', $currentMonth)
        ->whereYear('leave_date', $currentYear)
        ->count();

    // ================= RESPONSE =================
    $attendanceData = [
        'check_in' => [
            'time' => ($attendance && $attendance->check_in && $attendance->check_in !== '00:00:00')
                ? $attendance->check_in
                : '--:--:--',
            'lat'  => $attendance->checkin_lat ?? '--',
            'lon'  => $attendance->checkin_lon ?? '--',
        ],
        'check_out' => [
            'time' => $attendance->check_out ?? '--:--:--',
            'lat'  => $attendance->checkout_lat ?? '--',
            'lon'  => $attendance->checkout_lon ?? '--',
        ],
        'worked_hours' => $workedHours,
        'overtime_hours' => $attendance->overtimed_hours ?? '--:--:--',
        'late_checkin_time' => $attendance->late_checkin_time ?? '--:--',
        'late_checkin' => $attendance ? (bool) $attendance->late_checkin : false,
        'remaining_hours' => $remainingHours,
        'break_in' => $attendance->break_in ?? '--:--',
        'break_out' => $attendance->break_out ?? '--:--',
        'total_break_minutes' => $breakTotalHHMM,
        'break_remaining_minutes' => $breakRemainingHHMM,
        'break_over_minutes' => $breakOverHHMM,
        // 'late_minutes' => $totalLateHHMM,
        'type' => $attendance->type ?? 'ABSENT',
        'permission_status' => $permission ? true : false,
        'permission_time' => $permission->permission_hours ?? '00:00',
        'totals' => [
            'total_present' => $totalPresent,
            'total_absent' => $totalAbsent,
            'total_permission' => $totalPermissionHours,
            'total_late_hours' => $totalLateHHMM
        ]
    ];

    return response()->json([
        'success' => true,
        'date' => $date,
        'attendance' => $attendanceData,
    ]);
}
public function latelist(Request $request): JsonResponse
{
    \Log::info('📥 Late List API called', $request->all());

    $user = $request->user();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated'
        ], 401);
    }

    // ✅ Validate only month & year
    $request->validate([
        'month' => 'required|integer|min:1|max:12',
        'year'  => 'required|integer|min:2000|max:2100',
    ]);

    $month = $request->month;
    $year  = $request->year;

    // ================= ATTENDANCES =================
    $attendances = Attendance::where('user_id', $user->id)
        ->whereMonth('attendance_date', $month)
        ->whereYear('attendance_date', $year)
        ->where('late_checkin', 1)
        ->orderBy('attendance_date', 'asc')
        ->get();

    // ================= SUMMARY =================
    $lateCount = $attendances->count();

    $totalLateMinutes = 0;

    foreach ($attendances as $att) {
        if ($att->late_checkin_time) {
            [$h, $m] = explode(':', $att->late_checkin_time);
            $totalLateMinutes += ($h * 60) + $m;
        }
    }

    $hours = floor($totalLateMinutes / 60);
    $minutes = $totalLateMinutes % 60;

    // ================= LIST =================
    $lateList = $attendances->map(function ($att) {

        return [
            'date' => Carbon::parse($att->attendance_date)->format('Y-m-d'),
            'check_in' => $att->check_in ?? '-:--:--',
            'late_checkin_time' => $att->late_checkin_time ?? '--:--',
            'late_checkin' => (bool) $att->late_checkin,
        ];
    });

    // ================= FINAL RESPONSE =================
    return response()->json([
        'success' => true,
        'data' => [
            'user_id' => $user->id,
            'employee_name' => $user->name,

            'month' => $month,
            'year' => $year,

            'late_count' => $lateCount,
            'total_late_minutes' => $totalLateMinutes,
            'total_late_time' => sprintf('%02d:%02d', $hours, $minutes),

            'late_list' => $lateList,
        ]
    ]);
}

public function homepagelistiddate(Request $request): JsonResponse
{
    \Log::info('📥 HomePage API called', $request->all());

    $request->validate([
        'user_id' => 'required|exists:users,id',
        'date'    => 'required|date'
    ]);

    $userId = $request->user_id;
    $date   = Carbon::parse($request->date)->format('Y-m-d');

    $employee = User::find($userId);

    if (!$employee) {
        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ], 404);
    }

    // ================= TODAY ATTENDANCE =================
    $attendance = Attendance::where('user_id', $userId)
        ->whereDate('attendance_date', $date)
        ->first();

    // ================= SHIFT =================
    $workedHours = '--:--';
    $remainingHours = '--:--';

    $shiftStart = Carbon::createFromFormat('H:i:s', $employee->start_time ?? '09:00:00');
    $shiftEnd   = Carbon::createFromFormat('H:i:s', $employee->end_time ?? '18:30:00');
    $shiftSeconds = $shiftStart->diffInSeconds($shiftEnd);

    if ($attendance && $attendance->check_in) {

        if ($attendance->check_out && $attendance->check_out != '00:00:00') {
            $workedHours = $attendance->worked_hours ?? '--:--';
            $remainingHours = $attendance->remaining_hours ?? '--:--';
        } else {
            $checkinTime = Carbon::parse($date . ' ' . $attendance->check_in);
            $now = Carbon::parse($date . ' ' . Carbon::now()->format('H:i:s'));

$workedSeconds = $checkinTime->lessThan($now)
    ? $checkinTime->diffInSeconds($now)
    : 0;
    $remainingSeconds = max($shiftSeconds - $workedSeconds, 0);

            $workedMinutes = floor($workedSeconds / 60);
            $remainingMinutes = floor($remainingSeconds / 60);

            $workedHours = sprintf('%02d:%02d', floor($workedMinutes / 60), $workedMinutes % 60);
            $remainingHours = sprintf('%02d:%02d', floor($remainingMinutes / 60), $remainingMinutes % 60);
        }
    }

    // ================= MONTHLY TOTALS =================
    $currentMonth = Carbon::parse($date)->month;
    $currentYear  = Carbon::parse($date)->year;

    $allAttendances = Attendance::where('user_id', $userId)
        ->whereMonth('attendance_date', $currentMonth)
        ->whereYear('attendance_date', $currentYear)
        ->get();

    $totalPresent = $allAttendances->where('type', 'PRESENT')->count();
    $totalAbsent  = $allAttendances->where('type', 'ABSENT')->count();

    $totalLateMinutes = 0;

    foreach ($allAttendances as $att) {

        if ($att->late_checkin_time) {
            [$h, $m] = explode(':', $att->late_checkin_time);
            $totalLateMinutes += intval($h) * 60 + intval($m);
        }
    }

    $totalLateHHMM = sprintf('%02d:%02d', floor($totalLateMinutes / 60), $totalLateMinutes % 60);

    // ================= BREAK =================
    $totalBreakMinutes = $attendance->total_break_minutes ?? 0;
    $breakRemainingMinutes = $attendance->break_remaining_minutes ?? 0;
    $breakOverMinutes = $attendance->break_over_minutes ?? 0;

    $breakTotalHHMM = sprintf('%02d:%02d', floor($totalBreakMinutes / 60), $totalBreakMinutes % 60);
    $breakRemainingHHMM = sprintf('%02d:%02d', floor($breakRemainingMinutes / 60), $breakRemainingMinutes % 60);
    $breakOverHHMM = sprintf('%02d:%02d', floor($breakOverMinutes / 60), $breakOverMinutes % 60);

    // ================= PERMISSION =================
    $permission = AttendancePermission::where('user_id', $userId)
        ->whereDate('attendance_date', $date)
        ->where('status', 'approved')
        ->first();

    $totalPermissionHours = AttendancePermission::where('user_id', $userId)
        ->where('status', 'approved')
        ->sum('permission_hours');

    // ================= LEAVES =================
    $totalLeaves = Leave::where('user_id', $userId)
        ->where('status', 'approved')
        ->whereMonth('leave_date', $currentMonth)
        ->whereYear('leave_date', $currentYear)
        ->count();

    // ================= RESPONSE =================
    $attendanceData = [
        'check_in' => [
            'time' => ($attendance && $attendance->check_in && $attendance->check_in !== '00:00:00')
                ? $attendance->check_in
                : '--:--:--',
            'lat'  => $attendance->checkin_lat ?? '--',
            'lon'  => $attendance->checkin_lon ?? '--',
        ],
        'check_out' => [
            'time' => $attendance->check_out ?? '--:--:--',
            'lat'  => $attendance->checkout_lat ?? '--',
            'lon'  => $attendance->checkout_lon ?? '--',
        ],
        'worked_hours' => $workedHours,
        'overtime_hours' => $attendance->overtimed_hours ?? '--:--:--',
        'late_checkin_time' => $attendance->late_checkin_time ?? '--:--',
        'late_checkin' => $attendance ? (bool) $attendance->late_checkin : false,
        'remaining_hours' => $remainingHours,
        'break_in' => $attendance->break_in ?? '--:--',
        'break_out' => $attendance->break_out ?? '--:--',
        'total_break_minutes' => $breakTotalHHMM,
        'break_remaining_minutes' => $breakRemainingHHMM,
        'break_over_minutes' => $breakOverHHMM,
        // 'late_minutes' => $totalLateHHMM,
        'type' => $attendance->type ?? 'ABSENT',
        'permission_status' => $permission ? true : false,
        'permission_time' => $permission->permission_hours ?? '00:00',
       'selfimgin' => $attendance->selfie_img 
    ? asset('storage/app/public/' . $attendance->selfie_img) 
    : null,

'selfimgout' => $attendance->checkout_selfie_img 
    ? asset('storage/app/public/' . $attendance->checkout_selfie_img) 
    : null,
        'totals' => [
            'total_present' => $totalPresent,
            'total_absent' => $totalAbsent,
            'total_permission' => $totalPermissionHours,
            'total_late_hours' => $totalLateHHMM
        ]
    ];

    return response()->json([
        'success' => true,
        'date' => $date,
        'attendance' => $attendanceData,
    ]);
}
  public function homepagelistByUser(Request $request): JsonResponse
{
    \Log::info('📥 HomePage API called', $request->all());

    $request->validate([
        'user_id' => 'required|integer'
    ]);

    $employee = User::find($request->user_id);

    if (!$employee) {
        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ], 404);
    }

    $date = Carbon::now()->format('Y-m-d');

    // ================= TODAY ATTENDANCE =================
    $attendance = Attendance::where('user_id', $employee->id)
        ->whereDate('attendance_date', $date)
        ->first();

    // ================= SHIFT =================
    $workedHours = '--:--';
    $remainingHours = '--:--';

    $shiftStart = Carbon::createFromFormat('H:i:s', $employee->start_time ?? '09:00:00');
    $shiftEnd   = Carbon::createFromFormat('H:i:s', $employee->end_time ?? '18:30:00');

    $shiftSeconds = $shiftStart->diffInSeconds($shiftEnd);

    if ($attendance && $attendance->check_in) {

        if ($attendance->check_out && $attendance->check_out != '00:00:00') {

            $workedHours = $attendance->worked_hours ?? '--:--';
            $remainingHours = $attendance->remaining_hours ?? '--:--';

        } else {

            $checkinTime = Carbon::parse($date . ' ' . $attendance->check_in);
            $now = Carbon::now();

$workedSeconds = $checkinTime->lessThan($now)
    ? $checkinTime->diffInSeconds($now)
    : 0;
    $remainingSeconds = max($shiftSeconds - $workedSeconds, 0);

            $workedHours = sprintf('%02d:%02d', floor($workedSeconds / 3600), ($workedSeconds / 60) % 60);
            $remainingHours = sprintf('%02d:%02d', floor($remainingSeconds / 3600), ($remainingSeconds / 60) % 60);
        }
    }

    // ================= MONTHLY =================
    $currentMonth = Carbon::now()->month;
    $currentYear  = Carbon::now()->year;

    $allAttendances = Attendance::where('user_id', $employee->id)
        ->whereMonth('attendance_date', $currentMonth)
        ->whereYear('attendance_date', $currentYear)
        ->get();

    $totalPresent = $allAttendances->where('type', 'PRESENT')->count();
    $totalAbsent  = $allAttendances->where('type', 'ABSENT')->count();

    $totalWorkedMinutes = 0;
    $totalLateMinutes = 0;
    $totalBreakMinutes = 0;

   foreach ($allAttendances as $att) {

    // ✅ Worked time
    if ($att->check_in && $att->check_out && $att->check_out !== '00:00:00') {

        $checkIn = Carbon::parse($att->attendance_date . ' ' . $att->check_in);
        $checkOut = Carbon::parse($att->attendance_date . ' ' . $att->check_out);

        if ($checkOut->greaterThan($checkIn)) {
            $totalWorkedMinutes += $checkIn->diffInMinutes($checkOut);
        }
    }

    // ✅ Late time
    if ($att->late_checkin_time && str_contains($att->late_checkin_time, ':')) {
        [$h, $m] = explode(':', $att->late_checkin_time);
        $totalLateMinutes += ((int)$h * 60) + (int)$m;
    }

    // ✅ Break time
    if ($att->break_in && $att->break_out) {

        $breakIn = Carbon::parse($att->attendance_date . ' ' . $att->break_in);
        $breakOut = Carbon::parse($att->attendance_date . ' ' . $att->break_out);

        if ($breakOut->greaterThan($breakIn)) {
            $totalBreakMinutes += $breakIn->diffInMinutes($breakOut);
        }
    }
}

    // Format totals
    $totalWorkedHHMM = sprintf('%02d:%02d', floor($totalWorkedMinutes / 60), $totalWorkedMinutes % 60);
    $totalLateHHMM   = sprintf('%02d:%02d', floor($totalLateMinutes / 60), $totalLateMinutes % 60);
    $breakTotalHHMM  = sprintf('%02d:%02d', floor($totalBreakMinutes / 60), $totalBreakMinutes % 60);

    // Optional limits
    $breakLimitMinutes = 60; // 1 hour limit
    $breakRemainingMinutes = max($breakLimitMinutes - $totalBreakMinutes, 0);
    $breakOverMinutes = max($totalBreakMinutes - $breakLimitMinutes, 0);

    $breakRemainingHHMM = sprintf('%02d:%02d', floor($breakRemainingMinutes / 60), $breakRemainingMinutes % 60);
    $breakOverHHMM = sprintf('%02d:%02d', floor($breakOverMinutes / 60), $breakOverMinutes % 60);

    // ================= PERMISSION =================
    $permission = AttendancePermission::where('user_id', $employee->id)
        ->whereDate('attendance_date', $date)
        ->where('status', 'approved')
        ->first();

    $totalPermissionHours = AttendancePermission::where('user_id', $employee->id)
        ->where('status', 'approved')
        ->sum('permission_hours');

    // ================= LEAVES =================
    $totalLeaves = Leave::where('user_id', $employee->id)
        ->where('status', 'approved')
        ->whereMonth('leave_date', $currentMonth)
        ->whereYear('leave_date', $currentYear)
        ->count();

    // ================= RESPONSE =================
    $attendanceData = [

        'check_in' => [
            'time' => $attendance->check_in ?? '--:--',
            'lat'  => $attendance->checkin_lat ?? '--',
            'lon'  => $attendance->checkin_lon ?? '--',
        ],

        'check_out' => [
            'time' => $attendance->check_out ?? '--:--',
            'lat'  => $attendance->checkout_lat ?? '--',
            'lon'  => $attendance->checkout_lon ?? '--',
        ],

        'worked_hours' => $workedHours,
        'remaining_hours' => $remainingHours,
        'overtime_hours' => $attendance->overtimed_hours ?? '--:--',
        'late_checkin_time' => $attendance->late_checkin_time ?? '--:--',
        'late_checkin' => $attendance ? (bool) $attendance->late_checkin : false,
        'type' => $attendance->type ?? 'ABSENT',

        // Break
        'break_in' => $attendance->break_in ?? '--:--',
        'break_out' => $attendance->break_out ?? '--:--',
        // 'total_break' => $breakTotalHHMM,
        // 'break_remaining' => $breakRemainingHHMM,
        // 'break_over' => $breakOverHHMM,
          'total_break_minutes' => $breakTotalHHMM,
        'break_remaining_minutes' => $breakRemainingHHMM,
        'break_over_minutes' => $breakOverHHMM,

        // Permission
        'permission_time' => $permission->permission_hours ?? '00:00',
        'permission_status' => $permission ? true : false,

        // Images
        'selfimgin' => ($attendance && $attendance->selfie_img)
            ? asset('storage/app/public/' . $attendance->selfie_img)
            : null,

        'selfimgout' => ($attendance && $attendance->checkout_selfie_img)
            ? asset('storage/app/public/' . $attendance->checkout_selfie_img)
            : null,

        // Totals
        'totals' => [
            'total_present' => $totalPresent,
            'total_absent' => $totalAbsent,
            'total_permission' => $totalPermissionHours,
            'total_late_hours' => $totalLateHHMM,
            'total_worked_hours' => $totalWorkedHHMM,
            'total_leaves' => $totalLeaves
        ]
    ];

    return response()->json([
        'success' => true,
        'employee' => [
            'id' => $employee->id,
            'name' => $employee->name,
            'empid' => $employee->empid,
            'profile_image' => $employee->profile_img
                ? url('public/images/profile/' . $employee->profile_img)
                : null
        ],
        'date' => $date,
        'attendance' => $attendanceData,
    ]);
}

public function getMonthlySummary(Request $request): JsonResponse
{
    try {

        \Log::info('📥 Monthly Summary API called', $request->all());

        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'month'   => 'required|integer|min:1|max:12',
            'year'    => 'required|integer|min:2000|max:2100',
        ]);

        $userId = $request->user_id;
        $month  = $request->month;
        $year   = $request->year;

        // ================= TOTAL DAYS =================
        $totalDays = Carbon::create($year, $month)->daysInMonth;

        // ================= CURRENT DATE LOGIC =================
        $today = Carbon::today();

        if ($month == $today->month && $year == $today->year) {
            $totalDaysTillNow = $today->day;
        } else {
            $totalDaysTillNow = $totalDays;
        }

        // ================= HOLIDAYS =================
        $holidays = Holiday::whereMonth('holiday_date', $month)
            ->whereYear('holiday_date', $year)
            ->count();

        // ✅ Holidays till current date only
        $holidaysTillNow = Holiday::whereMonth('holiday_date', $month)
            ->whereYear('holiday_date', $year)
            ->whereDay('holiday_date', '<=', $totalDaysTillNow)
            ->count();

        // ✅ Working days till today
        $workingDays = $totalDaysTillNow - $holidaysTillNow;

        // ================= ATTENDANCE =================
        $attendances = Attendance::where('user_id', $userId)
            ->whereMonth('attendance_date', $month)
            ->whereYear('attendance_date', $year)
            ->orderBy('attendance_date', 'asc')
            ->get();

$presentCount = $attendances->reduce(function ($carry, $att) {
    if (in_array($att->type, ['PRESENT', 'ONDUTY'])) {
        return $carry + 1;
    }

    if ($att->type === 'HALFDAY') {
        return $carry + 0.5; // ✅ FIX
    }

    return $carry;
}, 0);

      // ================= LEAVES =================

$leaveData = Leave::where('user_id', $userId)
    ->where('status', 'approved')
    ->whereMonth('leave_date', $month)
    ->whereYear('leave_date', $year)
    ->get();

$leaveCount = $leaveData->sum('duration');

// ✅ Casual Leave
$casualLeave = $leaveData->filter(function ($leave) {

    $type = strtolower(trim($leave->leave_type));

    return in_array($type, [
        'casual',
        'casual leave',
        'cl'
    ]);

})->sum('duration');

// ✅ LOP Leave
$lopLeave = $leaveData->filter(function ($leave) {

    $type = strtolower(trim($leave->leave_type));

    return in_array($type, [
        'lop',
        'loss of pay'
    ]);

})->sum('duration');

        // ✅ FIXED ABSENT (only till today)
        $absentCount = $workingDays - ($presentCount + $leaveCount);
        $absentCount = max($absentCount, 0);

        // ================= PERMISSIONS =================
        $permissions = AttendancePermission::where('user_id', $userId)
            ->where('status', 'approved')
            ->whereMonth('attendance_date', $month)
            ->whereYear('attendance_date', $year)
            ->get()
            ->keyBy(function ($item) {
                return Carbon::parse($item->attendance_date)->format('Y-m-d');
            });

        // ================= LATE TRACK =================
        $totalLateMinutes = 0;
        
                // ================= HOLIDAYS =================
        $holidays = Holiday::whereMonth('holiday_date', $month)
            ->whereYear('holiday_date', $year)
            ->count();

        $workingDays = $totalDays - $holidays;


        // ================= ATTENDANCE LIST =================
        $attendanceList = $attendances->map(function ($att) use ($permissions, &$totalLateMinutes) {

            $date = Carbon::parse($att->attendance_date)->format('Y-m-d');
            $permission = $permissions[$date] ?? null;

            // ================= BREAK =================
            $breakMinutes = 0;

            if (!empty($att->break_in) && !empty($att->break_out)) {
                try {
                    $breakIn  = Carbon::parse($att->attendance_date . ' ' . $att->break_in);
                    $breakOut = Carbon::parse($att->attendance_date . ' ' . $att->break_out);

                    $breakMinutes = abs($breakIn->diffInMinutes($breakOut));
                } catch (\Exception $e) {
                    $breakMinutes = 0;
                }
            }

            $breakMinutes = max($breakMinutes, 0);

            $breakHHMM = sprintf(
                '%02d:%02d',
                floor($breakMinutes / 60),
                $breakMinutes % 60
            );

            // ================= LATE SUM =================
            if (!empty($att->late_checkin_time)) {
                $parts = explode(':', $att->late_checkin_time);
                $totalLateMinutes += ((int)($parts[0] ?? 0) * 60) + ((int)($parts[1] ?? 0));
            }

            return [
                'date' => $date,
                'check_in' => $att->check_in ?? '-:--:--',
                'check_out' => $att->check_out ?? '-:--:--',
                'late_checkin_time' => $att->late_checkin_time ?? '--:--',
                'late_checkin' => (bool) $att->late_checkin,
                'type' => $att->type ?? 'ABSENT',

                'break_in' => $att->break_in ?? '--:--',
                'break_out' => $att->break_out ?? '--:--',
                'total_break_minutes' => $breakHHMM,

                'permission_status' => $permission ? true : false,
                'permission_time' => $permission->permission_hours ?? '00:00',
            ];
        });

        // ================= LATE FORMAT =================
        $totalLateHHMM = sprintf(
            '%02d:%02d',
            floor($totalLateMinutes / 60),
            $totalLateMinutes % 60
        );
        
        $user = User::find($userId);


        // ================= FINAL RESPONSE =================
        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $userId,
                        'salary' => $user->salary ?? 0,

                'month' => $month,
                'year' => $year,

                'total_days' => $totalDays,
                'total_holidays' => $holidays,
                'working_days' => $workingDays,
'leave_days' => $leaveCount,

'casual_leave' => $casualLeave,

'lop_leave' => $lopLeave,
                'present_days' => $presentCount,
                'absent_days' => $absentCount,
                'leave_days' => $leaveCount,

                'total_late_time' => $totalLateHHMM,

                'attendance' => $attendanceList,
            ]
        ]);

    } catch (\Exception $e) {

        \Log::error('🔥 Monthly Summary Error', [
            'message' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}

public function empwm(Request $request): JsonResponse
{
    \Log::info('📥 empwm API called', ['request' => $request->all()]);

    $employee = $request->user(); // Authenticated user

    if (!$employee) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated'
        ], 401);
    }

    // Use the query parameter 'wm' instead of 'period'
    $wm = $request->input('wm', 'month'); // default to month
    $startDate = $request->input('start_date'); // optional, only for week

    $query = Attendance::where('user_id', $employee->id);

    if ($wm === 'week') {
        if ($startDate) {
            $start = Carbon::parse($startDate)->startOfWeek();
            $end = Carbon::parse($startDate)->endOfWeek();
        } else {
            $start = Carbon::now()->startOfWeek();
            $end = Carbon::now()->endOfWeek();
        }
        $query->whereBetween('attendance_date', [$start->format('Y-m-d'), $end->format('Y-m-d')]);
    } else {
        // month
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();
        $query->whereBetween('attendance_date', [$start->format('Y-m-d'), $end->format('Y-m-d')]);
    }

    $attendances = $query->orderBy('attendance_date', 'asc')->get();

    $data = $attendances->map(function ($att) {
        return [
            'date' => Carbon::parse($att->attendance_date)->format('Y-m-d'),
            'check_in' => $att->check_in ?? '-:--:--',
            'check_out' => $att->check_out ?? '-:--:--',
              'late_checkin_time' => $att->late_checkin_time ?? '--:--',
            'late_checkin' => (bool) $att->late_checkin,
            'type' => $att->type ?? 'ABSENT',
        ];
    });

    return response()->json([
        'success' => true,
        'period' => $wm,
        // 'start_date' => $start->format('Y-m-d'),
        // 'end_date' => $end->format('Y-m-d'),
        'attendance' => $data
    ]);
}
public function attendanceListMonthly(Request $request)
{
    \Log::info('📥 Attendance List Monthly API called', ['request'=>$request->all()]);

    $userId = $request->user_id;
    $monthInput = strtolower($request->month);

    if(!$userId){
        return response()->json([
            'success'=>false,
            'message'=>'user_id is required'
        ],400);
    }

    $user = User::find($userId);

    if(!$user){
        return response()->json([
            'success'=>false,
            'message'=>'User not found'
        ],404);
    }

    try{
        $monthNumber = Carbon::parse($monthInput)->month;
    }catch(\Exception $e){
        return response()->json([
            'success'=>false,
            'message'=>'Invalid month'
        ],400);
    }

    $year = Carbon::now()->year;
    $daysInMonth = Carbon::create($year,$monthNumber,1)->daysInMonth;

    // users list
    $users = $user->role_id == 1 ? User::all() : User::where('id',$userId)->get();

    $data = [];

    foreach($users as $emp){

        $totalPresent = 0;
        $totalAbsent = 0;
        $totalLeave = 0;
        $totalHalfday = 0;
        $totalPermission = 0;

        for($day=1; $day <= $daysInMonth; $day++){

            $date = Carbon::create($year,$monthNumber,$day)->format('Y-m-d');

            $attendance = Attendance::where('user_id',$emp->id)
                ->whereDate('attendance_date',$date)
                ->first();

            $permission = AttendancePermission::where('user_id',$emp->id)
                ->whereDate('attendance_date',$date)
                ->where('status','approved')
                ->first();

            $leave = Leave::where('user_id',$emp->id)
                ->whereDate('leave_date',$date)
                ->where('status','approved')
                ->first();

            if($permission){
                $totalPermission++;
            }

            if($leave){
                $totalLeave++;
            }

            if($attendance){

                if($attendance->type == 'PRESENT'){
                    $totalPresent++;
                }

                if($attendance->type == 'ABSENT'){
                    $totalAbsent++;
                }

                if($attendance->type == 'HALF_DAY'){
                    $totalHalfday++;
                }

                $data[] = [

                    'user_id' => $emp->id,
                    'date' => $date,

                    'check_in' => $attendance->check_in ?? '--:--:--',
                    'check_out' => $attendance->check_out ?? '--:--:--',

                    'worked_hours' => $attendance->worked_hours ?? '--:--',
                    'remaining_hours' => $attendance->remaining_hours ?? '--:--',

                    'late_checkin_time' => $attendance->late_checkin_time ?? '--:--',
                    'late_checkin' => (bool)$attendance->late_checkin,

                    'permission_status' => $permission ? true : false,
                    'permission_time' => $permission->permission_hours ?? '00:00',

                    'type' => $attendance->type ?? 'ABSENT'
                ];

            }else{

                $totalAbsent++;

                $data[] = [

                    'user_id' => $emp->id,
                    'date' => $date,

                    'check_in' => '--:--:--',
                    'check_out' => '--:--:--',

                    'worked_hours' => '--:--',
                    'remaining_hours' => '--:--',

                    'late_checkin_time' => '--:--',
                    'late_checkin' => false,

                    'permission_status' => $permission ? true : false,
                    'permission_time' => $permission->permission_hours ?? '00:00',

                    'type' => 'ABSENT'
                ];
            }
        }

        $totals = [
            'total_present'=>$totalPresent,
            'total_absent'=>$totalAbsent,
            'total_leave'=>$totalLeave,
            'total_halfday'=>$totalHalfday,
            'total_permission'=>$totalPermission
        ];
    }

    return response()->json([
        'success'=>true,
        'month'=>$monthInput,
        'data'=>$data,
        'totals'=>$totals
    ]);
}


}




