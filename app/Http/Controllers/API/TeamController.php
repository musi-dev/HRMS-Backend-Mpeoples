<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Team;
use Validator;

class TeamController extends Controller
{
    // ✅ List Teams
    public function index()
    {
        $teams = Team::latest()->get();

        return response()->json([
            'success' => true,
            'data' => $teams
        ]);
    }

    // ✅ Create Team
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|unique:teams,name'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ]);
        }

        $team = Team::create([
            'name' => $request->name
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Team created successfully',
            'data' => $team
        ]);
    }

    // ✅ Show Single Team
    public function show($id)
    {
        $team = Team::find($id);

        if (!$team) {
            return response()->json([
                'success' => false,
                'message' => 'Team not found'
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $team
        ]);
    }

    // ✅ Update Team
    public function update(Request $request, $id)
    {
        $team = Team::find($id);

        if (!$team) {
            return response()->json([
                'success' => false,
                'message' => 'Team not found'
            ]);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|unique:teams,name,' . $id
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ]);
        }

        $team->update([
            'name' => $request->name
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Team updated successfully',
            'data' => $team
        ]);
    }

    // ✅ Delete Team
    public function destroy($id)
    {
        $team = Team::find($id);

        if (!$team) {
            return response()->json([
                'success' => false,
                'message' => 'Team not found'
            ]);
        }

        $team->delete();

        return response()->json([
            'success' => true,
            'message' => 'Team deleted successfully'
        ]);
    }
}