<?php

namespace App\Http\Resources;

use App\Models\Employee;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeLevelSupervisorServiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'supervisor' => ($this->resource && $this->employeeSupervisor) ? $this->employeeSupervisor->makeHidden(['can'])->only(['id', 'fullname', 'nik']) : null,
        ];
    }
}
