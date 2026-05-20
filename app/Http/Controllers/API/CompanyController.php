<?php
   
namespace App\Http\Controllers\API;
   
use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController as BaseController;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\BranchResource;
use App\Models\Company;
use App\Models\Branch;
use Illuminate\Support\Facades\Auth;
// use Validator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

   
class CompanyController extends BaseController
{
    /**
     * Register api
     *
     * @return \Illuminate\Http\Response
     */
   public function addCompany(Request $request): JsonResponse
{
    $validator = Validator::make($request->all(), [
        'company_name' => 'required|unique:company',
        'company_lon' => 'nullable',
        'company_lat' => 'nullable',
        'company_address' => 'required'
    ]);

    if ($validator->fails()) {
        return $this->sendError('Validation Error.', $validator->errors());
    }

    $inputData = [
        'company_name'    => $request->input('company_name'),
        'company_lon'     => $request->input('company_lon'),   
        'company_lat'     => $request->input('company_lat'),   
        'company_address' => $request->input('company_address')
    ];

    $company = Company::create($inputData);

    $success['name'] = $company->company_name;

    return $this->sendResponse($success, 'Company Created successfully.');
}
    public function updateCompany(Request $request): JsonResponse
    {
          $input = $request->all();
          $company = Company::find($input['company_id']);
            $validator = Validator::make($request->all(), [
            'company_name' => 'required|unique:company,company_name,'.$company->id,
            'company_lon' => 'required',
            'company_lat' => 'required',
            'company_address' => 'required'
        ]);
   
   
        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }

       
        $inputData = ['company_name' => $input['company_name'], 
        'company_lon'=>$input['company_lon'], 
        'company_lat' =>  bcrypt($input['company_lat']),
        'company_address'=>$input['company_address']];
       
        
        $affectedRows = Company::where("id", $input['company_id'])->update($inputData);
        
        // $success['token'] =  $user->createToken('MyApp')->plainTextToken;
         $success['name'] =  $company->company_name;
   
        return $this->sendResponse($success, 'Company Updated successfully.');
    }


    //  public function addBranch(Request $request): JsonResponse
    // {
    //       $input = $request->all();
    //     $validator = Validator::make($request->all(), [
    //         'company_name' => 'required|unique:company',
    //         'company_lon' => 'required',
    //         'company_lat' => 'required',
    //         'company_address' => 'required'
    //     ]);
   
    //     if($validator->fails()){
    //         return $this->sendError('Validation Error.', $validator->errors());       
    //     }

      
    //     $inputData = ['company_name' => $input['company_name'], 
    //     'company_lon'=>$input['company_lon'], 
    //     'company_lat' =>  bcrypt($input['company_lat']),
    //     'company_address'=>$input['company_address']];

 
    //     $branch = Branch::create($inputData);

     

    //     // $success['token'] =  $user->createToken('MyApp')->plainTextToken;
    //      $success['name'] =  $branch->branch_name;
   
    //     return $this->sendResponse($success, 'Branch Created successfully.');
    // }
    
    public function addBranch(Request $request): JsonResponse
{
    $validator = Validator::make($request->all(), [
        'company_id'      => 'required|exists:company,id',
        'branch_name'     => 'required',
        'branch_lon'      => 'required',
        'branch_lat'      => 'required',
        'branch_address'  => 'required'
    ]);

    if ($validator->fails()) {
        return $this->sendError('Validation Error.', $validator->errors());
    }

    // ✅ Optional: Prevent duplicate branch inside same company
    $exists = Branch::where('company_id', $request->company_id)
        ->where('branch_name', $request->branch_name)
        ->exists();

    if ($exists) {
        return $this->sendError('Branch already exists for this company.');
    }

    $branch = Branch::create([
        'company_id'     => $request->company_id,
        'branch_name'    => $request->branch_name,
        'branch_lon'     => $request->branch_lon,
        'branch_lat'     => $request->branch_lat,
        'branch_address' => $request->branch_address,
    ]);

    $success['branch_name'] = $branch->branch_name;

    return $this->sendResponse($success, 'Branch Created Successfully');
}

    public function updateBranch(Request $request): JsonResponse
{
    // ✅ VALIDATE FIRST
    $validator = Validator::make($request->all(), [
        'branch_id' => 'required|exists:branch,id', // ✅ fix table name also
        'branch_name' => 'required|unique:branch,branch_name,' . $request->branch_id,
        'branch_address' => 'required',
        'branch_lat' => 'required',
        'branch_lon' => 'required',
        'meter' => 'required',
        'company_id' => 'required',
    ]);

    if ($validator->fails()) {
        return $this->sendError('Validation Error.', $validator->errors());
    }

    // ✅ NOW SAFE TO USE
    $input = $request->all();

    $branch = Branch::find($input['branch_id']);

    $inputData = [
        'company_id' => $input['company_id'],
        'branch_name' => $input['branch_name'],
        'branch_lat' => $input['branch_lat'],
        'branch_lon' => $input['branch_lon'], // ❌ REMOVE bcrypt (see below)
        'branch_address' => $input['branch_address'],
                'meter' => $input['meter']

    ];

    Branch::where("id", $input['branch_id'])->update($inputData);

    $success['name'] = $branch->branch_name;

    return $this->sendResponse($success, 'Branch Updated successfully.');
}


    public function listCompany(Request $request): JsonResponse
{
    $companies = Company::select('id', 'company_name as name')
        ->where('status', 1) // optional if active only
        ->get();

    return response()->json([
        'success' => true,
        'message' => 'Company retrieved successfully.',
        'data' => $companies
    ]);
}


    public function listBranch(Request $request): JsonResponse
{
    $branches = Branch::with('company')->get();

    $data = $branches->map(function ($branch) {
        return [
            'id' => $branch->id,
            'branch_name' => $branch->branch_name,
            'branch_address' => $branch->branch_address,
            'branch_lat' => $branch->branch_lat,
            'branch_lon' => $branch->branch_lon,
                    //   'meter' => $branch->meter ?? 100,
            'company_id' => $branch->company->id ?? null,
            'company_name' => $branch->company->company_name ?? null,
        ];
    });

    return response()->json([
        'success' => true,
        'message' => 'Branch retrieved successfully.',
        'data' => $data
    ]);
}

public function getBranchMeter(): JsonResponse
{
    $meter = Branch::value('meter');

    return response()->json([
        'meter' => $meter ?? 100
    ], 200);
}

public function listBranchid($company_id): JsonResponse
{
    $branches = Branch::with('company:id,company_name')
        ->where('company_id', $company_id)
        ->get();

    $data = $branches->map(function ($branch) {
        return [
            'id' => $branch->id,
            'branch_name' => $branch->branch_name,
            'branch_address' => $branch->branch_address,
            'branch_lat' => $branch->branch_lat,
            'branch_lon' => $branch->branch_lon,
            'company_id' => $branch->company->id ?? null,
                                  'meter' => $branch->meter ?? 100,
            'company_name' => $branch->company->company_name ?? null,
        ];
    });

    return response()->json([
        'success' => true,
        'message' => 'Branch retrieved successfully.',
        'data' => $data
    ]);
}
   public function getBranchForCompany(Request $request): JsonResponse
{
    $branches = Branch::where('company_id', $request->get('company_id'))
        ->select('id', 'branch_name as name')
        ->get();

    return response()->json([
        'success' => true,
        'message' => 'Branch retrieved successfully.',
        'data' => $branches
    ]);
}

public function getBranchLocation($branch_id): JsonResponse
{
    try {

        $branch = Branch::find($branch_id);

        if (!$branch) {
            return response()->json([
                'success' => false,
                'message' => 'Branch not found'
            ], 404);
        }

        $data = [
            'branch_id' => $branch->id,
            'lat' => $branch->branch_lat,
            'lon' => $branch->branch_lon,
            'meter' => $branch->meter ?? 100
        ];

        return response()->json([
            'success' => true,
            'message' => 'Branch location fetched successfully',
            'data' => $data
        ]);

    } catch (\Exception $e) {

        Log::error('❌ getBranchLocation Error', [
            'message' => $e->getMessage()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong'
        ], 500);
    }
}
    
   
}
