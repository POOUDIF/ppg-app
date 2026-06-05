<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;

class DEmployeeLeaveQuota extends Model
{
    protected $table = 'd_employee_leave_quotas';
    protected $guarded = [];

    protected $casts = [
        'is_special' => 'boolean',
        'is_alternate' => 'boolean',
    ];

    // public function leave_type()
    // {
    //     return $this->belongsTo(RefAnnualPeriod::class, 'id_ref_annual_period');
    // }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee')->select('id', 'firstname', 'lastname', 'email', 'nik');
    }

    public static function getLeaveQuotaByIdEmployee($id_employee, Carbon $currentDate = null)
    {
        if (!$currentDate)
            $currentDate = Carbon::now();

        $data_type_by_emp_leave_quota = Self::where('id_employee', $id_employee)
            ->where('start_date', '<=', $currentDate->isoFormat('YYYY-MM-DD'))
            ->where('expired_date', '>=', $currentDate->isoFormat('YYYY-MM-DD'));

        // $data_type_by_emp_leave_quota = DB::table(DB::raw('d_employee_leave_quotas a'))
        //     ->select(DB::raw('a.*'))
        //     // ->join(DB::raw('ref_annual_periods as b'), 'a.id_ref_annual_period', '=', 'b.id')
        //     ->where('a.id_employee', $id_employee)
        //     ->where('a.start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'))
        //     ->where('a.expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));

        return $data_type_by_emp_leave_quota;
    }

    public static function getAnnualPeriod($year)
    {
        $leave_period = DB::table(DB::raw('d_employee_leave_quotas a'))
            ->select(DB::raw('a.id, a.id_employee, a.quota'))
            ->join(DB::raw('ref_annual_periods as b'), 'a.id_ref_annual_period', '=', 'b.id')
            ->where('b.year', $year);

        return $leave_period;
    }

    public static function getLeaveQuotas($param, $include_positions = [])
    {
        $db = \DB::connection('opis_db')->getDatabaseName();
        $position_now = DB::table(
            new Expression($db . '.emp_history as a')
        )
            ->select(DB::raw('a.id_employee, b.id as id_branch_now, b.branch_name as branch_now, a.id_position, c.id_department'))
            ->join(DB::raw($db . '.m_branches as b'), 'a.id_branch', '=', 'b.id')
            ->join(DB::raw($db . '.ref_positions c'), 'c.id', '=', 'a.id_position')
            ->where('a.year_started', '<=', Carbon::now()->toDateString())
            ->where(function ($q) {
                $q->where('a.year_finished', '>=', Carbon::now()->toDateString())->orWhereNull('a.year_finished');
            })
            ->where('b.branch_name', '<>', 'NULL')
            ->where(function ($query) {
                $query->where('c.position_name', 'NOT LIKE', '%KOMISARIS%');
            });

        $employee = DB::table(
            new Expression($db . '.m_employees as a')
        )
            ->joinSub($position_now, 'b', function ($join) {
                $join->on('b.id_employee', '=', 'a.id');
            })
            ->whereNull('a.terminated_at')
            ->where(
                function ($query) {
                    $query->where('nik', '<>', '');
                    $query->orWhereNull('nik');
                }
            );

        if ($param->adminBranch) {
            $employee->whereIn('id_position', $include_positions);
        }

        $data_leave_quotas = DB::table(DB::raw('d_employee_leave_quotas leave_quota'))
            ->select(DB::raw('leave_quota.id, leave_quota.id_employee, leave_quota.quota, leave_quota.bl_quota, leave_quota.start_date,
                leave_quota.expired_date, leave_quota.is_special, leave_quota.claim_at, employee.firstname, employee.lastname, employee.id_department'))
            ->joinSub($employee, 'employee', function ($join) {
                $join->on('leave_quota.id_employee', '=', 'employee.id');
            });


        if ($param->selectedYear) {
            $data_leave_quotas->whereYear('leave_quota.start_date', $param->selectedYear);
        } else {
            $data_leave_quotas->where(function ($q) {
                $q->where('leave_quota.start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'));
                $q->where('leave_quota.expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));
            });
        }

        $search = $param->search;
        if ($search) {
            $data_leave_quotas->where(function ($query) use ($search) {
                $query->where('employee.firstname', 'LIKE', '%' . $search . '%');
                $query->orWhere('employee.lastname', 'LIKE', '%' . $search . '%');
            });
        }


        if ($param->checkedBranch) {
            $data_leave_quotas->where('employee.id_branch', $param->checkedBranch);
        }
        if ($param->checkedDepartment) {
            $data_leave_quotas->where('employee.id_department', $param->checkedDepartment);
        }
        if ($param->sort) {
            $data_leave_quotas->orderBy($param->sort, $param->sortdir);
        }
        return $data_leave_quotas;
    }

    public static function getYearPeriod()
    {
        $dataYears = Self::select(DB::raw('YEAR(start_date) as year'))
            ->whereNull('deleted_at')
            ->groupBy('year')
            ->get();

        return $dataYears;
    }
}
