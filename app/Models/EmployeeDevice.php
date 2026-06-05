<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeDevice extends Model
{
    protected $table = 'd_employee_devices';
    protected $guarded = [];
    protected $casts = [
        'is_used'      => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee')->select('id', 'firstname', 'lastname', 'email', 'nik');
    }
}
