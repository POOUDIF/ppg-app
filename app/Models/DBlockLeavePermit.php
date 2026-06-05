<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DBlockLeavePermit extends Model
{

    protected $with = ['submission'];
    protected $guarded = [];

    public function submission()
    {
        return $this->belongsTo(TEmployeeSubmission::class, 'id_submission');
    }

    public function employee_leave_quota()
    {
        return $this->belongsTo(DEmployeeLeaveQuota::class, 'id_d_emp_leave_quota');
    }

    public static function getSubmission($id_submission_type, $param, $id_employee = null, $status = 'edit')
    {
        $employee_submission = Self::select('*')->whereHas('submission', function (Builder $submission) use ($id_submission_type, $id_employee, $status) {
            $submission->where('id_submission_type', $id_submission_type)->where('status', $status);
            if ($id_employee) {
                $submission->where('id_employee', $id_employee);
            }
            return $submission;
        });

        if ($param->search) {
            $employee_submission->orWhere('created_at', 'LIKE', '%' . $param->search . '%');
        }
        return $employee_submission->orderBy('created_at', 'desc');
    }

    public static function getUsedUnlockBlockLeave()
    {
        $id_submission_type =  Ref_Submission_Type::where('alias', 'BLSM')->first()->id;
        $block_leave_permits = DB::table(DB::raw('d_block_leave_permits a'))
            ->select(DB::raw('a.*, emp_leave_quota.bl_quota'))
            ->join(DB::raw('d_employee_leave_quotas as emp_leave_quota'), 'emp_leave_quota.id', '=', 'a.id_d_emp_leave_quota')
            ->where('emp_leave_quota.start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'))
            ->where('emp_leave_quota.expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));

        $used_now = DB::table(DB::raw('t_employee_submissions a'))
            ->select(DB::raw('block_leave.id_d_emp_leave_quota, block_leave.bl_quota, sum(block_leave.amount) as unlocked_bl'))
            ->joinSub($block_leave_permits, 'block_leave', function ($join) {
                $join->on('a.id', '=', 'block_leave.id_submission');
            })
            ->where('a.id_submission_type', $id_submission_type)
            ->where('a.status', 'approve')
            ->groupBy('block_leave.id_d_emp_leave_quota');

        return $used_now;
    }

    protected static function booted()
    {
        static::created(
            function ($dBlockLeavePermit) {
                $dBlockLeavePermit->title = Carbon::now()->toDateString() . '/' . Carbon::now()->toTimeString() . '/block-leave';
                $dBlockLeavePermit->save();
            }
        );
    }
}
