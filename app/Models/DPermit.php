<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DPermit extends Model
{
    protected $table = 'd_permits';
    protected $guarded = [];
    protected $casts = [
        'time_in' => 'datetime:H:i',
        'time_out' => 'datetime:H:i',
    ];

    public function submission()
    {
        return $this->belongsTo(TEmployeeSubmission::class, 'id_submission');
    }

    public function permit_type()
    {
        return $this->belongsTo(Ref_Permit_Type::class, 'id_permit_type');
    }

    public static function getCutLeaveAnnual($id_employee, $emp_leave_quota, $untilDate = null)
    {
        //get cut leave in user
        // $annual_period = RefAnnualPeriod::where('start_date', '<', Carbon::now()->isoFormat('YYYY-MM-DD'))
        //     ->where('expired_date', '>', Carbon::now()->isoFormat('YYYY-MM-DD'))->first();

        $cut_leave =  Self::with('submission')->whereHas('submission', function (Builder $submission) use ($id_employee) {
            $submission->where('id_employee', $id_employee)->whereNotIn('status', ['edit', 'reject']);
        });
        if ($untilDate) {
            $cut_leave->whereBetween('from', [$emp_leave_quota->start_date, $untilDate ?? $emp_leave_quota->expired_date])->where('hrd_status', 'approve')->where('is_cut_leave', true);
        } else {
            $cut_leave->where('id_d_emp_leave_quota', $emp_leave_quota->id)->where('hrd_status', 'approve')->where('is_cut_leave', true);
        }

        return $cut_leave;
    }

    public static function getCutLeaveAnnualLastPeriod($id_employee, $last_annual_period)
    {
        //get cut leave annual last period

        return Self::with('submission')->whereHas('submission', function (Builder $submission) use ($id_employee) {
            $submission->where('id_employee', $id_employee)->whereNotIn('status', ['edit', 'reject']);
        })->whereBetween('from', [$last_annual_period->start_date, $last_annual_period->expired_date])->where('hrd_status', 'approve')->where('is_cut_leave', true);
    }

    public static function getUnpaidLeaveMonthNow($id_employee, Carbon $currentDate = null)
    {
        if (!$currentDate)
            $currentDate = Carbon::now();

        //get current month's unpaid leave in user
        $month_now = $currentDate->setDay(24)->isoFormat('YYYY-MM-DD');
        $last_month = $currentDate->setDay(25)->subMonth()->isoFormat('YYYY-MM-DD');

        return (int) Self::with('submission')->whereHas('submission', function (Builder $submission) use ($id_employee) {
            $submission->where('id_employee', $id_employee)->whereNotIn('status', ['edit', 'reject']);
        })->where('is_cut_leave', true)->whereBetween('from', [$last_month, $month_now])->sum('use_unpaid_leave');
    }

    public static function getCutLeavePermitReport($id_submission_type, $emp_leave_quota)
    {
        // $emp_leave_quota = DB::table(DB::raw('d_employee_leave_quotas'))
        //     ->select('*')
        //     ->where('start_date', '<', Carbon::now()->isoFormat('YYYY-MM-DD'))
        //     ->where('expired_date', '>', Carbon::now()->isoFormat('YYYY-MM-DD'));

        //get cut leave employee in admin
        $submission = DB::table(DB::raw('t_employee_submissions a'))
            ->join(DB::raw('d_permits as dpermit'), 'a.id', '=', 'dpermit.id_submission')
            ->joinSub($emp_leave_quota, 'c', function ($join) {
                $join->on('dpermit.id_d_emp_leave_quota', '=', 'c.id');
            })
            ->where('dpermit.is_cut_leave', true)
            ->whereBetweenColumns('dpermit.from', ['c.start_date', 'c.expired_date'])
            ->where('a.id_submission_type', $id_submission_type)
            ->groupBy('dpermit.id_d_emp_leave_quota')
            ->whereNotIn('a.status', ['edit', 'reject'])->select(DB::raw('dpermit.id_d_emp_leave_quota, sum(dpermit.use_cut_leave) as used_cut_leave_permit'));

        return $submission;
    }

    public static function getUnpaidLeavePermitReport($id_submission_type, $emp_leave_quota, $last_month = null, $month_now = null)
    {
        //get unpaid leave employee in admin
        // $month_now = Carbon::createFromDate(null, null, 25)->isoFormat('YYYY-MM-DD');
        // $last_month = Carbon::createFromDate(null, null, 25)->subMonth()->isoFormat('YYYY-MM-DD');

        $submission = DB::table(DB::raw('t_employee_submissions a'))
            ->join(DB::raw('d_permits as b'), 'a.id', '=', 'b.id_submission')
            ->where('b.is_cut_leave', true);

        if ($month_now == null) {
            $submission->joinSub($emp_leave_quota, 'c', function ($join) {
                $join->on('b.id_d_emp_leave_quota', '=', 'c.id');
            })->whereBetweenColumns('b.from', ['c.start_date', 'c.expired_date']);
        } else {
            $submission->whereBetween('b.from', [$last_month, $month_now]);
        }

        $submission->where('a.id_submission_type', $id_submission_type)
            ->groupBy('b.id_d_emp_leave_quota')
            ->whereNotIn('a.status', ['edit', 'reject'])->select(DB::raw('b.id_d_emp_leave_quota, sum(b.use_unpaid_leave) as unpaid_leave_permit'));

        return $submission;
    }

    protected static function booted()
    {
        static::created(
            function ($dpermit) {
                $dpermit->code = 'HR-PM/' . \Str::upper(\Str::random(6)) . '/' . Carbon::now()->format('dmy');
                $dpermit->save();
            }
        );
    }
}
