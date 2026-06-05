<?php

namespace App\Models;

use App\HasManyJson;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class DOvertime extends Model
{
    protected $guarded = [];

    protected $casts = [
        'members' => 'array',
        'date_range' => 'array',
    ];

    public function members()
    {
        $foreignKey = 'members';
        $instance = new Employee();
        $localKey = 'id';
        return new HasManyJson($instance->newQuery(), $this, $instance->getTable() . '.' . $localKey, $foreignKey);
    }

    public function submission()
    {
        return $this->belongsTo(TEmployeeSubmission::class, 'id_submission');
    }

    public function ref_overtime_type()
    {
        return $this->belongsTo(RefOvertimeType::class, 'id_overtime_type');
    }

    public static function getSubmission($id_submission_type, $param, $id_employee = null, $status = 'edit')
    {
        $employee_submission = Self::select('*')
            ->with(['submission' => function ($submission) {
                $submission->with('attachment');
            }])
            ->with(['members' => function ($members) {
                $members->select('id', 'firstname', 'lastname');
            }])
            ->with('ref_overtime_type')
            ->whereHas('submission', function ($submission) use ($id_submission_type, $id_employee, $status) {
                $submission->where('id_submission_type', $id_submission_type)->where('status', $status);
                if ($id_employee) {
                    $submission->where('id_employee', $id_employee);
                }
                return $submission;
            });
        if ($param->search) {
            $employee_submission->orWhere('purpose', 'LIKE', '%' . $param->search . '%');
        }
        return $employee_submission->orderBy('created_at', 'desc');
    }

    protected static function booted()
    {
        static::created(
            function ($dOvertime) {
                $dOvertime->code = 'HR-OT/' . \Str::upper(\Str::random(6)) . '/' . Carbon::now()->format('dmy');
                $dOvertime->save();
            }
        );
    }
}
