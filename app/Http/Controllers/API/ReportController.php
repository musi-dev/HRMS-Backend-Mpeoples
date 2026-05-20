<?php
   
namespace App\Http\Controllers\API;
   
use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController as BaseController;
use App\Models\Attendance;
use App\Models\User;
use App\Models\Useractivity;
use App\Http\Resources\ReportResource;
use Illuminate\Support\Facades\Auth;
use Validator;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonPeriod;
   
class ReportController extends BaseController
{
    
    
    public function workhourReport(Request $request): JsonResponse{
        
          $input = $request->all();
        $month = $input['month'];
        $year = $input['year'];
     
$requiredDailyHours = 9;

$workingDays = 26;
//$requiredMonthlySeconds = $workingDays * $requiredDailyHours * 3600; //hrs

$requiredMonthlyHours = $workingDays * $requiredDailyHours;

$attendanceData = DB::table('users')
    ->leftJoin('attendance', function ($join) use ($workingDays,  $month,  $year) {
        $join->on('users.id', '=', 'attendance.user_id')
         ->whereMonth('attendance.attendance_date', $month)
             ->whereYear('attendance.attendance_date', $year);
             
    })->leftJoin('user_leaves', function ($join) use ($workingDays, $month, $year) {
        $join->on('users.id', '=', 'user_leaves.user_id')
            ->whereMonth('user_leaves.from_date', $month)
             ->whereYear('user_leaves.from_date', $year)
             ->where('user_leaves.status', 'approved')
             ->whereIn('user_leaves.activity_type', ['leave', 'cl', 'halfday']);
    })   
    ->select(
        'users.id as employee_id',
        'users.name as employee_name',
        DB::raw("ROUND(SUM(TIMESTAMPDIFF(SECOND, attendance.check_in, attendance.check_out)) / 3600, 2) as total_worked_hours"),

        // Count actual leave days, treating half-days as 0.5
        DB::raw("ROUND(SUM(
            CASE 
                WHEN user_leaves.activity_type = 'halfday' THEN 0.5 
                WHEN user_leaves.activity_type = 'leave' THEN 1 
                WHEN user_leaves.activity_type = 'cl' THEN 1 
                ELSE 0 
            END
        ), 2) as leave_days"),

        DB::raw("(" . $workingDays . " - 
            ROUND(SUM(
                CASE 
                    WHEN user_leaves.activity_type = 'half' THEN 0.5 
                    WHEN user_leaves.activity_type = 'full' THEN 1 
                    ELSE 0 
                END
            ), 2)) as required_work_days"),


        DB::raw("ROUND(((" .$workingDays . " - 
            SUM(CASE 
                WHEN user_leaves.activity_type = 'halfday' THEN 0.5 
                WHEN user_leaves.activity_type = 'leave' THEN 1 
                ELSE 0 
            END)) * $requiredDailyHours) 
            - SUM(TIMESTAMPDIFF(SECOND, attendance.check_in, attendance.check_out)) / 3600, 2) as shortage_hours")
    )
    // ->select(
    //     'users.id as employee_id',
    //     'users.name as employee_name',
    //     DB::raw("ROUND(SUM(TIMESTAMPDIFF(SECOND, attendance.check_in, attendance.check_out)) / 3600, 2) as total_worked_hours"),
    //   DB::raw("(" . $workingDays . " - COUNT(DISTINCT user_leaves.id)) as required_work_days"),
    //     DB::raw("ROUND(((" . $workingDays . " - COUNT(DISTINCT user_leaves.id)) * $requiredDailyHours), 2) as required_work_hours"),
    //     DB::raw("ROUND(((" . $workingDays . " - COUNT(DISTINCT user_leaves.id)) * $requiredDailyHours) 
    //         - SUM(TIMESTAMPDIFF(SECOND, attendance.check_in, attendance.check_out)) / 3600, 2) as shortage_hours")
    // )
    
    // ->select(
    //     'users.id as employee_id',
    //     'users.name as employee_name',
    //     DB::raw("
    //         SUM(TIMESTAMPDIFF(SECOND, attendance.check_in, attendance.check_out)) 
    //         as total_worked_seconds
    //     "),
    //     DB::raw("$requiredMonthlySeconds as required_work_seconds"),
    //     DB::raw("(
    //         $requiredMonthlySeconds - 
    //         SUM(TIMESTAMPDIFF(SECOND, attendance.check_in, attendance.check_out))
    //     ) as shortage_seconds"),
    //     DB::raw("SEC_TO_TIME(
    //         $requiredMonthlySeconds - 
    //         SUM(TIMESTAMPDIFF(SECOND, attendance.check_in, attendance.check_out))
    //     ) as shortage_time_formatted")
    // )
    ->groupBy('users.id', 'users.name')
    ->get();
    
     
        return $this->sendResponse($attendanceData, 'Report retrieved successfully.');
    }

      public function getLeaveReportUserForMonth(Request $request): JsonResponse
     {
        
 

  $input = $request->all();
        $month = $input['month'];
        $year = $input['year'];
         $userid = $input['userid'];
         $totalWorkingDays = 30;
        $totalWorkingDaysObj = DB::table('workdays')
    ->where('month', $month)
    ->where('year', $year)
    ->get();
      if(count($totalWorkingDaysObj) > 0){
        $totalWorkingDays = $totalWorkingDaysObj[0]->dayscount;
    }
        

$leaveCounts = DB::table('users')->where('users.id', $userid)
    ->leftJoin('user_leaves', function($join) use ($month, $year, $userid) {
        $join->on('users.id', '=', 'user_leaves.user_id')
             ->whereMonth('user_leaves.from_date', $month)
             ->whereYear('user_leaves.from_date', $year)
             ->where('user_leaves.status', 'approved')
             
             ->whereIn('user_leaves.activity_type', ['leave', 'cl','halfday', 'permission']);
    })
    ->select('users.id', 'users.name', 'users.salary', DB::raw("SUM(CASE WHEN user_leaves.activity_type = 'leave' THEN 1 ELSE 0 END) as leaves"),
        DB::raw("SUM(CASE WHEN user_leaves.activity_type = 'cl' THEN 1 ELSE 0 END) as casual_leaves"),
        DB::raw("SUM(CASE WHEN user_leaves.activity_type = 'permission' THEN 1 ELSE 0 END) as permission"), DB::raw("ROUND((users.salary / $totalWorkingDays) * 
                 SUM(CASE WHEN user_leaves.activity_type = 'leave' THEN 1 ELSE 0 END), 2) as salary_deduction"), DB::raw("ROUND(users.salary - ((users.salary / $totalWorkingDays) * 
                 SUM(CASE WHEN user_leaves.activity_type = 'leave' THEN 1 ELSE 0 END)), 2) as net_salary"), DB::raw("GROUP_CONCAT(CONCAT(user_leaves.permission_timing, ' hrs on ', DATE_FORMAT(user_leaves.from_date, '%Y-%m-%d')) SEPARATOR ', ') as permission_details"), DB::raw("$totalWorkingDays as total_working_days"))
    ->groupBy('users.id', 'users.name')
    ->get();
    
        
        return $this->sendResponse($leaveCounts, 'Report retrieved successfully.');
    }

     public function getLeaveReportForMonth(Request $request): JsonResponse
     {
        
 

  $input = $request->all();
        $month = $input['month'];
        $year = $input['year'];
        
   $totalWorkingDays = 30;
        $totalWorkingDaysObj = DB::table('workdays')
    ->where('month', $month)
    ->where('year', $year)
    ->get();
    if(count($totalWorkingDaysObj) > 0){
        $totalWorkingDays = $totalWorkingDaysObj[0]->dayscount;
    }

$leaveCounts = DB::table('users')
    ->leftJoin('user_leaves', function($join) use ($month, $year) {
        $join->on('users.id', '=', 'user_leaves.user_id')
             ->whereMonth('user_leaves.from_date', $month)
             ->whereYear('user_leaves.from_date', $year)
             ->where('user_leaves.status', 'approved')
             ->whereIn('user_leaves.activity_type', ['leave', 'cl','halfday', 'permission']);
    })
    ->select('users.id', 'users.name', 'users.salary', DB::raw("SUM(CASE WHEN user_leaves.activity_type = 'leave' THEN 1 ELSE 0 END) as leaves"),
        DB::raw("SUM(CASE WHEN user_leaves.activity_type = 'cl' THEN 1 ELSE 0 END) as casual_leaves"),
         DB::raw("SUM(CASE WHEN user_leaves.activity_type = 'halfday' THEN 1 ELSE 0 END) as halfday_leaves"),
        DB::raw("SUM(CASE WHEN user_leaves.activity_type = 'permission' THEN 1 ELSE 0 END) as permission"),
        DB::raw("ROUND((users.salary / $totalWorkingDays) * 
                 SUM(CASE WHEN user_leaves.activity_type = 'leave' THEN 1 ELSE 0 END), 2) as salary_deduction"),
                 
                 DB::raw("ROUND(users.salary - ((users.salary / $totalWorkingDays) * 
                 SUM(CASE WHEN user_leaves.activity_type = 'leave' THEN 1 ELSE 0 END)), 2) as net_salary"), 
                 DB::raw("GROUP_CONCAT(CONCAT(user_leaves.permission_timing, ' hrs on ', DATE_FORMAT(user_leaves.from_date, '%Y-%m-%d')) SEPARATOR ', ') as permission_details"), 
                 DB::raw("$totalWorkingDays as total_working_days"))
    ->groupBy('users.id', 'users.name')
    ->get();
    
        
        return $this->sendResponse($leaveCounts, 'Report retrieved successfully.');
    }

    public function getAttendanceDayForUser(Request $request): JsonResponse
{
    $request->validate([
        'date' => 'required|date',
        'user_id' => 'required|exists:users,id',
    ]);

    $date = $request->date;
    $userId = $request->user_id;

    $userInfo = User::where('id', $userId)
        ->with(['attendances' => function ($q) use ($date) {
            $q->where('attendance_date', $date);
        }])
        ->whereHas('attendances', function ($q) use ($date) {
            $q->where('attendance_date', $date);
        })
        ->get();

    $apiResponse = [
        'userinfo' => ReportResource::collection($userInfo),
    ];

    return $this->sendResponse($apiResponse, 'Report retrieved successfully.');
}


    public function getAttendanceMonthForUser(Request $request): JsonResponse
    {
        $input = $request->all();
        $userId = $input['user_id'];
        $month = $input['month'];
        $year = $input['year'];
        
      //  echo "coming";exit;
         $fromDate = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
    $toDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
    
    $users = User::with([
        'attendances' => function ($query) use ($fromDate, $toDate, $userId) {
            $query->whereBetween('attendance_date', [$fromDate, $toDate])->where('user_id', $userId);
        },
        'leaves'
    ])->where('id', $userId)->get();
 
     foreach ($users as $user) {
        $dateRange = CarbonPeriod::create($fromDate, $toDate);
        $user_id = $user->id;
        $user_name = $user->name; 
        // $userInfo = ['id' => $user->id,
        //         'user' => $user->name];
        foreach ($dateRange as $date) {
            $formattedDate = $date->toDateString();
            
             $dateStr = $date->toDateString();
            $dayName = $date->format('l'); // Full day name: Sunday, Monday, etc.

            $present = $user->attendances->contains('attendance_date', $formattedDate);
            
            
            $attendance = $user->attendances->filter(function ($a) use ($formattedDate) {
    return $a->attendance_date === $formattedDate;
})->first();


  
            
            
            
           

            $onLeave = $user->leaves->contains(function ($leave) use ($formattedDate) {
                return $formattedDate >= $leave->from_date && $formattedDate <= $leave->to_date;
            });

 
            $status = $present ? 'present' : ($onLeave ? 'leave' : 'absent');

            $report[] = [
                'attendance_date' => $formattedDate,
                'dayname' => $dayName,
                'status' => $status,
                'check_in'=> $present ? ($attendance->check_in ?  $attendance->check_in: '00:00'): '00:00',
                'check_out'=> $present ? ($attendance->check_out ?  $attendance->check_out: '00:00') : '00:00',
                'worked_hours' => $present ? ($attendance->worked_hours ?  $attendance->worked_hours: '00:00') : '00:00',
            ];
        }
    }
    
    $finalOut = ['id'=> $user_id, 'name'=> $user_name, 'attendances'=> $report];

return $this->sendResponse($finalOut, 'Report retrieved successfully.');

     
        $userInfo = User::whereHas('attendances', function($q) use($month, $userId, $year){
        $q->whereMonth('attendance_date', $month)->whereYear('attendance_date', $year)->where('user_id', $userId);
        })->get();
 
       

        $apiResponse = ['userinfo' => ReportResource::collection($userInfo)];

        
        return $this->sendResponse($apiResponse, 'Report retrieved successfully.');
         
    }

    

    
    public function getReportForDate(Request $request): JsonResponse


    {
        $input = $request->all();
        $requestDate = $input['date'];
     
        $users = User::whereHas('attendances', function($q) use($requestDate){
        $q->where('attendance_date', $requestDate);
        })->get();

        $absentUser = User::whereDoesntHave('attendances', function ($query) use($requestDate){
        $query->where('attendance_date', $requestDate);
        })->get();

        $absentminimalTimeusers = User::whereHas('attendances', function($q) use($requestDate){
        $q->where('attendance_date', $requestDate)->where('type', 'HALFDAY');
        })->get();
       

        $apiResponse = ['timeelapseuser' => ReportResource::collection($absentminimalTimeusers), 'presentUsers' => ReportResource::collection($users),
        'absentUsers' => ReportResource::collection($absentUser)];

        
        return $this->sendResponse($apiResponse, 'Report retrieved successfully.');
         
    }

    public function getReportForMonth(Request $request): JsonResponse
    {
        $input = $request->all();
        $requestyear = $input['year'];
        $requestmonth = $input['month'];
        
        


        $users = User::whereHas('attendances', function($q) use($requestmonth, $requestyear){
                $q->whereMonth('attendance_date', $requestmonth)->whereYear('attendance_date', $requestyear);
        })->get();
        return $this->sendResponse(ReportResource::collection($users), 'Report retrieved successfully.');
         
    }


    //Examples
       //$attendance = Attendance::with('user')->where('attendance_date', $requestDate);

//         $products = Product::doesntHave('categories', 'or', function($q){
//     $q->where('active', false);
// })->doesntHave('countries', 'or')->get();
 //$absentUser = User::doesntHave('attendances')->get();
    

}