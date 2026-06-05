<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DEmployeeAttendanceReview extends Model
{
    protected $guarded = [];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee')->select('id', 'firstname', 'lastname', 'email', 'nik');
    }
}
