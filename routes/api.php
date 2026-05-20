<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Controllers
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\API\RegisterController;
use App\Http\Controllers\API\EmployeeController;
use App\Http\Controllers\API\CompanyController;
use App\Http\Controllers\API\ReportController;
use App\Http\Controllers\API\AttendancePermissionController;
use App\Http\Controllers\API\LeaveController;
use App\Http\Controllers\API\BreakController;
use App\Http\Controllers\API\HolidayController;
use App\Http\Controllers\API\TicketController;
use App\Http\Controllers\API\SalaryController;
use App\Http\Controllers\API\AppUsageController;
use App\Http\Controllers\API\TeamController;
use App\Http\Controllers\API\ProjectController;
use App\Http\Controllers\API\TaskController;


/*
|--------------------------------------------------------------------------
| AUTH (Public)
|--------------------------------------------------------------------------
*/

Route::controller(RegisterController::class)->group(function () {
    Route::post('register', 'register');
    Route::post('login', 'login');
});

/*
|--------------------------------------------------------------------------
| TICKETS
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/task/create', [TaskController::class, 'createTask']);
    Route::get('/task/list', [TaskController::class, 'taskList']);
Route::post('/tasks-reassign', [TaskController::class, 'reassignTask']);

    Route::post('/task-update', [TaskController::class, 'updateTaskStatus']);
        Route::get('/get-Task-StatusCounts', [TaskController::class, 'getTaskStatusCounts']);

});


Route::get('/task-List-ByTeam', [TaskController::class, 'taskListByTeam']);

Route::get('/team/members-by-code', [TaskController::class, 'getTeamMembersByCode']);
Route::get('employee-tasks', [TaskController::class, 'employeeTasks']);


Route::post('/app-usage', [AppUsageController::class, 'store']);
Route::get('/app-usage-list', [AppUsageController::class, 'index']);

Route::post('/ticket/create', [TicketController::class, 'createTicket']);
Route::get('/tickets', [TicketController::class, 'listTickets']);
Route::get('/ticket/{id}', [TicketController::class, 'getTicket']);
Route::post('/ticket/status/{id}', [TicketController::class, 'updateStatus']);
Route::delete('/ticket/{id}', [TicketController::class, 'deleteTicket']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/ticket/status', [TicketController::class, 'updateStatus']);
});

Route::middleware('auth:sanctum')->get('/check-token', [RegisterController::class, 'checkToken']);

/*
|--------------------------------------------------------------------------
| SALARY
|--------------------------------------------------------------------------
*/

Route::post('/salary-generate-day', [SalaryController::class, 'generateSalaryByDate']);
Route::get('/salary-generate-day-day', [SalaryController::class, 'generateSalary']);
Route::get('/salary-Slip-List', [SalaryController::class, 'salarySlipList']);
Route::get('/salary-Slip-User', [SalaryController::class, 'salarySlipUser']);

Route::post('/generate-Salary-daily', [SalaryController::class, 'generateSalarydaily']);

Route::post('/salary-slips', [SalaryController::class, 'getSalarySlips']);
Route::post('/salary-generate-month', [SalaryController::class, 'generateSalarymonth']);


/*
|--------------------------------------------------------------------------
| HOLIDAY & NOTIFICATION
|--------------------------------------------------------------------------
*/

Route::prefix('teams')->group(function () {
    Route::get('/team-list', [TeamController::class, 'index']);
    Route::post('/team-store', [TeamController::class, 'store']);
    // Route::get('/{id}', [TeamController::class, 'show']);
    Route::post('/team-updte/{id}', [TeamController::class, 'update']);
    Route::get('/team-delete/{id}', [TeamController::class, 'destroy']);
});


Route::post('/holiday/create', [HolidayController::class, 'createHoliday']);
Route::get('/holiday/list', [HolidayController::class, 'listHoliday']);
Route::post('/holiday/update/{id}', [HolidayController::class, 'updateHoliday']);
Route::delete('/holiday/delete/{id}', [HolidayController::class, 'deleteHoliday']);
Route::get('/delete-Holiday/{id}', [HolidayController::class, 'deleteHoliday']);

// Notifications
Route::post('/notification/create', [HolidayController::class, 'storeNotification']);
Route::get('/notifications', [HolidayController::class, 'notificationList']);
Route::post('/notification/send', [HolidayController::class, 'sendNotificationById']);
Route::post('/send-holiday-notification', [HolidayController::class, 'sendHolidayNotification']);
Route::post('/send-Instant-Notification', [HolidayController::class, 'sendInstantNotification']);
Route::get('/notification-delete', [HolidayController::class, 'deleteNotification']);

/*
|--------------------------------------------------------------------------
| BREAK
|--------------------------------------------------------------------------
*/

// Route::middleware('auth:sanctum')->group(function () {

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/project/create', [ProjectController::class, 'createProject']);
});
Route::get('/project/list', [ProjectController::class, 'projectList']);
    Route::get('/team/list', [ProjectController::class, 'teamList']);
Route::post('/project/update/{id}', [ProjectController::class, 'updateProject']);
// });

Route::post('/update-break', [BreakController::class, 'updateBreak']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/mark-lunch-time', [BreakController::class, 'breakTime']);
});

/*
|--------------------------------------------------------------------------
| EMPLOYEE
|--------------------------------------------------------------------------
*/

Route::get('/profile-user', [EmployeeController::class, 'profileuser']);
Route::get('/emp-admin-date', [EmployeeController::class, 'empadmindate']);
Route::get('/update-Employee-Status', [EmployeeController::class, 'updateEmployeeStatus']);

Route::get('/roles', [EmployeeController::class, 'getRoles']);
Route::post('/add-user', [EmployeeController::class, 'adduser']);
Route::get('/remove-user', [EmployeeController::class, 'removeuser']);

Route::get('/team-by-id', [EmployeeController::class, 'getTeamById']);

Route::get('/homepage-list-ByUser', [EmployeeController::class, 'homepagelistByUser']);
Route::get('/homepage-id-date', [EmployeeController::class, 'homepagelistiddate']);

Route::get('/employee-List', [EmployeeController::class, 'employeeList']);
Route::get('/employees/inactive', [EmployeeController::class, 'inactiveEmployeeList']);

Route::get('/employee-List-roles', [EmployeeController::class, 'employeeListrole']);
Route::get('/employees/inactive/roles', [EmployeeController::class, 'inactiveEmployeeListroles']);

Route::get('/dashboard-list', [EmployeeController::class, 'dashboard']);

Route::get('/attendance-list', [EmployeeController::class, 'attendanceList']);
Route::get('/attendance-List-monthly', [EmployeeController::class, 'attendanceListmonthly']);
Route::get('/attendance-List-date', [EmployeeController::class, 'attendanceListDatewise']);

Route::get('/attendance-list-intern', [EmployeeController::class, 'attendanceListRole3']);
Route::get('/attendance-List-absent', [EmployeeController::class, 'attendanceListabsent']);
Route::get('/attendance-List-absentinten', [EmployeeController::class, 'attendanceListabsentinten']);


Route::get('/get-Monthly-Summary', [EmployeeController::class, 'getMonthlySummary']);

Route::post('/send-notification', [EmployeeController::class, 'sendNotification']);

/*
|--------------------------------------------------------------------------
| ATTENDANCE (Protected)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/mark-attendance', [EmployeeController::class, 'markAttendance']);
    Route::post('/mark-attendance-new', [EmployeeController::class, 'markAttendancenew']);

    Route::post('/attendance/by-date', [EmployeeController::class, 'getAttendanceByDate']);
    Route::post('/attendance/today', [EmployeeController::class, 'getTodayAttendance']);

    Route::get('/emp-homepagelist', [EmployeeController::class, 'homepagelist']);
    Route::get('/adm-homepagelist', [EmployeeController::class, 'homepagelistadmin']);
    Route::get('/late-list', [EmployeeController::class, 'latelist']);
    Route::get('/homepagelistadminholiday', [EmployeeController::class, 'homepagelistadminholiday']);

    Route::get('/emp-attendance-WM', [EmployeeController::class, 'empwm']);

    Route::get('/profile', [EmployeeController::class, 'profile']);
});

/*
|--------------------------------------------------------------------------
| LEAVE
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/apply-leave', [LeaveController::class, 'applyLeave']);

    Route::get('/list-of-leave', [LeaveController::class, 'leaveListmobile']);
    Route::post('/leave-action-change', [LeaveController::class, 'updateLeaveStatusmobile']);
    Route::post('/update-Leave-status', [LeaveController::class, 'updateLeaveStatus']);

});

Route::get('/leave-list', [LeaveController::class, 'leaveList']);
        Route::get('/convert-Permission-ToLeave', [LeaveController::class, 'convertPermissionToLeave']);


/*
|--------------------------------------------------------------------------
| PERMISSION
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/apply-permission', [AttendancePermissionController::class, 'applyPermission']);
    Route::post('/permission-approve', [AttendancePermissionController::class, 'approvePermissionmobile']);

    Route::get('/permission', [AttendancePermissionController::class, 'listPermissions']);
    Route::get('/list-Permissions-admin', [AttendancePermissionController::class, 'listPermissionsadmin']);
    Route::get('/permissions', [AttendancePermissionController::class, 'listPermissions']);
    Route::post('/approve-permission/{id}', [AttendancePermissionController::class, 'approvePermission']);

});

Route::get('/premissionlist', [AttendancePermissionController::class, 'listPermissionsweb']);

/*
|--------------------------------------------------------------------------
| ATTENDANCE SUMMARY
|--------------------------------------------------------------------------
*/

Route::get('/Onday-Attendance', [AttendancePermissionController::class, 'monthlyAttendance']);
Route::get('/Onday-Attendance-holiday', [AttendancePermissionController::class, 'monthlyAttendanceholiday']);

/*
|--------------------------------------------------------------------------
| PASSWORD
|--------------------------------------------------------------------------
*/

Route::post('/forgot-Password', [EmployeeController::class, 'forgotPassword']);
Route::post('/change-Password', [EmployeeController::class, 'changePassword']);
Route::post('/reset-Password', [EmployeeController::class, 'resetPassword']);
Route::post('/verify-Temporary-Password', [EmployeeController::class, 'verifyOtp']);

/*
|--------------------------------------------------------------------------
| PROFILE UPDATE
|--------------------------------------------------------------------------
*/

Route::post('/update-profile', [EmployeeController::class, 'updateProfile']);

Route::controller(EmployeeController::class)->group(function(){

    Route::get('list-user', 'listUser');
    // Route::post('add-user', 'addUser');
    Route::post('reset-employee-password', 'resetPassword');
    Route::post('update-user', 'updateUser');
    Route::post('add-activity', 'addActivity');
    Route::post('update-activity-status', 'updateActivityStatus');
    Route::post('update-user-status', 'updateUserStatus');
    Route::get('list-activity', 'listActivity');
     Route::get('list-activity-user', 'listActivityUser');
    Route::post('add-checkin', 'addCheckin');
    Route::post('add-checkout', 'addCheckout');
})->middleware('auth:sanctum');

Route::controller(CompanyController::class)->group(function(){
    Route::post('add-company', 'addCompany');
    Route::post('update-company', 'updateCompany');
    Route::post('add-branch', 'addBranch');
    Route::post('update-branch', 'updateBranch');
    Route::get('list-company', 'listCompany');
    Route::get('view-company', 'viewCompany');
    Route::get('get-branch-for-company', 'getBranchForCompany');
    Route::get('list-branch', 'listBranch');
     Route::get('get-Branch-Meters', 'getBranchMeter');
             Route::get('/branch-location/{branch_id}', 'getBranchLocation');

    Route::get('list-Branch-id/{company_id}', 'listBranchid');
})->middleware('auth:sanctum');


Route::controller(ReportController::class)->group(function(){
    Route::get('report-for-date', 'getReportForDate');
    Route::get('report-for-month', 'getReportForMonth');
    Route::get('attendance-report-for-user-day', 'getAttendanceDayForUser');
    Route::get('attendance-report-for-user-month', 'getAttendanceMonthForUser');
    Route::get('leave-report-for-month', 'getLeaveReportForMonth');
      Route::get('leave-report-for-month-user', 'getLeaveReportUserForMonth');
      Route::get('work-hour-report', 'workhourReport');

})->middleware('auth:sanctum');

 
