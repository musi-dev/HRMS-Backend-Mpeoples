<?php
  
namespace App\Http\Resources;
  
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
  
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'status' => $this->status,
            'profile_img' => $this->FullImgPath,
            'empid' => $this->empid,
            'company_info' => $this->company,
            'branch_info' => $this->branches,
            'role_info' => $this->getRoleNames()
        ];
    }
}
