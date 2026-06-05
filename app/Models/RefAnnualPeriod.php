<?php

namespace App\Models;

use App\AppConfig;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class RefAnnualPeriod extends Model
{
    //
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'leave_deduction'      => 'boolean',
    ];

    protected $appends = ['fullname'];

    public function leavequota()
    {
        return $this->hasMany(DEmployeeLeaveQuota::class, 'id_ref_annual_period', 'id');
    }

    public static function getRef_Annual_Period($param)
    {
        $leave_type = Self::select('*');

        if ($param->search) {
            $leave_type->where('name', 'LIKE', '%' . $param->search . '%');
        }
        if ($param->selectedYear) {
            $leave_type->where('year', $param->selectedYear);
        }
        if ($param->sort) {
            return $leave_type->orderBy($param->sort, $param->sortdir);
        }
        return $leave_type->orderBy('created_at', 'desc');;
    }

    public function getFullnameAttribute()
    {
        return "{$this->name} {$this->year}";
    }

    public static function getAnnualPeriod($year = null)
    {
        $leave_period = DB::table(DB::raw('ref_annual_periods a'))
            ->select(DB::raw('b.id, b.id_employee, b.quota, b.bl_quota'))
            ->join(DB::raw('d_employee_leave_quotas as b'), 'b.id_ref_annual_period', '=', 'a.id');

        if ($year) {
            $leave_period->where('a.year', $year);
        } else {
            $leave_period->where('a.start_date', '<', Carbon::now()->isoFormat('YYYY-MM-DD'))
                ->where('a.expired_date', '>', Carbon::now()->isoFormat('YYYY-MM-DD'));
        }
        return $leave_period;
    }

    public static function getYearPeriod()
    {
        $dataYears =  Self::select('year')
            ->whereNull('deleted_at')
            ->groupBy('year')
            ->get();

        return $dataYears;
    }

    protected static function booted()
    {
        static::created(function ($ref_annual_periods) {

            $appConfig = AppConfig::first();
            $limit_annualy = $appConfig->leave_limit_anually;
            $start_date = $ref_annual_periods->year . '-' . $limit_annualy;
            $expired_date = (new Carbon($ref_annual_periods->year . '-' . $limit_annualy))->addYear()->subDay();
            $ref_annual_periods->start_date = $start_date;
            $ref_annual_periods->expired_date = $expired_date;
            $ref_annual_periods->save();


            // set default last year quota
            $holidayDeductCount = 0;
            // get all employee active
            $employees = Employee::whereNull('terminated_at')->get();
            // if last year ref leave type exist
            $last_annual_period = Self::where('year', $ref_annual_periods->year - 1)->first();
            // akumulasi quota
            if ($last_annual_period) {
                // $lastyearquota = $last_annual_period->quota;
                // // pengurangan dari cuti bersama
                if ($last_annual_period->leave_deduction) {
                    // $holidayDeductCount = RefHoliday::where('year', $last_annual_period->year)->where('is_leave', true)->get()->count();
                    $holidayDeductCount = RefHoliday::getUsedMassLeaveReport($last_annual_period->year);
                }
            }

            $dEmployeeLeaveQuota = $employees->map(function ($employee) use ($ref_annual_periods, $last_annual_period, $holidayDeductCount) {
                $employeehiredat = Carbon::parse($employee->hired_at);
                $diffYears = Carbon::now()->endOfYear()->diffInYears($employeehiredat);
                $quota = 0;
                $bl_quota = 0;
                if ($diffYears >= 1) {
                    $quota = $ref_annual_periods->quota;
                    $bl_quota = $ref_annual_periods->bl_quota;
                    // get akumulasi leave tahun sebelumnya
                    if ($last_annual_period) {
                        $usedlastyear = DLeave::whereHas('submission', function ($query) use ($employee) {
                            $query->where('id_employee', $employee->id)->where('status', 'approve');
                        })->whereHas('ref_annual_period', function ($query) use ($last_annual_period) {
                            $query->where('id', $last_annual_period->id);
                        })->where('status_bl', false)->get()->sum('use');

                        $employeeLeaveQuota = DEmployeeLeaveQuota::where('id_ref_annual_period', $last_annual_period->id)->where('id_employee', $employee->id)->first();
                        $used_unlock_block_leave_approved = TEmployeeSubmission::getUsedUnlockBlockLeaveNow(Ref_Submission_Type::where('alias', 'BLSM')->first()->id, $employee->id, 'approve');
                        $used_cut_leave_annual_permit_last_period = (int) DPermit::getCutLeaveAnnualLastPeriod($employee->id, $last_annual_period)->sum('use_cut_leave');;
                        $used_cut_leave_annual_attendance_last_period = DEmployeeAttendance::getCutLeaveAnnualLastPeriod($employee->id, $last_annual_period);
                        $debtquota = $employeeLeaveQuota->quota + $used_unlock_block_leave_approved - ((int) $bl_quota + $usedlastyear + $holidayDeductCount + $used_cut_leave_annual_permit_last_period + $used_cut_leave_annual_attendance_last_period['absent'] + ($used_cut_leave_annual_attendance_last_period['absent_in_row']));
                        if ($debtquota < 0) $quota += $debtquota;
                        if ($bl_quota > $quota) $bl_quota = $quota;
                    }
                }

                return [
                    'id_ref_annual_period' => $ref_annual_periods->id,
                    'id_employee'       => $employee->id,
                    'quota'             => $quota,
                    'bl_quota'          => $bl_quota,
                ];
            });
            // dd($dEmployeeLeaveQuota);
            DEmployeeLeaveQuota::insert($dEmployeeLeaveQuota->toArray());
        });

        static::deleting(function ($ref_annual_periods) {
            $ref_annual_periods->leaveQuota()->each(function ($leavequota) {
                $leavequota->delete(); // <-- direct deletion
            });
        });
    }
}
