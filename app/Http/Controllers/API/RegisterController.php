<?php
   
namespace App\Http\Controllers\API;
   
use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController as BaseController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Validator;
use Illuminate\Http\JsonResponse;
//   use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
// use Illuminate\Http\JsonResponse;   
   
class RegisterController extends BaseController
{
    /**
     * Register api
     *
     * @return \Illuminate\Http\Response
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email',
            'password' => 'required',
            'c_password' => 'required|same:password',
        ]);
   
        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }
   
        $input = $request->all();
        $input['password'] = bcrypt($input['password']);
        $user = User::create($input);
        $success['token'] =  $user->createToken('MyApp')->plainTextToken;
        $success['name'] =  $user->name;
   
        return $this->sendResponse($success, 'User register successfully.');
    }


    
   
    /**
     * Login api
     *
     * @return \Illuminate\Http\Response
     */
  

// public function login(Request $request): JsonResponse
// {
//     Log::info('🔐 Login API called');
//     Log::info('Request Data:', $request->all());

//     // Convert empid to uppercase (important)
//     $empid = strtoupper($request->email);

//     Log::info('EmpID Used For Attempt: ' . $empid);

//     if (Auth::attempt(['empid' => $empid, 'password' => $request->password])) {

//         Log::info('✅ Auth::attempt SUCCESS');

//         $user = Auth::user();

//         Log::info('User Found:', [
//             'id' => $user->id,
//             'empid' => $user->empid,
//             'status' => $user->status
//         ]);

//         if ($user->status == 0) {
//             Log::warning('⛔ User status is 0 (inactive)');
//             return $this->sendError('Unauthorised.', ['error'=>'Unauthorised']);
//         }

//         $token = $user->createToken('MyApp')->plainTextToken;

//         Log::info('🎉 Token Generated Successfully');

//         $success['token'] = $token;
//         $success['name'] = $user->name;
//         $success['profileimg'] = $user->FullImgPath;
//         $success['status'] = $user->status;
//         $success['user_id'] = $user->id;
//         $success['role'] = $user->roles->pluck('name');

//         return $this->sendResponse($success, 'User login successfully.');

//     } else {

//         Log::error('❌ Auth::attempt FAILED', [
//             'empid' => $empid
//         ]);

//         return $this->sendError('Unauthorised.', ['error'=>'Unauthorised']);
//     }
// }

// public function login(Request $request): JsonResponse
// {
//     \Log::info('🔐 Login API called');
//     \Log::info('Request Data:', $request->all());

//     // Validate email & password
//     $request->validate([
//         'email' => 'required|email',
//         'password' => 'required|string',
//     ]);

//     // Attempt login
//     if (!Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
//         return response()->json([
//             'success' => false,
//             'message' => 'Unauthorised'
//         ], 401);
//     }

//     $user = Auth::user();

//     if ($user->status == 0) {
//         return response()->json([
//             'success' => false,
//             'message' => 'User inactive'
//         ], 401);
//     }

//     // Create API token
//     $token = $user->createToken('MyApp')->plainTextToken;

//     return response()->json([
//         'success' => true,
//         'token'   => $token
//     ]);
// }

public function login(Request $request): JsonResponse
{
    \Log::info('🔐 Login API called', $request->all());

    // ✅ Validation (email field used for both email & empid)
    $request->validate([
        'email'     => 'required|string', // 🔥 changed (accept empid also)
        'password'  => 'required',
        'device_id' => 'nullable|string',
        'fcm_token' => 'nullable|string',
        'platform'  => 'nullable|string'
    ]);

    // ✅ Input (single field)
    $loginInput = $request->email;

    // 🔥 Find user using email OR empid
    $userCheck = \App\Models\User::where('email', $loginInput)
        ->orWhere('empid', strtoupper($loginInput))
        ->first();

    // ❌ User not found
    if (!$userCheck) {
        \Log::warning('❌ User not found', [
            'input' => $loginInput
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Invalid credentials'
        ], 401);
    }

    // ❌ Inactive user
    if ($userCheck->status == 0) {
        \Log::warning('🚫 User inactive', [
            'user_id' => $userCheck->id
        ]);

        return response()->json([
            'success' => false,
            'message' => 'User inactive'
        ], 401);
    }

    // ❌ Password check
    if (!Auth::attempt([
        'id'       => $userCheck->id,
        'password' => $request->password,
        'status'   => 1
    ])) {

        \Log::warning('❌ Login failed', [
            'input' => $loginInput
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Invalid credentials'
        ], 401);
    }


    $user = Auth::user();

    // ✅ Create API Token
    $token = $user->createToken('MyApp')->plainTextToken;

    // ✅ Store device (if provided)
    if ($request->filled('device_id') && $request->filled('fcm_token')) {

        \App\Models\UserDevice::updateOrCreate(
            [
                'user_id'   => $user->id,
                'device_id' => $request->device_id
            ],
            [
                'fcm_token' => $request->fcm_token,
                'platform'  => $request->platform ?? null
            ]
        );

        \Log::info('📱 Device stored', [
            'user_id'   => $user->id,
            'device_id' => $request->device_id
        ]);

    } else {

        \Log::info('📱 Device info not provided', [
            'user_id' => $user->id
        ]);
    }

    \Log::info('✅ Login successful', [
        'user_id' => $user->id
    ]);

$user->team_unique_code = \App\Models\Team::where('id', $user->team_id)->value('unique_code');

// ✅ Response (UNCHANGED)
    return response()->json([
        'success' => true,
        'message' => 'Login successful',
        'token'   => $token,
        'user'    => $user,

    ]);
}

public function checkToken(Request $request)
{
    $user = $request->user();

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'Invalid or expired token'
        ], 401);
    }

    return response()->json([
        'status' => true,
        'message' => 'Token is valid',
        // 'user' => $user
    ]);
}
}
