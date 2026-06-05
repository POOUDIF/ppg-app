<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeExperience extends Model
{
    protected $table = 'd_employee_experience';
    protected $guarded = [];


    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee')->select('id', 'firstname', 'lastname', 'email', 'nik');
    }
}
