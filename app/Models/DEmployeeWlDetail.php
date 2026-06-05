<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DEmployeeWlDetail extends Model
{
    protected $connection = 'mysql';
    protected $guarded = [];


    public function dEmployeeAttendance()
    {
        return $this->belongsTo(DEmployeeAttendance::class, 'id_d_employee_attendance');
    }

    public function dEmployeeWarningLetter()
    {
        return $this->belongsTo(DEmployeeWarningLetter::class, 'id_d_employee_wl');
    }
}
