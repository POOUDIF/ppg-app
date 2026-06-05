<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DLeave extends Model
{
    protected $guarded = [];

    protected $casts = [
        'approve_handover'      => 'boolean',
        'status_bl'             => 'boolean',
    ];

    public function submission()
    {
        return $this->belongsTo(TEmployeeSubmission::class, 'id_submission');
    }

    public function ref_leave_type()
    {
        return $this->belongsTo(RefLeaveType::class, 'id_ref_leave_type');
    }

    public function emp_leave_quota()
    {
        return $this->belongsTo(DEmployeeLeaveQuota::class, 'id_d_emp_leave_quota');
    }

    public function handoverEmp()
    {
        return $this->belongsTo(Employee::class, 'handover');
    }

    public static function getSubmission($id_submission_type, $param, $id_employee = null, $status = 'edit')
    {
        $employee_submission = Self::select('*')->with(['submission' => function ($submission) use ($id_submission_type, $id_employee, $status) {
            $submission->where('id_submission_type', $id_submission_type)->where('status', $status);
            if ($id_employee) {
                $submission->where('id_employee', $id_employee);
            }
            return $submission;
        }]);

        $employee_submission->with(['employee_leave_quota' => function ($employee_leave_quota) use ($param) {
            $employee_leave_quota->with(['leave_type' => function ($leave_type) use ($param) {
                if ($param->sort) {
                    return $leave_type->orderBy($param->sort, $param->sortdir);
                }
            }]);
        }]);

        if ($param->search) {
            $employee_submission->orWhere('created_at', 'LIKE', '%' . $param->search . '%');
        }
        return $employee_submission->orderBy('created_at', 'desc');
    }

    public static function getLeaveHandover($id_handover, $status = 'submit')
    {
        $db = \DB::connection('opis_db')->getDatabaseName();
        $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
            ->select(DB::raw('a.id, a.firstname, a.lastname, b.year_started, b.year_finished, c.id as id_branch, c.branch_name'))
            ->join(DB::raw($db . '.emp_history as b'), 'a.id', '=', 'b.id_employee')
            ->join(DB::raw($db . '.m_branches as c'), 'c.id', '=', 'b.id_branch');

        $leave =  DB::table(DB::raw('d_leaves a'))
            ->selectRaw('a.*, e.status, d.firstname, d.lastname, d.id_branch, d.branch_name, d.year_started, d.year_finished')
            ->join(DB::raw('t_employee_submissions as e'), 'a.id_submission', '=', 'e.id')
            ->joinSub($proposeEmployee, 'd', function ($join) {
                $join->on('e.id_employee', '=', 'd.id')
                    ->whereRaw('d.year_started < e.created_at')
                    ->where(function ($sub) {
                        $sub->whereRaw('d.year_finished > e.created_at')
                            ->orWhere('d.year_finished', null);
                    });
            })
            ->where('e.status', '=', $status)
            ->where('a.handover', $id_handover)
            ->where('a.approve_handover', false)
            ->orderBy('a.id', 'desc');

        return $leave;
        // $leave_handover = Self::select('*')->where('handover', $id_handover)->where('approve_handover', false)
        // ->with(['submission' => function ($submission) use ($status) {
        //     return $submission->with('proposeemployee')->where('status', $status);
        // }]);

        // return $leave_handover->orderBy('created_at', 'desc');
        // $employee_submission = Self::select('*')->where('id_submission_type', $id_submission_type)->where('status', $status)
        //     ->with(['dleave' => function ($leave) use ($id_handover) {
        //         return $leave->where('handover', $id_handover)->where('approve_handover', 0);
        //     }])
        //     ->with('proposeemployee')
        //     ->with(['leave_type' => function ($leave_type) {
        //         return $leave_type->select('name');
        //     }]);
        // return $employee_submission->orderBy('created_at', 'desc');
    }

    public static function getUsedLeaveReport($id_submission_type, $type, $year = null)
    {
        $dleave = DB::table(DB::raw('d_leaves a'))
            ->select(DB::raw('a.*'))
            ->join(DB::raw('ref_leave_types as type'), 'type.id', '=', 'a.id_ref_leave_type')
            ->where('type.alias', $type);

        switch ($type) {
            case "AL":
                if (!$year) {
                    $dleave->leftJoin(DB::raw('d_employee_leave_quotas as c'), 'c.id', '=', 'a.id_d_emp_leave_quota')
                        ->where('c.start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'))
                        ->where('c.expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));
                } else {
                    $dleave->leftJoin(DB::raw('d_employee_leave_quotas as c'), 'c.id', '=', 'a.id_d_emp_leave_quota')
                        ->whereYear(DB::raw('c.start_date'), $year);
                }
                break;
            default:
                if ($year) {
                    $dleave->whereYear(DB::raw('a.from'), $year);
                }
                break;
        }
        // if($type == 'LOD')

        $leave_used_now = DB::table(DB::raw('t_employee_submissions a'))
            ->joinSub($dleave, 'dleave', function ($join) {
                $join->on('a.id', '=', 'dleave.id_submission');
            })
            ->where('a.id_submission_type', $id_submission_type)
            ->where('dleave.status_bl', false)
            ->groupByRaw('a.id_employee, dleave.id_d_emp_leave_quota')
            ->whereNotIn('a.status', ['edit', 'reject'])->select(
                [
                    DB::raw(($type == 'AL') ? 'dleave.id_d_emp_leave_quota, sum(dleave.use) as used_leave' : 'a.id_employee, count(dleave.use) as used_leave')
                ]
            );

        return $leave_used_now;
    }

    public static function getUsedBlockLeaveReport($id_submission_type, $year =  null)
    {
        $dleave = DB::table(DB::raw('d_leaves a'))
            ->select(DB::raw('a.*'))
            ->join(DB::raw('ref_leave_types as type'), 'type.id', '=', 'a.id_ref_leave_type')
            ->leftJoin(DB::raw('d_employee_leave_quotas as c'), 'c.id', '=', 'a.id_d_emp_leave_quota')
            ->where('a.status_bl', true)
            ->where('type.alias', 'AL');
        if ($year) {
            $dleave->whereYear(DB::raw('c.start_date'), $year);
        } else {
            $dleave->where('c.start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'))
                ->where('c.expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));
        }


        $used_block_leave = DB::table(DB::raw('t_employee_submissions a'))
            ->joinSub($dleave, 'dleave', function ($join) {
                $join->on('a.id', '=', 'dleave.id_submission');
            })
            ->where('a.id_submission_type', $id_submission_type)
            ->groupBy('dleave.id_d_emp_leave_quota')
            ->whereNotIn('a.status', ['edit', 'reject'])->select(DB::raw('dleave.id_d_emp_leave_quota, dleave.use as used_block_leave, count(dleave.use) as total_block_leave'));

        return $used_block_leave;
    }

    protected static function booted()
    {
        static::created(
            function ($dLeave) {
                $dLeave->code = 'HR-LV/' . \Str::upper(\Str::random(6)) . '/' . Carbon::now()->format('dmy');
                $dLeave->save();
            }
        );
    }
}
