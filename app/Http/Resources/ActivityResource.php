<?php
namespace App\Http\Resources;
  
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
  
class ActivityResource extends JsonResource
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
            'user_id' => $this->user_id,
            'name' => $this->user->name,
            'from_date' => $this->from_date,
            'to_date' => $this->to_date,
            'comments' =>$this->comments,
            'activity_type'=>$this->activity_type,
            'permission_timing'=>$this->permission_timing,
            'status' =>$this->status,
            // 'company_info' => $this->attendances ? $this->attendances->company->company_name: "",
            // 'branch_info' => $this->attendances ? $this->attendances->branch->branch_name: "",
            // 'check_in' => $this->attendances ? $this->attendances->check_in: "",
            // 'check_out' => $this->attendances ? $this->attendances->check_out: "",
        ];
    }
}