<?php

namespace App\Http\Resources;

use App\Models\Employee;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeLevelSubordinateServiceResource extends JsonResource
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
            'subordinate' => Employee::select('id', 'firstname', 'lastname')->find($this->id_employee)->makeHidden('can'),
            'supervisor' => $this->supervisor,
        ];
    }
}
