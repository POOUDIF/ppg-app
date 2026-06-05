<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DEmployeeAttendance extends Model
{
    protected $guarded = [];
    protected $casts = [
        'check_in' => 'datetime:H:i',
        'check_out' => 'datetime:H:i',
        'check_in_datetime' => 'datetime',
        'check_out_datetime' => 'datetime',
    ];
    protected $appends = ['description'];
    protected $with = ['type', 'submission'];

    public function type()
    {
        return $this->belongsTo(RefAttendanceType::class, 'id_type');
    }

    public function workingHour()
    {
        return $this->belongsTo(RefWorkingHour::class, 'id_ref_working_hour');
    }

    public function submission()
    {
        return $this->belongsTo(TEmployeeSubmission::class, 'id_submission');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee')->select('id', 'firstname', 'lastname', 'email', 'nik');
    }

    public function reqUpdateAttendance()
    {
        return $this->hasOne(ReqUpdateAttendance::class, 'id_employee_attendance');
    }

    public static function getEmployeeAttendanceUpdate($admin, $param = null, $children = [], $is_active = null, $status = 'approve', $employeesBranch = null)
    {
        $statuses = is_array($status) ? $status : [$status];
        $employeeAttendance = Self::with('employee')->with('reqUpdateAttendance')->whereHas('reqUpdateAttendance', function ($query) use ($statuses, $is_active, $admin) {
            if ($admin) {
                $query->where('is_active', $is_active);
            }
            $query->whereIn('status', $statuses);
        });

        if ($admin == false) {
            $employeeAttendance->whereIn('id_employee', $children);
        }
        if ($admin && $employeesBranch) {
            $employeeAttendance->whereIn('id_employee', $employeesBranch->pluck('id'));
        }

        if ($param != null) {
            if ($param->search) {
                $employee = Employee::where('firstname', 'LIKE', '%' . $param->search . '%')->orWhere('lastname', 'LIKE', '%' . $param->search . '%');
                if ($children) {
                    $employee->whereIn('id', $children);
                }
                $id_employee = $employee->pluck('id');
                $search = $param->search;

                $employeeAttendance->where(function ($query) use ($search, $id_employee) {
                    $query->whereIn('id_employee', $id_employee);
                    $query->orWhere('attendance_date', 'LIKE', '%' . $search . '%');
                });
                // $employeeAttendance->whereIn('id_employee', $id_employee);
                // $employeeAttendance->orWhere('attendance_date', 'LIKE', '%' . $param->search . '%');
            }
            if ($param->sort) {
                return $employeeAttendance->orderBy($param->sort, $param->sortdir);
            }
        }
        return $employeeAttendance->orderBy('created_at', 'desc');
    }

    public static function getAttendanceStatistic($employeeTerminated, $year, $employeesBranch = null)
    {
        $months = range(1, 12);
        $result = [
            'present' => [],
            'absent' => [],
            'permit' => [],
            'leave' => [],
        ];

        foreach ($months as $month) {
            $attendances = Self::whereYear('created_at', $year)
                ->whereMonth('created_at', $month)
                ->select('id_type')
                ->whereNotIn('id_employee', $employeeTerminated);

            if ($employeesBranch) {
                $attendances->whereIn('id_employee', $employeesBranch->pluck('id'));
            }

            $attendanceCounts = $attendances->get()
                ->groupBy('id_type')
                ->map(function ($groupAttendances) {
                    return $groupAttendances->count();
                });

            $result['present'][] = $attendanceCounts->get(9, 0);
            $result['absent'][] = $attendanceCounts->only([10, 11, 12, 13])->sum();
            $result['permit'][] = $attendanceCounts->only([4, 14, 15])->sum();
            $result['leave'][] = $attendanceCounts->only([5, 6])->sum();
        }

        return $result;
    }

    public static function countAttendanceByWorkingLocate($location, $employeeTerminated, $employeesBranch = null, $year = null)
    {
        $query = Self::whereNotIn('id_employee', $employeeTerminated);

        if ($location == 'office') {
            $query->whereNotNull('check_in')->whereNotNull('check_out')->whereNull('file_in')->whereNull('file_out');
        } else {
            $query->whereNotNull('check_in')->whereNotNull('check_out')->whereNotNull('file_in')->whereNotNull('file_out');
        }

        if ($employeesBranch) {
            $query->whereIn('id_employee', $employeesBranch->pluck('id'));
        }

        if ($year) {
            $query->whereYear('created_at', $year);
        }

        return $query->count();
    }

    public static function getAttendanceNow($employeeTerminated, $employeesBranch, $countBy = null, $withEmployee = false)
    {
        $query = Self::whereNotIn('id_employee', $employeeTerminated)->where('attendance_date', Carbon::now()->toDateString())->select('id', 'id_employee', 'attendance_date', 'check_in', 'check_out')->orderBy('check_in', 'desc');

        if ($employeesBranch) {
            $query->whereIn('id_employee', $employeesBranch->pluck('id'));
        }

        if ($countBy == 'check_in') {
            $query->whereNotNull('check_in');
        }
        if ($countBy == 'check_out') {
            $query->whereNotNull('check_out');
        }
        if ($withEmployee) {
            return $query->with('employee')->get();
        }

        return $query->count();
    }

    public function getDescriptionAttribute()
    {
        $holiday = null;
        // share if today is sunday
        // $attendancedate = Carbon::parse($this->attendance_date);
        // if ($attendancedate->dayOfWeek == Carbon::SUNDAY) $holiday = (object) array('event' => 'Happy Sunday!', 'is_leave' => false, 'leave_period' => null);
        // share if now is holiday
        $refHoliday = RefHoliday::where('date', $this->attendance_date)->first(['event', 'is_leave', 'leave_period']);
        if ($refHoliday) $holiday = $refHoliday;

        // hari libur atau minggu
        if ($holiday) return $holiday->event;
        // cek type attendance
        $refAttendanceType = $this->type;
        if ($refAttendanceType) return $refAttendanceType->name;
    }

    public static function getCutLeaveAnnual($id_employee, $untilDate = null)
    {
        // $annual_period = RefAnnualPeriod::where('start_date', '<', Carbon::now()->isoFormat('YYYY-MM-DD'))
        //     ->where('expired_date', '>', Carbon::now()->isoFormat('YYYY-MM-DD'))->first();
        $emp_leave_quota = DB::table(DB::raw('d_employee_leave_quotas'))
            ->select('*')
            ->where('id_employee', $id_employee)
            ->where('start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'))
            ->where('expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'))->first();

        // return (int) Self::where('id_employee', $id_employee)->whereNull('id_submission')->whereIn('id_type', [10])->whereBetween('attendance_date', [$annual_period->start_date, $untilDate ?? $annual_period->expired_date])->count();
        return [
            'absent' => (int) Self::where('id_employee', $id_employee)->whereNull('id_submission')->where('id_type', 10)->whereBetween('attendance_date', [$emp_leave_quota->start_date, $untilDate ?? $emp_leave_quota->expired_date])->count(),
            'absent_in_row' => (int) Self::where('id_employee', $id_employee)->whereNull('id_submission')->where('id_type', 12)->whereBetween('attendance_date', [$emp_leave_quota->start_date, $untilDate ?? $emp_leave_quota->expired_date])->count(),
        ];
    }

    public static function getCutLeaveAnnualLastPeriod($id_employee, $last_annual_period)
    {
        //get cut leave annual last period
        // return (int) Self::where('id_employee', $id_employee)->whereNull('id_submission')->whereIn('id_type', [10])->whereBetween('attendance_date', [$annual_period->start_date, $untilDate ?? $annual_period->expired_date])->count();
        return [
            'absent' => (int) Self::where('id_employee', $id_employee)->whereNull('id_submission')->where('id_type', 10)->whereBetween('attendance_date', [$last_annual_period->start_date, $last_annual_period->expired_date])->count(),
            'absent_in_row' => (int) Self::where('id_employee', $id_employee)->whereNull('id_submission')->where('id_type', 12)->whereBetween('attendance_date', [$last_annual_period->start_date, $last_annual_period->expired_date])->count(),
        ];
    }

    public static function getUnpaidLeaveMonthNow($id_employee)
    {
        $month_now = Carbon::createFromDate(null, null, 24)->isoFormat('YYYY-MM-DD');
        $last_month = Carbon::createFromDate(null, null, 25)->subMonth()->isoFormat('YYYY-MM-DD');

        return [
            'unpaid_absent' => (int) Self::where('id_employee', $id_employee)->whereNull('id_submission')->where('id_type', 11)->whereBetween('attendance_date', [$last_month, $month_now])->count(),
            'unpaid_absent_in_row' => (int) Self::where('id_employee', $id_employee)->whereNull('id_submission')->where('id_type', 13)->whereBetween('attendance_date', [$last_month, $month_now])->count()
        ];
    }

    public static function getCutLeaveAttendanceReport($emp_leave_quota)
    {
        // $emp_leave_quota = DB::table(DB::raw('d_employee_leave_quotas'))
        //     ->select('*')
        //     ->where('start_date', '<', Carbon::now()->isoFormat('YYYY-MM-DD'))
        //     ->where('expired_date', '>', Carbon::now()->isoFormat('YYYY-MM-DD'));

        $cut_leave = DB::table(DB::raw('d_employee_attendances a'))
            ->joinSub($emp_leave_quota, 'emp_leave_quota', function ($join) {
                $join->on('a.id_employee', '=', 'emp_leave_quota.id_employee');
            })
            ->whereNull('a.id_submission')
            ->where('a.id_type', 10)
            ->whereBetweenColumns('a.attendance_date', ['emp_leave_quota.start_date', 'emp_leave_quota.expired_date'])
            ->groupBy('a.id_employee')
            ->select(DB::raw('a.id_employee, count(a.id) as used_cut_leave_attendance'));

        $cut_leave_in_row = DB::table(DB::raw('d_employee_attendances a'))
            ->joinSub($emp_leave_quota, 'leave_quota', function ($join) {
                $join->on('a.id_employee', '=', 'leave_quota.id_employee');
            })
            ->whereNull('a.id_submission')
            ->where('a.id_type', 12)
            ->whereBetweenColumns('a.attendance_date', ['leave_quota.start_date', 'leave_quota.expired_date'])
            ->groupBy('a.id_employee')
            ->select(DB::raw('a.id_employee, count(a.id) as used_cut_leave_in_row_attendance'));

        return [
            'used_cut_leave_attendance' => $cut_leave,
            'used_cut_leave_in_row_attendance' => $cut_leave_in_row,
        ];
    }

    public static function getUnpaidLeaveAttendanceReport($emp_leave_quota, $last_month = null, $month_now = null)
    {
        // $month_now = Carbon::createFromDate(null, null, 25)->isoFormat('YYYY-MM-DD');
        // $last_month = Carbon::createFromDate(null, null, 25)->subMonth()->isoFormat('YYYY-MM-DD');

        $unpaid_absent = DB::table(DB::raw('d_employee_attendances a'))
            ->whereNull('a.id_submission')
            ->where('a.id_type', 11);

        if ($month_now == null) {
            $unpaid_absent->joinSub($emp_leave_quota, 'leave_quota', function ($join) {
                $join->on('a.id_employee', '=', 'leave_quota.id_employee');
            })->whereBetweenColumns('a.attendance_date', ['leave_quota.start_date', 'leave_quota.expired_date']);
        } else {
            $unpaid_absent->whereBetween('a.attendance_date', [$last_month, $month_now]);
        }

        $unpaid_absent->groupBy('a.id_employee')
            ->select(DB::raw('a.id_employee, count(a.id) as unpaid_absent'));

        $unpaid_absent_in_row = DB::table(DB::raw('d_employee_attendances a'))
            ->whereNull('a.id_submission')
            ->where('a.id_type', 13);

        if ($month_now == null) {
            $unpaid_absent_in_row->joinSub($emp_leave_quota, 'emp_leave_quota', function ($join) {
                $join->on('a.id_employee', '=', 'emp_leave_quota.id_employee');
            })->whereBetweenColumns('a.attendance_date', ['emp_leave_quota.start_date', 'emp_leave_quota.expired_date']);
        } else {
            $unpaid_absent_in_row->whereBetween('a.attendance_date', [$last_month, $month_now]);
        }

        $unpaid_absent_in_row->groupBy('a.id_employee')
            ->select(DB::raw('a.id_employee, count(a.id) as unpaid_absent_in_row'));

        return [
            'unpaid_absent' => $unpaid_absent,
            'unpaid_absent_in_row' => $unpaid_absent_in_row
        ];
    }


    protected static function booted()
    {
        static::updating(function ($dEmployeeAttendance) {
            $arrayIdWh = [1, 4];
            $isHoliday = RefHoliday::where('date', $dEmployeeAttendance->attendance_date)->first();

            $isOvertime = 16 === $dEmployeeAttendance->id_type;

            // $opt_position = 4;
            // posisi Driver HO, Office Boy HO, Messenger HO

            $withoutOvertimeCheck = false;
            // cek apakah employee dengan posisi tersebut
            if (isset($dEmployeeAttendance->id_ref_working_hour) && in_array($dEmployeeAttendance->id_ref_working_hour, $arrayIdWh)) {
                $isWeekend = Carbon::parse($dEmployeeAttendance->attendance_date)->isWeekend();
            } else {
                $isWeekend = Carbon::parse($dEmployeeAttendance->attendance_date)->isSunday();
            }

            // absen di tanggal merah skip penghitungan telat & lembur
            if ($isHoliday || $isWeekend) {
                $withoutOvertimeCheck = true;
            }

            $dEmployeeAttendance->late_in = self::getLateIn($dEmployeeAttendance, $withoutOvertimeCheck);
            $dEmployeeAttendance->early_out = self::getEarlyOut($dEmployeeAttendance, $withoutOvertimeCheck);
            $dEmployeeAttendance->overtime = self::getOvertime($dEmployeeAttendance, $withoutOvertimeCheck);
        });
    }

    private static function getLateIn($dEmployeeAttendance, $withoutOvertimeCheck = false)
    {
        if ($dEmployeeAttendance->check_in_datetime && $dEmployeeAttendance->workingHour) {
            $timeIn = $dEmployeeAttendance->workingHour->time_in;
            $timeIn_datetime = Carbon::parse($dEmployeeAttendance->check_in_datetime)->setTime($timeIn->hour, $timeIn->minute, $timeIn->second);
            $late_in = ($withoutOvertimeCheck) ? 0 : $timeIn_datetime->diffInMinutes($dEmployeeAttendance->check_in_datetime, false);
            return $late_in > 0 ? $late_in : null;
        }
        return null;
    }

    private static function getEarlyOut($dEmployeeAttendance, $withoutOvertimeCheck = false)
    {
        if ($dEmployeeAttendance->check_out_datetime && $dEmployeeAttendance->workingHour) {
            $timeOut = $dEmployeeAttendance->workingHour->time_out;
            $timeOut_datetime = Carbon::parse($dEmployeeAttendance->check_in_datetime)->setTime($timeOut->hour, $timeOut->minute, $timeOut->second);
            $early_out = ($withoutOvertimeCheck) ? 0 : $dEmployeeAttendance->check_out_datetime->diffInMinutes($timeOut_datetime, false);
            return $early_out > 0 ? $early_out : null;
        }
        return null;
    }

    private static function getOvertime($dEmployeeAttendance, $withoutOvertimeCheck = false)
    {
        if ($dEmployeeAttendance->check_out_datetime && $dEmployeeAttendance->workingHour) {
            $timeOut = $dEmployeeAttendance->workingHour->time_out;
            $timeOut_datetime = Carbon::parse($dEmployeeAttendance->check_in_datetime)->setTime($timeOut->hour, $timeOut->minute, $timeOut->second);
            $overtime = ($withoutOvertimeCheck) ? $dEmployeeAttendance->check_in_datetime->diffInMinutes($dEmployeeAttendance->check_out_datetime, false) : $timeOut_datetime->diffInMinutes($dEmployeeAttendance->check_out_datetime, false);
            return $overtime > 0 ? $overtime : null;
        }
        return null;
    }
}
