<?php
  
namespace App\Http\Resources;
  
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
  
class ReportResource extends JsonResource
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
            'mobile' => $this->mobile,
            'empid' => $this->empid,
            'attendances' =>$this->attendances
            // 'company_info' => $this->attendances ? $this->attendances->company->company_name: "",
            // 'branch_info' => $this->attendances ? $this->attendances->branch->branch_name: "",
            // 'check_in' => $this->attendances ? $this->attendances->check_in: "",
            // 'check_out' => $this->attendances ? $this->attendances->check_out: "",
        ];
    }
}
