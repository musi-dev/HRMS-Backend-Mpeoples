<?php
   
namespace App\Http\Controllers\API;
   
use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController as BaseController;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\Usercompany;
use App\Models\Role;
use App\Models\Attendance;
use Illuminate\Support\Facades\Auth;
use Validator;
use Illuminate\Http\JsonResponse;
   
class EmployeeController extends BaseController
{
    /**
     * Register api
     *
     * @return \Illuminate\Http\Response
     */
    public function addUser(Request $request): JsonResponse
    {
          $input = $request->all();
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'empid' => 'required|unique:users,empid',
            'email' => 'required|email|unique:users,email',
            'mobile' => 'required|digits:10|unique:users,mobile',
            'password' => 'required',
            'c_password' => 'required|same:password',
            'company_id' => 'required',
            'branch_id' => 'required',
            'address' => 'required',
            'roles'=> 'required',
        ]);
   
        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }

        $imageName = null;
        if ($request->hasFile('profileimg')) {
            $imageFile = $request->file('profileimg');
            $imageName = $imageFile->getClientOriginalName(); // Added timestamp to avoid overwriting files
            $imageFile->move(public_path("images/profile"), $imageName);
        }
   
        $inputData = ['name' => $input['name'], 
        'email'=>$input['email'], 
        'empid'=>$input['empid'],
        'password' =>  bcrypt($input['password']),
        'mobile'=>$input['mobile'],
        'profile_img' => $imageName,
        'address' => $input['address'],'company_id' => $input['company_id']];

 
        $user = User::create($inputData);

        $user->assignRole($request->input('roles'));

        $user->branches()->attach($input['branch_id']);


        // $userCompanyMap = ['user_id' => $user->id, 'company_id' => $input['company_id'], 'branch_id' => $input['branch_id']];

        // Usercompany::create($userCompanyMap);

        // $success['token'] =  $user->createToken('MyApp')->plainTextToken;
         $success['name'] =  $user->name;
   
        return $this->sendResponse($success, 'User Created successfully.');
    }

    public function updateUser(Request $request): JsonResponse
    {
          $input = $request->all();
           $user = User::find($input['user_id']);
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'empid' => 'required|unique:users,empid,'.$user->id,
            'email' => 'required|email|unique:users,email,'.$user->id,
            'mobile' => 'number|required|digits:10|unique:users,mobile,'.$user->id,
            'password' => 'required',
            'company_id' => 'required',
            'branch_id' => 'required',
            'address' => 'required',
            'roles' => 'required'
        ]);
   
        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }

        $imageName = null;
        if ($request->hasFile('profileimg')) {
            $imageFile = $request->file('profileimg');
            $imageName = $imageFile->getClientOriginalName(); // Added timestamp to avoid overwriting files
            $imageFile->move(public_path("images/profile"), $imageName);
        }
   
        $inputData = ['name' => $input['name'], 
        'email'=>$input['email'], 
        'empid'=>$input['empid'],
        'password' =>  bcrypt($input['password']),
        'mobile'=>$input['mobile'],
        'profile_img' => $imageName,
        'address' => $input['address'],
        'company_id' => $input['company_id']];
        
        $affectedRows = User::where("id", $input['user_id'])->update($inputData);
       
        DB::table('model_has_roles')->where('model_id',$input['user_id'])->delete();
         $user->assignRole($request->input('roles'));
        // $success['token'] =  $user->createToken('MyApp')->plainTextToken;
         $success['name'] =  $user->name;
         return $this->sendResponse($success, 'User Updated successfully.');
    }
   
    public function addCheckin(Request $request): JsonResponse
    {
    
              $input = $request->all();
            $validator = Validator::make($request->all(), [
            'user_id' => 'required',
            'check_in' => 'required',
            'company_id' => 'required',
            'branch_id' => 'required',
            'lat' => 'required',
            'lon' => 'required',
            'attendance_date' => 'required',
            ]);

            if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
            }


            $imageName = null;
            if ($request->hasFile('selfie_img')) {
            $imageFile = $request->file('selfie_img');
            $imageName = $imageFile->getClientOriginalName(); // Added timestamp to avoid overwriting files
            $imageFile->move(public_path("images/selfie"), $imageName);
            }

            $inputData = ['user_id'=> $input['user_id'], 
            'check_in'=>  $input['check_in'], 
            'company_id'=>  $input['company_id'], 
            'branch_id'=>  $input['branch_id'], 
            'selfie_img'=>  $imageName, 
            'lat'=>  $input['lat'], 
            'lon' =>  $input['lon'], 'attendance_date'=> $input['attendance_date']];
            $attendance = Attendance::create($inputData);
            $success['date'] = $attendance->attendance_date;
            return $this->sendResponse($success, 'Check-In Updated successfully.');
         
          

    }

     public function resetPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required',
            'password' => 'required',
        ]);
   
        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }
   
        $input = $request->all();
        $input['password'] = bcrypt($input['password']);
        $user = User::where('id', $input['user_id'])->update(['password' =>  bcrypt($input['password'])]);
        $success['name'] =  'success';
   
        return $this->sendResponse($success, 'User register successfully.');
    }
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
            'lat'=>  $input['checkout_lat'], 
            'lon' =>  $input['checkout_lon'],
             'attendance_date'=> $input['attendance_date']];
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
        $role = Role::all();
        return $this->sendResponse(['roles'=> $role]);
    }
   public function homepagelist(Request $request): JsonResponse
{
    try {

        // ==========================
        // 1️⃣ Get Logged-in Employee From Token
        // ==========================
        $employee = $request->user(); // from Sanctum token

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        // ==========================
        // 2️⃣ Validate Date
        // ==========================
        $request->validate([
            'date' => 'required|date'
        ]);

        $date = Carbon::parse($request->date)->format('Y-m-d');

        // ==========================
        // 3️⃣ Get Only That Date Details
        // ==========================
        $attendance = \App\Models\Attendance::where('employee_id', $employee->id)
                        ->whereDate('date', $date)
                        ->first();

        // ==========================
        // 4️⃣ Return Response
        // ==========================
        return response()->json([
            'status' => true,
            'employee_status' => $employee->status,
            'date' => $date,
            'attendance' => $attendance
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'status' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}

    public function updateUserStatus(Request $request): JsonResponse
    {
        $input = $request->all();
        $affectedRows = User::where("id", $input['user_id'])->update(['status' => $input['status']]);
        return $this->sendResponse(['success'=>'true'], 'Status Updated successfully.');
        //$user = User::find($input['user_id']);
    }


    
    
    
}
