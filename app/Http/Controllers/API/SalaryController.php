<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\User;
use App\Models\SalarySlip;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Holiday;
use App\Models\AttendancePermission;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SalaryController extends Controller
{
 public function generateSalary(Request $request): JsonResponse
{
    try {

        $request->validate([
            'date' => 'required|date',
            'user_id' => 'nullable|exists:users,id',
        ]);

        // ================= DATE =================

        $dateInput = Carbon::parse($request->date);

        $month = $dateInput->month;
        $year  = $dateInput->year;

        $startDate = Carbon::create($year, $month, 1);

        // ✅ ONLY TILL REQUEST DATE
        $endDate = $dateInput->copy();

        // ✅ TOTAL DAYS ONLY TILL REQUEST DATE
        $totalDays = $startDate->diffInDays($endDate) + 1;

        // ✅ FULL MONTH DAYS (30 / 31)
        $monthDays = $startDate->daysInMonth;

        // ================= HOLIDAYS =================

        $holidayDates = Holiday::whereBetween('holiday_date', [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            ])
            ->pluck('holiday_date')
            ->map(function ($date) {
                return Carbon::parse($date)->format('Y-m-d');
            })
            ->toArray();

        // REMOVE SUNDAY HOLIDAYS
        $filteredHolidays = array_filter($holidayDates, function ($date) {
            return !Carbon::parse($date)->isSunday();
        });

        $holidayCount = count($filteredHolidays);

        // ================= SUNDAYS =================

        $sundays = 0;

        $tempDate = $startDate->copy();

        while ($tempDate <= $endDate) {

            if ($tempDate->isSunday()) {
                $sundays++;
            }

            $tempDate->addDay();
        }

        // ================= WORKING DAYS =================

        $workingDays = $totalDays - $sundays - $holidayCount;

        $workingDays = max($workingDays, 1);

        // ================= EMPLOYEES =================

        $employees = User::where('status', 1)
            ->whereNotNull('salary');

        if ($request->filled('user_id')) {
            $employees->where('id', $request->user_id);
        }

        $employees = $employees->get();

        $salaryData = [];

        foreach ($employees as $emp) {

            $baseSalary = (float) ($emp->salary ?? 0);

            // ================= ATTENDANCE =================

            $attendances = Attendance::where('user_id', $emp->id)
                ->whereBetween('attendance_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get();

            // GROUP BY DATE
            $attendanceByDate = $attendances->groupBy(function ($item) {
                return Carbon::parse($item->attendance_date)->format('Y-m-d');
            });

            // ================= TOTAL LATE MINUTES =================

            $totalLateMinutes = $attendances
                ->where('late_checkin', 1)
                ->sum(function ($attendance) {

                    $time = trim($attendance->late_checkin_time);

                    if (
                        empty($time) ||
                        $time == '00:00' ||
                        $time == '0:00' ||
                        $time == '00:00:00'
                    ) {
                        return 0;
                    }

                    $parts = explode(':', $time);

                    $hours = (int) ($parts[0] ?? 0);
                    $minutes = (int) ($parts[1] ?? 0);

                    return ($hours * 60) + $minutes;
                });

            // ================= LEAVES =================

            $leaves = Leave::where('user_id', $emp->id)
                ->where('status', 'approved')
                ->whereBetween('leave_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get()
                ->keyBy(function ($item) {
                    return Carbon::parse($item->leave_date)->format('Y-m-d');
                });

            // ================= PERMISSIONS =================

            $permissions = AttendancePermission::where('user_id', $emp->id)
                ->where('status', 'approved')
                ->whereBetween('attendance_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get();

            // ================= INITIALIZE =================

            $presentDays       = 0;
            $paidLeaveDays     = 0;
            $halfLeaveDays     = 0;
            $lopLeaveDays      = 0;
            $absentDays        = 0;
            $permissionMinutes = 0;

            // ================= DATE LOOP =================

            $current = $startDate->copy();

            while ($current <= $endDate) {

                $date = $current->format('Y-m-d');

                // SKIP SUNDAY
                if ($current->isSunday()) {
                    $current->addDay();
                    continue;
                }

                // SKIP HOLIDAY
                if (in_array($date, $filteredHolidays)) {
                    $current->addDay();
                    continue;
                }

                $attendanceList = $attendanceByDate[$date] ?? collect();

                $leave = $leaves[$date] ?? null;

                // ================= ATTENDANCE =================

                if ($attendanceList->count() > 0) {

                    $attendance = $attendanceList->first();

                    if (
                        $attendance->type == 'PRESENT' ||
                        $attendance->type == 'ONDUTY'
                    ) {

                        $presentDays += 1;
                    }

                    elseif ($attendance->type == 'HALFDAY') {

                        $presentDays += 0.5;

                        $halfLeaveDays += 0.5;
                    }

                    elseif ($attendance->type == 'CASUAL') {

                        $paidLeaveDays += 1;
                    }
                }

                // ================= LEAVE =================

                elseif ($leave) {

                    $leaveType = strtolower($leave->leave_type ?? '');

                    if (
                        $leaveType == 'casual' ||
                        $leaveType == 'cl' ||
                        $leaveType == 'casual leave'
                    ) {

                        $paidLeaveDays += (float) $leave->duration;
                    }

                    elseif (
                        $leaveType == 'lop' ||
                        $leaveType == 'loss of pay'
                    ) {

                        $lopLeaveDays += (float) $leave->duration;
                    }

                    if ((float) $leave->duration == 0.5) {

                        $halfLeaveDays += 0.5;
                    }
                }

                // ================= ABSENT =================

                else {

                    $absentDays += 1;
                }

                $current->addDay();
            }

            // ================= PERMISSION =================

            foreach ($permissions as $permission) {

                $permissionMinutes += (float) ($permission->permission_hours ?? 0);
            }

            // ================= LATE PENALTY =================

            $latePenaltyDays = 0;

            if ($totalLateMinutes > 90) {

                $latePenaltyDays = 0.5;
            }

            // ================= TOTAL LOP =================

            $totalLopDays =
                $absentDays +
                $lopLeaveDays +
                $halfLeaveDays +
                $latePenaltyDays;

            $totalLopDays = round($totalLopDays, 2);

            // ================= PAID DAYS =================

            $paidDays = $workingDays - $totalLopDays;

            $paidDays = round($paidDays, 2);

            // ================= SALARY =================

            // ✅ PER DAY SALARY BASED ON FULL MONTH DAYS
            $perDaySalary = round($baseSalary / $monthDays, 2);

            // ✅ LATE PENALTY AMOUNT
            $latePenaltyAmount = round(
                $latePenaltyDays * $perDaySalary,
                2
            );

            // ✅ SALARY ONLY TILL REQUEST DATE
            $requestDateSalary = round(
                $perDaySalary * $totalDays,
                2
            );

            // ✅ LOP AMOUNT
            $lopAmount = round(
                $totalLopDays * $perDaySalary,
                2
            );

            // ✅ FINAL SALARY
            $finalSalary = round(
                $requestDateSalary - $lopAmount,
                2
            );

            $finalSalary = max(0, $finalSalary);

            // ================= RESPONSE =================

            $salaryData[] = [

                'user_id' => $emp->id,

                'employee_name' => $emp->name,

                'employee_id' => $emp->empid,

                'month' => $month,

                'year' => $year,

                'base_salary' => $baseSalary,

                'total_days' => $totalDays,

                'month_days' => $monthDays,

                'sundays' => $sundays,

                'holidays' => $holidayCount,

                'working_days' => $workingDays,

                'present_days' => $presentDays,

                'paid_leave_days' => $paidLeaveDays,

                'half_leave_days' => $halfLeaveDays,

                'lop_leave_days' => $lopLeaveDays,

                'absent_days' => $absentDays,

                'late_minutes' => $totalLateMinutes,

                'late_penalty_days' => $latePenaltyDays,

                'late_penalty_amount' => $latePenaltyAmount,

                'permission_minutes' => $permissionMinutes,

                'total_lop_days' => $totalLopDays,

                'paid_days' => $paidDays,

                'per_day_salary' => $perDaySalary,

                'lop_amount' => $lopAmount,

                'final_salary' => $finalSalary,
            ];
        }

        return response()->json([

            'success' => true,

            'message' => 'Salary generated successfully',

            'month' => $month,

            'year' => $year,

            'from_date' => $startDate->format('Y-m-d'),

            'to_date' => $endDate->format('Y-m-d'),

            'total_employees' => count($salaryData),

            'data' => $salaryData

        ]);

    } catch (\Exception $e) {

        return response()->json([

            'success' => false,

            'message' => $e->getMessage(),

        ], 500);
    }
}
    
 public function generateSalarydaily(Request $request): JsonResponse
{
    try {

        $request->validate([
            'date' => 'required|date',
            'user_id' => 'nullable|exists:users,id',
        ]);

        // ================= DATE =================

        $dateInput = Carbon::parse($request->date);

        $month = $dateInput->month;
        $year  = $dateInput->year;

        $startDate = Carbon::create($year, $month, 1);

        // ✅ ONLY TILL REQUEST DATE
        $endDate = $dateInput->copy();

        // ✅ TOTAL DAYS ONLY TILL REQUEST DATE
        $totalDays = $startDate->diffInDays($endDate) + 1;

        // ✅ FULL MONTH DAYS (30 / 31)
        $monthDays = $startDate->daysInMonth;

        // ================= HOLIDAYS =================

        $holidayDates = Holiday::whereBetween('holiday_date', [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            ])
            ->pluck('holiday_date')
            ->map(function ($date) {
                return Carbon::parse($date)->format('Y-m-d');
            })
            ->toArray();

        // REMOVE SUNDAY HOLIDAYS
        $filteredHolidays = array_filter($holidayDates, function ($date) {
            return !Carbon::parse($date)->isSunday();
        });

        $holidayCount = count($filteredHolidays);

        // ================= SUNDAYS =================

        $sundays = 0;

        $tempDate = $startDate->copy();

        while ($tempDate <= $endDate) {

            if ($tempDate->isSunday()) {
                $sundays++;
            }

            $tempDate->addDay();
        }

        // ================= WORKING DAYS =================

        $workingDays = $totalDays - $sundays - $holidayCount;

        $workingDays = max($workingDays, 1);

        // ================= EMPLOYEES =================

        $employees = User::where('status', 1)
            ->whereNotNull('salary');

        if ($request->filled('user_id')) {
            $employees->where('id', $request->user_id);
        }

        $employees = $employees->get();

        $salaryData = [];

        foreach ($employees as $emp) {

            $baseSalary = (float) ($emp->salary ?? 0);

            // ================= ATTENDANCE =================

            $attendances = Attendance::where('user_id', $emp->id)
                ->whereBetween('attendance_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get();

            // GROUP BY DATE
            $attendanceByDate = $attendances->groupBy(function ($item) {
                return Carbon::parse($item->attendance_date)->format('Y-m-d');
            });

            // ================= TOTAL LATE MINUTES =================

            $totalLateMinutes = $attendances
                ->where('late_checkin', 1)
                ->sum(function ($attendance) {

                    $time = trim($attendance->late_checkin_time);

                    if (
                        empty($time) ||
                        $time == '00:00' ||
                        $time == '0:00' ||
                        $time == '00:00:00'
                    ) {
                        return 0;
                    }

                    $parts = explode(':', $time);

                    $hours = (int) ($parts[0] ?? 0);
                    $minutes = (int) ($parts[1] ?? 0);

                    return ($hours * 60) + $minutes;
                });

            // ================= LEAVES =================

            $leaves = Leave::where('user_id', $emp->id)
                ->where('status', 'approved')
                ->whereBetween('leave_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get()
                ->keyBy(function ($item) {
                    return Carbon::parse($item->leave_date)->format('Y-m-d');
                });

            // ================= PERMISSIONS =================

            $permissions = AttendancePermission::where('user_id', $emp->id)
                ->where('status', 'approved')
                ->whereBetween('attendance_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get();

            // ================= INITIALIZE =================

            $presentDays       = 0;
            $paidLeaveDays     = 0;
            $halfLeaveDays     = 0;
            $lopLeaveDays      = 0;
            $absentDays        = 0;
            $permissionMinutes = 0;

            // ================= DATE LOOP =================

            $current = $startDate->copy();

            while ($current <= $endDate) {

                $date = $current->format('Y-m-d');

                // SKIP SUNDAY
                if ($current->isSunday()) {
                    $current->addDay();
                    continue;
                }

                // SKIP HOLIDAY
                if (in_array($date, $filteredHolidays)) {
                    $current->addDay();
                    continue;
                }

                $attendanceList = $attendanceByDate[$date] ?? collect();

                $leave = $leaves[$date] ?? null;

                // ================= ATTENDANCE =================

                if ($attendanceList->count() > 0) {

                    $attendance = $attendanceList->first();

                    if (
                        $attendance->type == 'PRESENT' ||
                        $attendance->type == 'ONDUTY'
                    ) {

                        $presentDays += 1;
                    }

                    elseif ($attendance->type == 'HALFDAY') {

                        $presentDays += 0.5;

                        $halfLeaveDays += 0.5;
                    }

                    elseif ($attendance->type == 'CASUAL') {

                        $paidLeaveDays += 1;
                    }
                }

                // ================= LEAVE =================

                elseif ($leave) {

                    $leaveType = strtolower($leave->leave_type ?? '');

                    if (
                        $leaveType == 'casual' ||
                        $leaveType == 'cl' ||
                        $leaveType == 'casual leave'
                    ) {

                        $paidLeaveDays += (float) $leave->duration;
                    }

                    elseif (
                        $leaveType == 'lop' ||
                        $leaveType == 'loss of pay'
                    ) {

                        $lopLeaveDays += (float) $leave->duration;
                    }

                    if ((float) $leave->duration == 0.5) {

                        $halfLeaveDays += 0.5;
                    }
                }

                // ================= ABSENT =================

                else {

                    $absentDays += 1;
                }

                $current->addDay();
            }

            // ================= PERMISSION =================

            foreach ($permissions as $permission) {

                $permissionMinutes += (float) ($permission->permission_hours ?? 0);
            }

            // ================= LATE PENALTY =================

            $latePenaltyDays = 0;

            if ($totalLateMinutes > 90) {

                $latePenaltyDays = 0.5;
            }

            // ================= TOTAL LOP =================

            $totalLopDays =
                $absentDays +
                $lopLeaveDays +
                $halfLeaveDays +
                $latePenaltyDays;

            $totalLopDays = round($totalLopDays, 2);

            // ================= PAID DAYS =================

            $paidDays = $workingDays - $totalLopDays;

            $paidDays = round($paidDays, 2);

            // ================= SALARY =================

            // ✅ PER DAY SALARY BASED ON FULL MONTH DAYS
            $perDaySalary = round($baseSalary / $monthDays, 2);

            // ✅ LATE PENALTY AMOUNT
            $latePenaltyAmount = round(
                $latePenaltyDays * $perDaySalary,
                2
            );

            // ✅ SALARY ONLY TILL REQUEST DATE
            $requestDateSalary = round(
                $perDaySalary * $totalDays,
                2
            );

            // ✅ LOP AMOUNT
            $lopAmount = round(
                $totalLopDays * $perDaySalary,
                2
            );

            // ✅ FINAL SALARY
            $finalSalary = round(
                $requestDateSalary - $lopAmount,
                2
            );

            $finalSalary = max(0, $finalSalary);

            // ================= RESPONSE =================

            $salaryData[] = [

                'user_id' => $emp->id,

                'employee_name' => $emp->name,

                'employee_id' => $emp->empid,

                'month' => $month,

                'year' => $year,

                'base_salary' => $baseSalary,

                'total_days' => $totalDays,

                'month_days' => $monthDays,

                'sundays' => $sundays,

                'holidays' => $holidayCount,

                'working_days' => $workingDays,

                'present_days' => $presentDays,

                'paid_leave_days' => $paidLeaveDays,

                'half_leave_days' => $halfLeaveDays,

                'lop_leave_days' => $lopLeaveDays,

                'absent_days' => $absentDays,

                'late_minutes' => $totalLateMinutes,

                'late_penalty_days' => $latePenaltyDays,

                'late_penalty_amount' => $latePenaltyAmount,

                'permission_minutes' => $permissionMinutes,

                'total_lop_days' => $totalLopDays,

                'paid_days' => $paidDays,

                'per_day_salary' => $perDaySalary,

                'lop_amount' => $lopAmount,

                'final_salary' => $finalSalary,
            ];
        }

        return response()->json([

            'success' => true,

            'message' => 'Salary generated successfully',

            'month' => $month,

            'year' => $year,

            'from_date' => $startDate->format('Y-m-d'),

            'to_date' => $endDate->format('Y-m-d'),

            'total_employees' => count($salaryData),

            'data' => $salaryData

        ]);

    } catch (\Exception $e) {

        return response()->json([

            'success' => false,

            'message' => $e->getMessage(),

        ], 500);
    }
}
   public function generateSalaryByDate(Request $request): JsonResponse
{
    try {

        \Log::info('💰 Generate Salary By Date API Called', $request->all());

        $request->validate([
            'date' => 'required|date',
        ]);

        $selectedDate = Carbon::parse($request->date);

        // ✅ Take month/year from selected date
        $month = $selectedDate->month;
        $year  = $selectedDate->year;

        // ================= ALL EMPLOYEES =================
$employees = User::where('status', 1)
            ->whereNotNull('salary')
            ->get();
        $responseData = [];

        foreach ($employees as $emp) {

            $baseSalary = (float) ($emp->salary ?? 0);

            // ================= DATE =================
            $startDate = Carbon::create($year, $month, 1);

            // ✅ Only till selected date
            $endDate = $selectedDate->copy();

            $totalDays = $endDate->day;

            // ================= HOLIDAYS =================
            $holidayDates = Holiday::whereMonth('holiday_date', $month)
                ->whereYear('holiday_date', $year)
                ->pluck('holiday_date')
                ->map(function ($date) {
                    return Carbon::parse($date)->format('Y-m-d');
                })
                ->toArray();

            // ❌ Remove Sundays from holidays
            $filteredHolidays = array_filter($holidayDates, function ($date) {
                return !Carbon::parse($date)->isSunday();
            });

            // ================= HOLIDAY COUNT =================
            $holidayCount = 0;

            foreach ($filteredHolidays as $holiday) {

                if ($holiday <= $endDate->format('Y-m-d')) {
                    $holidayCount++;
                }
            }

            // ================= SUNDAYS =================
            $sundays = 0;

            $currentSunday = $startDate->copy();

            while ($currentSunday <= $endDate) {

                if ($currentSunday->isSunday()) {
                    $sundays++;
                }

                $currentSunday->addDay();
            }

            // ================= WORKING DAYS =================
            $fullMonthEnd = $startDate->copy()->endOfMonth();

            $monthSundays = 0;

            $tempSunday = $startDate->copy();

            while ($tempSunday <= $fullMonthEnd) {

                if ($tempSunday->isSunday()) {
                    $monthSundays++;
                }

                $tempSunday->addDay();
            }

            $workingDays =
                $startDate->daysInMonth -
                $monthSundays -
                count($filteredHolidays);

            $workingDays = max($workingDays, 1);

            // ================= ATTENDANCE =================
            $attendances = Attendance::where('user_id', $emp->id)
                ->whereBetween('attendance_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get()
                ->keyBy(function ($item) {
                    return Carbon::parse($item->attendance_date)->format('Y-m-d');
                });

            // ================= LEAVES =================
            $leaves = Leave::where('user_id', $emp->id)
                ->where('status', 'approved')
                ->whereBetween('leave_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get()
                ->keyBy(function ($item) {
                    return Carbon::parse($item->leave_date)->format('Y-m-d');
                });

            // ================= PERMISSIONS =================
            $permissions = AttendancePermission::where('user_id', $emp->id)
                ->where('status', 'approved')
                ->whereBetween('attendance_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get();

            // ================= INITIALIZE =================
            $presentDays      = 0;
            $paidLeaveDays    = 0;
            $halfLeaveDays    = 0;
            $lopLeaveDays     = 0;
            $absentDays       = 0;
            $totalLateMinutes = 0;
            $permissionMinutes = 0;

            // ================= DAY LOOP =================
            $current = $startDate->copy();

            while ($current <= $endDate) {

                $date = $current->format('Y-m-d');

                // ❌ Skip Sunday
                if ($current->isSunday()) {
                    $current->addDay();
                    continue;
                }

                // ❌ Skip Holiday
                if (in_array($date, $filteredHolidays)) {
                    $current->addDay();
                    continue;
                }

                $attendance = $attendances[$date] ?? null;
                $leave      = $leaves[$date] ?? null;

                // ================= ATTENDANCE =================
                if ($attendance) {

                    $attendanceType = strtoupper(trim($attendance->type));

                    // ✅ PRESENT / ONDUTY
                    if (
                        $attendanceType == 'PRESENT' ||
                        $attendanceType == 'ONDUTY'
                    ) {

                        $presentDays += 1;
                    }

                    // ✅ HALF DAY
                    elseif (
                        $attendanceType == 'HALFDAY' ||
                        $attendanceType == 'HALF DAY'
                    ) {

                        $presentDays += 0.5;

                        // Half salary deduction
                        $halfLeaveDays += 0.5;
                    }

                    // ✅ LATE MINUTES
                    $totalLateMinutes += (int) ($attendance->late_minutes ?? 0);
                }

                // ================= LEAVE =================
                elseif ($leave) {

                    $leaveType = strtolower(trim($leave->leave_type ?? ''));

                    // ✅ CASUAL / CL = PAID
                    if (
                        $leaveType == 'casual' ||
                        $leaveType == 'cl' ||
                        $leaveType == 'casual leave'
                    ) {

                        $paidLeaveDays += (float) $leave->duration;
                    }

                    // ❌ LOP
                    elseif (
                        $leaveType == 'lop' ||
                        $leaveType == 'loss of pay'
                    ) {

                        $lopLeaveDays += (float) $leave->duration;
                    }

                    // ✅ HALF DAY LEAVE
                    if ((float) $leave->duration == 0.5) {

                        $halfLeaveDays += 0.5;
                    }
                }

                // ❌ ABSENT
                else {

                    $absentDays += 1;
                }

                $current->addDay();
            }

            // ================= PERMISSION =================
            foreach ($permissions as $permission) {

                $permissionMinutes += (float) ($permission->permission_hours ?? 0);
            }

            // ================= LATE PENALTY =================
            $latePenaltyDays = 0;

            if ($totalLateMinutes > 90) {

                $latePenaltyDays = 0.5;
            }

            // ================= TOTAL LOP =================
            $totalLopDays =
                $absentDays +
                $lopLeaveDays +
                $halfLeaveDays +
                $latePenaltyDays;

            $totalLopDays = round($totalLopDays, 2);

            // ================= PAID DAYS =================
            $paidDays =
                $workingDays - $totalLopDays;

            $paidDays = round($paidDays, 2);

            // ================= SALARY =================
            $perDaySalary = $baseSalary / $workingDays;

            $lopAmount = round(
                $totalLopDays * $perDaySalary,
                2
            );

            // ✅ Salary till selected date
            $finalSalary = round(
                $baseSalary - $lopAmount,
                2
            );

            $finalSalary = max(0, $finalSalary);

            // ================= RESPONSE =================
            $responseData[] = [

                'user_id' => $emp->id,

                'employee_name' => $emp->name,

                'employee_id' => $emp->empid,

                'month' => (string) $month,

                'year' => (string) $year,

                'base_salary' => round($baseSalary, 2),

                'total_days' => $totalDays,

                'sundays' => $sundays,

                'holidays' => $holidayCount,

                'working_days' => $workingDays,

                'present_days' => round($presentDays, 2),

                'paid_leave_days' => round($paidLeaveDays, 2),

                'half_leave_days' => round($halfLeaveDays, 2),

                'lop_leave_days' => round($lopLeaveDays, 2),

                'absent_days' => round($absentDays, 2),

                'late_minutes' => $totalLateMinutes,

                'late_penalty_days' => $latePenaltyDays,

                'permission_minutes' => $permissionMinutes,

                'total_lop_days' => $totalLopDays,

                'paid_days' => $paidDays,

                'per_day_salary' => round($perDaySalary, 2),

                'lop_amount' => $lopAmount,

                'final_salary' => $finalSalary,
            ];
        }

        return response()->json([

            'success' => true,

            'date' => $selectedDate->format('Y-m-d'),

            'total_employees' => count($responseData),

            'data' => $responseData

        ]);

    } catch (\Exception $e) {

        \Log::error('🔥 Salary Generate Error', [

            'message' => $e->getMessage(),

            'line' => $e->getLine(),

            'file' => $e->getFile()
        ]);

        return response()->json([

            'success' => false,

            'message' => 'Something went wrong',

            'error' => $e->getMessage()

        ], 500);
    }
}
    
 public function generateSalarymonth(Request $request)
{
    try {

        \Log::info('💰 Generate Monthly Salary API Called', $request->all());

        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year'  => 'required|integer|min:2000|max:2100',
        ]);

        $month = $request->month;
        $year  = $request->year;

        // ================= DATE =================

        $startDate = Carbon::create($year, $month, 1);

        $endDate = $startDate->copy()->endOfMonth();

        $totalDays = $startDate->daysInMonth;

        // ✅ FULL MONTH DAYS
        $monthDays = $startDate->daysInMonth;

        // ================= HOLIDAYS =================

        $holidayDates = Holiday::whereBetween('holiday_date', [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            ])
            ->pluck('holiday_date')
            ->map(function ($date) {
                return Carbon::parse($date)->format('Y-m-d');
            })
            ->toArray();

        // ✅ REMOVE SUNDAY HOLIDAYS
        $filteredHolidays = array_filter($holidayDates, function ($date) {
            return !Carbon::parse($date)->isSunday();
        });

        $holidayCount = count($filteredHolidays);

        // ================= SUNDAYS =================

        $sundays = 0;

        $tempDate = $startDate->copy();

        while ($tempDate <= $endDate) {

            if ($tempDate->isSunday()) {
                $sundays++;
            }

            $tempDate->addDay();
        }

        // ================= WORKING DAYS =================

        $workingDays = $totalDays - $sundays - $holidayCount;

        $workingDays = max($workingDays, 1);

        // ================= EMPLOYEES =================

        $employees = User::where('status', 1)
            ->whereNotNull('salary')
            ->get();

        $savedData = [];

        foreach ($employees as $emp) {

            $baseSalary = (float) ($emp->salary ?? 0);

            if ($baseSalary <= 0) {
                continue;
            }

            // ================= ATTENDANCE =================

            $attendances = Attendance::where('user_id', $emp->id)
                ->whereBetween('attendance_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get();

            // GROUP BY DATE
            $attendanceByDate = $attendances->groupBy(function ($item) {
                return Carbon::parse($item->attendance_date)->format('Y-m-d');
            });

            // ================= TOTAL LATE MINUTES =================

            $totalLateMinutes = $attendances
                ->where('late_checkin', 1)
                ->sum(function ($attendance) {

                    $time = trim($attendance->late_checkin_time);

                    if (
                        empty($time) ||
                        $time == '00:00' ||
                        $time == '0:00' ||
                        $time == '00:00:00'
                    ) {
                        return 0;
                    }

                    $parts = explode(':', $time);

                    $hours = (int) ($parts[0] ?? 0);
                    $minutes = (int) ($parts[1] ?? 0);

                    return ($hours * 60) + $minutes;
                });

            // ================= LEAVES =================

            $leaves = Leave::where('user_id', $emp->id)
                ->where('status', 'approved')
                ->whereBetween('leave_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get()
                ->keyBy(function ($item) {
                    return Carbon::parse($item->leave_date)->format('Y-m-d');
                });

            // ================= PERMISSIONS =================

            $permissions = AttendancePermission::where('user_id', $emp->id)
                ->where('status', 'approved')
                ->whereBetween('attendance_date', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ])
                ->get();

            // ================= INITIALIZE =================

            $presentDays       = 0;
            $paidLeaveDays     = 0;
            $halfLeaveDays     = 0;
            $lopLeaveDays      = 0;
            $absentDays        = 0;
            $permissionMinutes = 0;

            // ================= DATE LOOP =================

            $current = $startDate->copy();

            while ($current <= $endDate) {

                $date = $current->format('Y-m-d');

                // ✅ SKIP SUNDAY
                if ($current->isSunday()) {

                    $current->addDay();

                    continue;
                }

                // ✅ SKIP HOLIDAY
                if (in_array($date, $filteredHolidays)) {

                    $current->addDay();

                    continue;
                }

                $attendanceList = $attendanceByDate[$date] ?? collect();

                $leave = $leaves[$date] ?? null;

                // ================= ATTENDANCE =================

                if ($attendanceList->count() > 0) {

                    $attendance = $attendanceList->first();

                    // ✅ PRESENT / ONDUTY
                    if (
                        $attendance->type == 'PRESENT' ||
                        $attendance->type == 'ONDUTY'
                    ) {

                        $presentDays += 1;
                    }

                    // ✅ HALF DAY
                    elseif ($attendance->type == 'HALFDAY') {

                        $presentDays += 0.5;

                        $halfLeaveDays += 0.5;
                    }

                    // ✅ CASUAL
                    elseif ($attendance->type == 'CASUAL') {

                        $paidLeaveDays += 1;
                    }
                }

                // ================= LEAVE =================

                elseif ($leave) {

                    $leaveType = strtolower($leave->leave_type ?? '');

                    // ✅ PAID LEAVE
                    if (
                        $leaveType == 'casual' ||
                        $leaveType == 'cl' ||
                        $leaveType == 'casual leave'
                    ) {

                        $paidLeaveDays += (float) $leave->duration;
                    }

                    // ✅ LOP
                    elseif (
                        $leaveType == 'lop' ||
                        $leaveType == 'loss of pay'
                    ) {

                        $lopLeaveDays += (float) $leave->duration;
                    }

                    // ✅ HALF DAY LEAVE
                    if ((float) $leave->duration == 0.5) {

                        $halfLeaveDays += 0.5;
                    }
                }

                // ================= ABSENT =================

                else {

                    $absentDays += 1;
                }

                $current->addDay();
            }

            // ================= PERMISSION =================

            foreach ($permissions as $permission) {

                $permissionMinutes += (float) ($permission->permission_hours ?? 0);
            }

            // ================= LATE PENALTY =================

            $latePenaltyDays = 0;

            if ($totalLateMinutes > 90) {

                $latePenaltyDays = 0.5;
            }

            // ================= TOTAL LOP =================

            $totalLopDays =
                $absentDays +
                $lopLeaveDays +
                $halfLeaveDays +
                $latePenaltyDays;

            $totalLopDays = round($totalLopDays, 2);

            // ================= PAID DAYS =================

            $paidDays = $workingDays - $totalLopDays;

            $paidDays = round($paidDays, 2);

            // ================= SALARY =================

            // ✅ PER DAY SALARY BASED ON FULL MONTH DAYS
            $perDaySalary = round($baseSalary / $monthDays, 2);

            // ✅ LATE PENALTY AMOUNT
            $latePenaltyAmount = round(
                $latePenaltyDays * $perDaySalary,
                2
            );

            // ✅ FULL MONTH SALARY
            $requestDateSalary = round(
                $perDaySalary * $monthDays,
                2
            );

            // ✅ LOP AMOUNT
            $lopAmount = round(
                $totalLopDays * $perDaySalary,
                2
            );

            // ✅ FINAL SALARY
            $finalSalary = round(
                $requestDateSalary - $lopAmount,
                2
            );

            $finalSalary = max(0, $finalSalary);

            // ==================================================
            // NEW DATA ARRAY
            // ==================================================

            $newData = [

                'base_salary'        => $baseSalary,
                'worked_days'        => $paidDays,
                'absent_days'        => $absentDays,
                'overtime_hours'     => 0,
                'overtime_pay'       => 0,
                'lop_days'           => $totalLopDays,
                'lop_amount'         => $lopAmount,
                'final_salary'       => $finalSalary,
                'generated_at'       => now(),

                // EXTRA FIELDS
                'present_days'       => $presentDays,
                'paid_leave_days'    => $paidLeaveDays,
                'half_leave_days'    => $halfLeaveDays,
                'lop_leave_days'     => $lopLeaveDays,
                'late_minutes'       => $totalLateMinutes,
                'late_penalty_days'  => $latePenaltyDays,
                'permission_minutes' => $permissionMinutes,
                'month_days'         => $monthDays,
                'total_days'         => $totalDays,
                'working_days'       => $workingDays,
                'per_day_salary'     => $perDaySalary,
            ];

            // ==================================================
            // CHECK EXISTING SALARY SLIP
            // ==================================================

            $salarySlip = SalarySlip::where('user_id', $emp->id)
                ->where('month', $month)
                ->where('year', $year)
                ->first();

            // ==================================================
            // CREATE NEW
            // ==================================================

            if (!$salarySlip) {

                $salarySlip = new SalarySlip();

                $salarySlip->user_id = $emp->id;
                $salarySlip->month   = $month;
                $salarySlip->year    = $year;

                $salarySlip->fill($newData);

                $salarySlip->save();
            }

            // ==================================================
            // UPDATE ONLY IF CHANGED
            // ==================================================

            else {

                $hasChanges = false;

                foreach ($newData as $key => $value) {

                    if ((string)$salarySlip->$key !== (string)$value) {

                        $hasChanges = true;

                        break;
                    }
                }

                // ✅ ONLY UPDATE CHANGED EMPLOYEE
                if ($hasChanges) {

                    $salarySlip->fill($newData);

                    $salarySlip->save();
                }
            }

            // ================= RESPONSE =================

            $savedData[] = [

                'salary_slip_id' => $salarySlip->id,

                'user_id' => $emp->id,

                'employee_name' => $emp->name,

                'employee_id' => $emp->empid,

                'month' => $month,

                'year' => $year,

                'base_salary' => $baseSalary,

                'total_days' => $totalDays,

                'month_days' => $monthDays,

                'sundays' => $sundays,

                'holidays' => $holidayCount,

                'working_days' => $workingDays,

                'present_days' => $presentDays,

                'paid_leave_days' => $paidLeaveDays,

                'half_leave_days' => $halfLeaveDays,

                'lop_leave_days' => $lopLeaveDays,

                'absent_days' => $absentDays,

                'late_minutes' => $totalLateMinutes,

                'late_penalty_days' => $latePenaltyDays,

                'late_penalty_amount' => $latePenaltyAmount,

                'permission_minutes' => $permissionMinutes,

                'total_lop_days' => $totalLopDays,

                'paid_days' => $paidDays,

                'per_day_salary' => $perDaySalary,

                'lop_amount' => $lopAmount,

                'final_salary' => $finalSalary,
            ];
        }

        return response()->json([

            'success' => true,

            'message' => 'Monthly salary generated successfully',

            'month' => $month,

            'year' => $year,

            'from_date' => $startDate->format('Y-m-d'),

            'to_date' => $endDate->format('Y-m-d'),

            'total_employees' => count($savedData),

            'data' => $savedData

        ]);

    } catch (\Exception $e) {

        \Log::error('🔥 Salary Generate Error', [

            'message' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile(),
        ]);

        return response()->json([

            'success' => false,

            'message' => 'Something went wrong',

            'error' => $e->getMessage()

        ], 500);
    }
}

public function getSalarySlips(Request $request): JsonResponse
{
    try {

        \Log::info('📄 Get Salary Slips API Called', $request->all());

        $request->validate([
            'month'   => 'required|integer|min:1|max:12',
            'year'    => 'required|integer|min:2000|max:2100',
            'user_id' => 'nullable|integer|exists:users,id',
        ]);

        $month  = $request->month;
        $year   = $request->year;
        $userId = $request->user_id ?? null;

        // ================= QUERY =================
        $query = SalarySlip::with('user')
            ->where('month', $month)
            ->where('year', $year);

        // ✅ IF USER ID GIVEN
        if ($userId) {
            $query->where('user_id', $userId);
        }

        // ================= FETCH =================
        $salarySlips = $query
            ->orderBy('id', 'desc')
            ->get();

        // ================= NO DATA =================
        if ($salarySlips->isEmpty()) {

            return response()->json([
                'success' => false,
                'message' => 'No salary slips found',
            ], 404);
        }

        // ================= RESPONSE =================
        $data = $salarySlips->map(function ($slip) {

            return [

                'salary_slip_id' => $slip->id,

                'user_id' => $slip->user_id,

                'employee_name' => $slip->user->name ?? null,

                'employee_id' => $slip->user->empid ?? null,

                'month' => $slip->month,

                'year' => $slip->year,

                'base_salary' => (float) $slip->base_salary,
                                'per_day_salary' => (float) $slip->per_day_salary,


                'worked_days' => (float) $slip->worked_days,

                'present_days' => (float) $slip->present_days,

                'paid_leave_days' => (float) $slip->paid_leave_days,

                'half_leave_days' => (float) $slip->half_leave_days,

                'lop_leave_days' => (float) $slip->lop_leave_days,

                'absent_days' => (float) $slip->absent_days,

                'late_minutes' => (int) $slip->late_minutes,

                'late_penalty_days' => (float) $slip->late_penalty_days,

                'permission_minutes' => (float) $slip->permission_minutes,

                'lop_days' => (float) $slip->lop_days,

                'lop_amount' => (float) $slip->lop_amount,

                'overtime_hours' => (float) $slip->overtime_hours,

                'overtime_pay' => (float) $slip->overtime_pay,

                'final_salary' => (float) $slip->final_salary,

                'generated_at' => $slip->generated_at,

                'created_at' => $slip->created_at,
            ];
        });

        return response()->json([

            'success' => true,

            'message' => 'Salary slips fetched successfully',

            'month' => $month,

            'year' => $year,

            'total_records' => $salarySlips->count(),

            'data' => $data

        ]);

    } catch (\Exception $e) {

        \Log::error('🔥 Get Salary Slips Error', [

            'message' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile(),
        ]);

        return response()->json([

            'success' => false,

            'message' => 'Something went wrong',

            'error' => $e->getMessage()

        ], 500);
    }
}

public function salarySlipList(Request $request)
{
    try {

        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year'  => 'required|integer|min:2000|max:2100',
        ]);

        $month = $request->month;
        $year  = $request->year;

        // ================= GET DATA =================

        $salarySlips = SalarySlip::with('user')
            ->where('month', $month)
            ->where('year', $year)
            ->orderBy('id', 'desc')
            ->get();

        // ================= RESPONSE DATA =================

        $data = $salarySlips->map(function ($salarySlip) {

            // ✅ TOTAL DAYS IN MONTH
            $totalDays = cal_days_in_month(
                CAL_GREGORIAN,
                $salarySlip->month,
                $salarySlip->year
            );

            // ✅ WORKING DAYS (EXCLUDING SUNDAYS)
            $workingDays = collect(range(1, $totalDays))
                ->filter(function ($day) use ($salarySlip) {

                    $date = Carbon::create(
                        $salarySlip->year,
                        $salarySlip->month,
                        $day
                    );

                    return $date->dayOfWeek != Carbon::SUNDAY;
                })
                ->count();

            return [

                'salary_slip_id' => $salarySlip->id,

                'user_id' => $salarySlip->user_id,

                'employee_name' => $salarySlip->user->name ?? '',

                'employee_id' => $salarySlip->user->empid ?? '',

                'month' => $salarySlip->month,

                'year' => $salarySlip->year,

                'base_salary' => $salarySlip->base_salary,

                // ✅ DYNAMIC DAYS
                'total_days' => $totalDays,

                'month_days' => $totalDays,

                'working_days' => $workingDays,

                'present_days' => $salarySlip->present_days,

                'paid_leave_days' => $salarySlip->paid_leave_days,

                'half_leave_days' => $salarySlip->half_leave_days,

                'lop_leave_days' => $salarySlip->lop_leave_days,

                'absent_days' => $salarySlip->absent_days,

                'late_minutes' => $salarySlip->late_minutes,

                'late_penalty_days' => $salarySlip->late_penalty_days,

                'permission_minutes' => $salarySlip->permission_minutes,

                'worked_days' => $salarySlip->worked_days,

                'lop_days' => $salarySlip->lop_days,

                'per_day_salary' => $salarySlip->per_day_salary,

                'lop_amount' => $salarySlip->lop_amount,

                'final_salary' => $salarySlip->final_salary,

                'generated_at' => $salarySlip->generated_at,
            ];
        });

        return response()->json([

            'success' => true,

            'message' => 'Salary slip list fetched successfully',

            'month' => $month,

            'year' => $year,

            'total_employees' => $salarySlips->count(),

            'data' => $data

        ]);

    } catch (\Exception $e) {

        \Log::error('🔥 Salary Slip List Error', [

            'message' => $e->getMessage(),

            'line' => $e->getLine(),

            'file' => $e->getFile(),
        ]);

        return response()->json([

            'success' => false,

            'message' => 'Something went wrong',

            'error' => $e->getMessage()

        ], 500);
    }
}

public function salarySlipUser(Request $request)
{
    try {

        $request->validate([

            'user_id' => 'required|exists:users,id',

            'month' => 'required|integer|min:1|max:12',

            'year'  => 'required|integer|min:2000|max:2100',
        ]);

        $userId = $request->user_id;

        $month = $request->month;

        $year  = $request->year;

        // ================= GET DATA =================

        $salarySlip = SalarySlip::with('user')
            ->where('user_id', $userId)
            ->where('month', $month)
            ->where('year', $year)
            ->first();

        // ✅ NO DATA
        if (!$salarySlip) {

            return response()->json([

                'success' => false,

                'message' => 'Salary slip not found'

            ], 404);
        }

        // ================= DAYS CALCULATION =================

        $totalDays = cal_days_in_month(
            CAL_GREGORIAN,
            $salarySlip->month,
            $salarySlip->year
        );

        // ✅ WORKING DAYS (EXCLUDING SUNDAYS)
        $workingDays = collect(range(1, $totalDays))
            ->filter(function ($day) use ($salarySlip) {

                $date = Carbon::create(
                    $salarySlip->year,
                    $salarySlip->month,
                    $day
                );

                return $date->dayOfWeek != Carbon::SUNDAY;
            })
            ->count();
            
            // ================= HOLIDAYS =================

$holidays = Holiday::whereMonth('holiday_date', $month)
    ->whereYear('holiday_date', $year)
    ->count();

        // ================= RESPONSE =================

        $data = [

            'salary_slip_id' => $salarySlip->id,

            'user_id' => $salarySlip->user_id,

            'employee_name' => $salarySlip->user->name ?? '',

            'employee_id' => $salarySlip->user->empid ?? '',

            'month' => $salarySlip->month,

            'year' => $salarySlip->year,

            'base_salary' => $salarySlip->base_salary,

            'total_days' => $totalDays,

            'month_days' => $totalDays,
            'total_holidays' => $holidays,


            'working_days' => $workingDays,

            'present_days' => $salarySlip->present_days,

            'paid_leave_days' => $salarySlip->paid_leave_days,

            'half_leave_days' => $salarySlip->half_leave_days,

            'lop_leave_days' => $salarySlip->lop_leave_days,

            'absent_days' => $salarySlip->absent_days,

            'late_minutes' => $salarySlip->late_minutes,

            'late_penalty_days' => $salarySlip->late_penalty_days,

            'permission_minutes' => $salarySlip->permission_minutes,

            'worked_days' => $salarySlip->worked_days,

            'lop_days' => $salarySlip->lop_days,

            'per_day_salary' => $salarySlip->per_day_salary,

            'lop_amount' => $salarySlip->lop_amount,

            'final_salary' => $salarySlip->final_salary,

            'generated_at' => $salarySlip->generated_at,
        ];

        return response()->json([

            'success' => true,

            'message' => 'Salary slip fetched successfully',

            'data' => $data

        ]);

    } catch (\Exception $e) {

        \Log::error('🔥 Salary Slip User Error', [

            'message' => $e->getMessage(),

            'line' => $e->getLine(),

            'file' => $e->getFile(),
        ]);

        return response()->json([

            'success' => false,

            'message' => 'Something went wrong',

            'error' => $e->getMessage()

        ], 500);
    }
}
}