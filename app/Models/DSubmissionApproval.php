<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DSubmissionApproval extends Model
{
    protected $guarded = [];

    public function submission()
    {
        return $this->belongsTo(TEmployeeSubmission::class, 'id_submission');
    }
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }
}
