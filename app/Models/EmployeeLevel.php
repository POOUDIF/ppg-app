<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeLevel extends Model
{
    protected $connection = 'mysql';
    protected $table = 'employee_level';
    protected $guarded = [];

    use \Staudenmeir\LaravelAdjacencyList\Eloquent\HasRecursiveRelationships;

    public function getLocalKeyName()
    {
        return 'id_employee';
    }

    public function getParentKeyName()
    {
        return 'id_supervisor';
    }

    public function getDepthName()
    {
        return 'depth';
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    public function employeeSupervisor()
    {
        return $this->belongsTo(Employee::class, 'id_supervisor', 'id');
    }

    public function subordinate()
    {
        return $this->hasMany(Employee::class, 'id_employee', 'id_supervisor');
    }

    public function supervisor()
    {
        return $this->belongsTo(EmployeeLevel::class, 'id_supervisor', 'id_employee');
    }

    public function rootSupervisor()
    {
        return $this->supervisor()->with('rootSupervisor');
    }
}
