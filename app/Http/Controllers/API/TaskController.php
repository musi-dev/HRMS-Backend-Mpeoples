<?php

namespace App\Http\Controllers\API;



use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Task;
use App\Models\User;
use App\Models\Team;
  // ✅ UPDATE TASK STATUS (TM or TL)
 use Carbon\Carbon;



class TaskController extends Controller
{
    // ✅ CREATE TASK (Only TL)
    public function createTask(Request $request): JsonResponse
{
    $request->validate([
        'project_id'  => 'required|exists:projects,id',
        'user_id'     => 'required|exists:users,id',
        'title'       => 'required|string|max:255',
        'description' => 'nullable|string',
        'reason'      => 'nullable|string',
        'priority'    => 'required|in:very_low,low,medium,high,very_high',
    ]);

    \Log::info('🚀 Create Task API', $request->all());

    $user = auth()->user();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized'
        ], 401);
    }

    // ❌ Only TL can assign/create
    if ($user->designation !== 'TL') {
        return response()->json([
            'success' => false,
            'message' => 'Only TL can assign tasks'
        ], 403);
    }

    $assignedUser = null;

    // ✅ CASE 1: TL assigns to themselves
    if ($request->user_id == $user->id) {
        $assignedUser = $user;
    } else {
        // ✅ CASE 2: TL assigns to TM in same team
        $assignedUser = User::where('id', $request->user_id)
            ->where('designation', 'TM')
            ->where('team_id', $user->team_id)
            ->first();

        if (!$assignedUser) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid team member'
            ], 404);
        }
    }

    // ✅ Create task
    $task = Task::create([
        'project_id'  => $request->project_id,
        'assigned_to' => $assignedUser->id,
        'assigned_by' => $user->id,
        'title'       => $request->title,
        'description' => $request->description,
        'reason'      => $request->reason ?? null,
        'priority'    => $request->priority,
        'status'      => 'todo'
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Task created successfully',
        'data'    => $task
    ]);
}
public function reassignTask(Request $request): JsonResponse
{
    $request->validate([
        'id' => 'required|integer|exists:tasks,id',
        'reason' => 'nullable|string'
    ]);

    $user = auth()->user();

    // ✅ AUTH CHECK
    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized'
        ], 401);
    }

    // ❌ ONLY TL
    if ($user->designation !== 'TL') {
        return response()->json([
            'success' => false,
            'message' => 'Only TL can reassign tasks'
        ], 403);
    }

    // ✅ GET ID FROM QUERY
    $task = Task::find($request->id);

    if (!$task) {
        return response()->json([
            'success' => false,
            'message' => 'Task not found'
        ], 404);
    }

    // ❌ DO NOT ALLOW IF COMPLETED
    if ($task->status === 'completed') {
        return response()->json([
            'success' => false,
            'message' => 'Completed task cannot be reassigned'
        ], 422);
    }

    // ✅ CREATE NEW TASK (NEXT DAY)
    $newTask = Task::create([
        'project_id'  => $task->project_id,
        'assigned_to' => $task->assigned_to,
        'assigned_by' => $user->id,
        'title'       => $task->title,
        'description' => $task->description,
        'reason'      => $request->reason ?? 'Reassigned task',
        'priority'    => $task->priority,
        'status'      => 'pending',
        'type'        => 'reassign',
        'created_at'  => Carbon::now()->addDay(),
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Task reassigned successfully',
        'old_task_id' => $task->id,
        'new_task' => $newTask
    ]);
}

public function getTaskStatusCounts(Request $request): JsonResponse
{
    try {

        $user = auth()->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        // ✅ Base query
        $query = Task::query();

        // ✅ ROLE-BASED FILTER
        if ($user->designation === 'TL') {

            // 👉 TL → all team members tasks
            $query->whereHas('assignedUser', function ($q) use ($user) {
                $q->where('team_id', $user->team_id);
            });

        } elseif ($user->designation === 'TM') {

            // 👉 TM → only own tasks
            $query->where('assigned_to', $user->id);
        }

        // ✅ Counts
        $pendingCount     = (clone $query)->where('status', 'pending')->count();
        $todoCount        = (clone $query)->where('status', 'todo')->count();
        $inProgressCount  = (clone $query)->where('status', 'in-progress')->count();
        $completedCount   = (clone $query)->where('status', 'completed')->count();

        $notCompletedCount = (clone $query)
            ->where('status', '!=', 'completed')
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                // 'pending'        => $pendingCount,
                'todo'           => $todoCount,
                'in_progress'    => $inProgressCount,
                'completed'      => $completedCount,
                'not_completed'  => $notCompletedCount,
                'total'          => $query->count()
            ]
        ]);

    } catch (\Exception $e) {

        \Log::error('❌ Task Count API Error', [
            'message' => $e->getMessage()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}

    // ✅ TASK LIST (TL & TM)
   public function taskList(): JsonResponse
{
    $user = auth()->user();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized'
        ], 401);
    }

    // ✅ CURRENT MONTH FILTER
    $startOfMonth = now()->startOfMonth();
    $endOfMonth   = now()->endOfMonth();

    $query = Task::leftJoin('projects', 'tasks.project_id', '=', 'projects.id')
        ->leftJoin('users as u1', 'tasks.assigned_to', '=', 'u1.id')
        ->leftJoin('users as u2', 'tasks.assigned_by', '=', 'u2.id')
        ->whereBetween('tasks.created_at', [$startOfMonth, $endOfMonth])
        ->select(
            'tasks.id',
            'tasks.title',
            'tasks.description',
            'tasks.status',
            'tasks.reason',
            'tasks.priority',
            'tasks.start_time',
            'tasks.end_time',
            'tasks.duration',
            
            'projects.project_name',
            'u1.name as assigned_to_name',
            'u2.name as assigned_by_name',
    \DB::raw('DATE(tasks.created_at) as task_date'), // ✅ only date
        );

    // ================= TL =================
    if ($user->designation === 'TL') {

        // TL sees ALL tasks under same team (TL + TM)
        $tasks = (clone $query)
            ->whereIn('tasks.assigned_to', function ($q) use ($user) {
                $q->select('id')
                  ->from('users')
                  ->where('team_id', $user->team_id);
            })
            ->orderBy('tasks.id', 'desc')
            ->get();

        $summary = [
            'total_tasks' => $tasks->count(),
            'completed'   => $tasks->where('status', 'completed')->count(),
            'in_progress' => $tasks->where('status', 'in-progress')->count(),
            'pending'     => $tasks->where('status', 'pending')->count(),
            'hold'        => $tasks->where('status', 'hold')->count(),
        ];

        $teamMembers = User::where('team_id', $user->team_id)
            ->select('id', 'name', 'empid', 'designation')
            ->get();

        return response()->json([
            'success' => true,
            'role' => 'TL',
            'team_id' => $user->team_id,
            'summary' => $summary,
            'tasks' => $tasks,
            'team_members' => $teamMembers
        ]);
    }

    // ================= TM =================
    if ($user->designation === 'TM') {

        // TM sees ONLY their own tasks
        $tasks = (clone $query)
            ->where('tasks.assigned_to', $user->id)
            ->orderBy('tasks.id', 'desc')
            ->get();

        $summary = [
            'total_tasks' => $tasks->count(),
            'completed'   => $tasks->where('status', 'completed')->count(),
            'in_progress' => $tasks->where('status', 'in-progress')->count(),
            'pending'     => $tasks->where('status', 'pending')->count(),
            'hold'        => $tasks->where('status', 'hold')->count(),
        ];

        return response()->json([
            'success' => true,
            'role' => 'TM',
            'user_id' => $user->id,
            'summary' => $summary,
            'tasks' => $tasks
        ]);
    }

    return response()->json([
        'success' => false,
        'message' => 'Role not allowed'
    ], 403);
}

public function getTeamMembersByCode(Request $request): JsonResponse
{
    $request->validate([
        'unique_code' => 'required|string|exists:teams,unique_code'
    ]);

    // ✅ Get Team
    $team = Team::where('unique_code', $request->unique_code)->first();

    if (!$team) {
        return response()->json([
            'success' => false,
            'message' => 'Team not found'
        ], 404);
    }

    // ✅ Get ONLY TM Users (exclude TL)
    $users = User::where('team_id', $team->id)
        ->where('status', 1)
        ->where('employee_status', 'working')
        ->where('designation', 'TM')   // 🔥 ONLY TM
        ->select(
            'id',
            'empid',
            'name',
            'email',
            'mobile',
            'designation'
        )
        ->get();

    return response()->json([
        'success' => true,
        'team_name' => $team->name,
        'team_code' => $team->unique_code,
        'total_members' => $users->count(),
        'data' => $users
    ]);
}

public function taskListByTeam(Request $request): JsonResponse
{
    $request->validate([
        'team_id' => 'required|exists:users,team_id'
    ]);

    $teamId = $request->team_id;

    // ✅ CURRENT MONTH FILTER
    $startOfMonth = now()->startOfMonth();
    $endOfMonth   = now()->endOfMonth();

    $query = Task::leftJoin('projects', 'tasks.project_id', '=', 'projects.id')
        ->leftJoin('users as u1', 'tasks.assigned_to', '=', 'u1.id')
        ->leftJoin('users as u2', 'tasks.assigned_by', '=', 'u2.id')
        ->whereBetween('tasks.created_at', [$startOfMonth, $endOfMonth])
        ->select(
            'tasks.id',
            'tasks.title',
            'tasks.description',
            'tasks.status',
            'tasks.reason',
            'tasks.priority',
            'tasks.start_time',
            'tasks.end_time',
            'tasks.duration',
            'tasks.assigned_to', // ✅ IMPORTANT (for filtering)
            \DB::raw('DATE(tasks.created_at) as task_date'),
            'projects.project_name',
            'u1.name as assigned_to_name',
            'u2.name as assigned_by_name'
        );

    // ✅ Get team members
    $teamMembers = User::where('team_id', $teamId)
        ->select('id', 'name', 'empid', 'designation')
        ->get();

    // ✅ Get team user IDs
    $teamUserIds = $teamMembers->pluck('id');

    // ✅ Get tasks
    $tasks = (clone $query)
        ->whereIn('tasks.assigned_to', $teamUserIds)
        ->orderBy('tasks.id', 'desc')
        ->get();

    // ✅ Summary
    $summary = [
        'total_tasks' => $tasks->count(),
        'completed'   => $tasks->where('status', 'completed')->count(),
        'in_progress' => $tasks->where('status', 'in-progress')->count(),
        'pending'     => $tasks->where('status', 'pending')->count(),
        'hold'        => $tasks->where('status', 'hold')->count(),
    ];

    // ================= SEPARATION =================

    // TL user IDs
    $tlIds = $teamMembers->where('designation', 'TL')->pluck('id');

    // TM user IDs
    $tmIds = $teamMembers->where('designation', 'TM')->pluck('id');

    // TL Tasks
    $tlTasks = $tasks->whereIn('assigned_to', $tlIds)->values();

    // TM Tasks
    $tmTasks = $tasks->whereIn('assigned_to', $tmIds)->values();

    // ================= RESPONSE =================

    return response()->json([
        'success' => true,
        'role' => 'TL',
        'team_id' => $teamId,
        'summary' => $summary,
        // 'tasks' => $tasks,          // ✅ original (unchanged)
        'tl_tasks' => $tlTasks,     // ✅ new
        'tm_tasks' => $tmTasks,     // ✅ new
        // 'team_members' => $teamMembers
    ]);
}
  
public function updateTaskStatus(Request $request): JsonResponse
{
    $request->validate([
        'id'     => 'required|exists:tasks,id',
        'type'   => 'required|in:start,end',
        'status' => 'nullable|in:pending,in-progress,completed,hold',
        'reason' => 'nullable|string',
    ]);

    $user = auth()->user();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized'
        ], 401);
    }

    // ✅ GET TASK FROM BODY
    $task = Task::find($request->id);

    if (!$task) {
        return response()->json([
            'success' => false,
            'message' => 'Task not found'
        ], 404);
    }

    // ✅ PERMISSION CHECK
    if ($user->id !== $task->assigned_to && $user->id !== $task->assigned_by) {
        return response()->json([
            'success' => false,
            'message' => 'Not allowed'
        ], 403);
    }

    $now = Carbon::now();
    $updateData = [];

    /*
    |----------------------------------------------------------
    | START TASK
    |----------------------------------------------------------
    */
    if ($request->type === 'start') {

        $updateData['start_time'] = $now->toDateTimeString();

        // ✅ AUTO STATUS
        $updateData['status'] = 'in-progress';

        $updateData['last_start_date'] = $now->toDateString();
    }

    /*
    |----------------------------------------------------------
    | END TASK
    |----------------------------------------------------------
    */
    if ($request->type === 'end') {

        $updateData['end_time'] = $now->toDateTimeString();

        // ✅ TAKE STATUS IF GIVEN (else keep old)
        if (!empty($request->status)) {
            $updateData['status'] = $request->status;
        }

        if ($task->start_time) {

            $start = Carbon::parse($task->start_time);
            $end   = $now;

            $sessionMinutes = $start->diffInMinutes($end);

            $totalMinutes = ($task->total_minutes ?? 0) + $sessionMinutes;

            $updateData['total_minutes'] = $totalMinutes;

            $hours = intdiv($totalMinutes, 60);
            $mins  = $totalMinutes % 60;

            $updateData['duration'] = sprintf('%02d:%02d', $hours, $mins);
        }
    }

    /*
    |----------------------------------------------------------
    | HOLD VALIDATION
    |----------------------------------------------------------
    */
    if (($request->status ?? null) === 'hold' && empty($request->reason)) {
        return response()->json([
            'success' => false,
            'message' => 'Reason required when task is on hold'
        ], 422);
    }

    // ✅ UPDATE
    $task->update($updateData);

    return response()->json([
        'success' => true,
        'message' => 'Task updated successfully',
        'data' => $task
    ]);
}

public function employeeTasks(Request $request): JsonResponse
{
    $request->validate([
        'id' => 'required|integer|exists:users,id'
    ]);

    $employee = User::find($request->id);

    if (!$employee) {
        return response()->json([
            'success' => false,
            'message' => 'Employee not found'
        ], 404);
    }

    $tasks = Task::leftJoin('projects', 'tasks.project_id', '=', 'projects.id')
        ->leftJoin('users as assigner', 'tasks.assigned_by', '=', 'assigner.id')
        ->where('tasks.assigned_to', $request->id)
        ->select(
            'tasks.id',
            'tasks.title',
            'tasks.description',
            'tasks.status',
            'tasks.priority',
            'tasks.start_time',
            'tasks.end_time',
            'tasks.duration',
            'tasks.created_at', // ✅ IMPORTANT ADDED
            'projects.project_name',
            'assigner.name as assigned_by_name'
        )
        ->orderBy('tasks.id', 'desc')
        ->get()
        ->map(function ($task) {
            return [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status,
                'priority' => $task->priority,
                'start_time' => $task->start_time,
                'end_time' => $task->end_time,
                'duration' => $task->duration,

                // ✅ formatted date (important)
                'task_date' => date('Y-m-d', strtotime($task->created_at)),

                'project_name' => $task->project_name,
                'assigned_by_name' => $task->assigned_by_name,
            ];
        });

    return response()->json([
        'success' => true,
        // 'employee' => [
        //     'id' => $employee->id,
        //     'empid' => $employee->empid,
        //     'name' => $employee->name,
        //     'designation' => $employee->designation,
        // ],
        'total_tasks' => $tasks->count(),
        'data' => $tasks
    ]);
}

}