<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller; // ✅ IMPORTANT FIX

use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\JsonResponse;
  use App\Models\User;


class ProjectController extends Controller
{
    // ✅ Create Project API

public function createProject(Request $request): JsonResponse
{
    $request->validate([
        'project_name' => 'required|string|max:255',
        'description'  => 'nullable|string',
        'team_id'      => 'required|integer|exists:teams,id',
    ]);

    \Log::info('🚀 Create Project API', $request->all());

    // ✅ Get Logged-in User (from token)
    $user = auth()->user();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized'
        ], 401);
    }

    // ❌ Only Admin Allowed
    if ($user->role_id != 1) {
        return response()->json([
            'success' => false,
            'message' => 'Only admin can create project'
        ], 403);
    }

    // ✅ Create Project
    $project = Project::create([
        'project_name' => $request->project_name,
        'description'  => $request->description,
        'team_id'      => $request->team_id,
        'created_by'   => $user->id, // ✅ from token user
        'status'       => 'active'
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Project created successfully',
        'data'    => $project
    ]);
}
    // ✅ Project List API
public function projectList(Request $request): JsonResponse
{
    $query = Project::leftJoin('teams', 'projects.team_id', '=', 'teams.id')
        ->leftJoin('users', 'projects.created_by', '=', 'users.id')
        ->select(
            'projects.id',
            'projects.project_name',
            'projects.description',
            'projects.status',
            'teams.name as team_name',
            'users.name as created_by_name',
            'projects.created_at'
        );

    // ✅ FILTER BY TEAM_ID (ONLY ADD THIS)
    if ($request->filled('team_id')) {
        $query->where('projects.team_id', $request->team_id);
    }

    $projects = $query->orderBy('projects.id', 'desc')->get();

    return response()->json([
        'success' => true,
        'total_projects' => $projects->count(),
        'data' => $projects
    ]);
}

   public function updateProject(Request $request, $id): JsonResponse
{
    $request->validate([
        'project_name' => 'required|string|max:255',
        'description'  => 'nullable|string',
        'team_id'      => 'required|exists:teams,id',
        'status' => 'required|in:active,inactive'
    ]);

    \Log::info('✏️ Update Project API', [
        'project_id' => $id,
        'request' => $request->all()
    ]);

    // ✅ Find project
    $project = Project::find($id);

    if (!$project) {
        return response()->json([
            'success' => false,
            'message' => 'Project not found'
        ], 404);
    }

    // ✅ Update project
    $project->update([
        'project_name' => $request->project_name,
        'description'  => $request->description,
        'team_id'      => $request->team_id,
        'status'       => $request->status
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Project updated successfully',
        'data'    => $project
    ]);
}
   
}