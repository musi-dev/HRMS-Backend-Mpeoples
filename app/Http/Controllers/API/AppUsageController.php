<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\AppUsage;

class AppUsageController extends Controller
{
   public function store(Request $request)
{
    // Validation
    $request->validate([
        'user_id' => 'required|exists:users,id',
        'date'    => 'required|date',
        'apps'    => 'required|array'
    ]);

    // Store data
    $usage = AppUsage::create([
        'user_id' => $request->user_id,
        'date'    => $request->date,
        'apps'    => $request->apps
    ]);

    return response()->json([
        'status'  => true,
        'message' => 'App usage stored successfully',
        'data'    => $usage
    ]);
}
public function index()
{
    $data = AppUsage::with('user')->get();

    $result = $data->map(function ($item) {
        return [
            'user_name' => $item->user->name ?? null,
    'user_id'   => $item->user_id ?? null,
            'apps' => collect($item->apps)->map(function ($app) {
                return [
                    'app_name'   => $app['app_name'],
                    'usage_time' => $app['usage_time']
                ];
            })->values()
        ];
    });

    return response()->json([
        'status' => true,
        'data'   => $result
    ]);
}
}