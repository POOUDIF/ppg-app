<?php

namespace App\Console\Commands;

use App\AppConfig;
use App\Models\DDeductMassLeave;
use App\Models\DEmployeeAttendance;
use App\Models\DEmployeeLeaveQuota;
use App\Models\DLeave;
use App\Models\DPermit;
use App\Models\Employee;
use App\Models\Ref_Submission_Type;
use App\Models\RefHoliday;
use App\Models\RefWorkingHour;
use App\Models\TEmployeeSubmission;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CreateDefaultAttendance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:record
                                {--date= : Attendance date.}
                                {--only-update-attendance : Only update attendance where exist.}
                                {--id-employee=* : The ID of the employee, if null it will creating all of employees.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create default user present records every day.';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    private $appConfig, $currentDate, $workingHour;

    public function __construct()
    {
        parent::__construct();
        // $this->usedMassLeave = RefHoliday::getUsedMassLeave();
        $this->currentDate = CarbonImmutable::today();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->appConfig = AppConfig::first();
        $this->workingHour = RefWorkingHour::all();
        $opt_id_employee = $this->option('id-employee');
        $opt_attendance_date = $this->option('date');
        $opt_only_update_attendance = $this->option('only-update-attendance');
        // if have option date
        if ($opt_attendance_date) $this->currentDate = Carbon::parse($opt_attendance_date)->toImmutable();

        $this->info('Set default attendance employee records.');
        $queryemployees = Employee::whereNull('terminated_at')->where('non_employee', false)->with(['position_now' => function ($query) {
            $query->with(['position' => function ($position) {
                $position->with('department');
            }]);
        }]);

        if (count($opt_id_employee) > 0) {
            $queryemployees->whereIn('id', $opt_id_employee);
        }
        $employees = $queryemployees->get();
        $bar = $this->output->createProgressBar(count($employees));

        $bar->start();
        $employees->each(function ($employee, $key) use ($bar, $opt_only_update_attendance, $opt_attendance_date) {
            $this->checkAbsent($employee);
            // // get working hour

            // get leave quota
            $currentDate = ($opt_attendance_date) ? Carbon::parse($opt_attendance_date) : null;
            $getEmployeeLeaveQuotas = getEmployeeLeaveQuotas($employee->id, $currentDate);

            $id_type = 1;
            $wh = ($employee->position_now) ? findWh($this->workingHour, $this->currentDate, $employee->position_now->id_branch, $employee->position_now->position->id_department, $employee->position_now->id_position) : findWh($this->workingHour, $this->currentDate, $employee->id_branch, null, null);
            $id_submission = null;
            // check today is leave each employee
            $leave = DB::table(DB::raw('t_employee_submissions a'))
                ->join(DB::raw('d_leaves b'), 'a.id', '=', 'b.id_submission')
                ->where('a.status', 'approve')
                ->whereIn('a.id_submission_type', Ref_Submission_Type::select('id')->where('alias', 'LSM')->first())
                ->where('a.id_employee', $employee->id)
                ->where('b.from', '<=', $this->currentDate->toDateString())
                ->where('b.until', '>=', $this->currentDate->toDateString())
                ->first();
            $leave && $id_type = 5;

            $permit = DB::table(DB::raw('t_employee_submissions a'))
                ->join(DB::raw('d_permits b'), 'a.id', '=', 'b.id_submission')
                ->where('a.status', 'approve')
                ->whereIn('a.id_submission_type', Ref_Submission_Type::select('id')->where('alias', 'PSM')->first())
                ->where('a.id_employee', $employee->id)
                ->where(function ($query) {
                    $query->where('b.from', '<=', $this->currentDate->toDateString())
                        ->where('b.until', '>=', $this->currentDate->toDateString())
                        ->orWhere(function ($q) {
                            $q->where('b.from', $this->currentDate->toDateString())
                                ->where(function ($q) {
                                    $q->whereNotNull('b.time_out')->orWhereNotNull('b.time_in');
                                });
                        });
                })
                ->first();
            if ($permit) {
                if ($permit->is_cut_leave && $wh) {
                    $remainAnnualQuotasWithoutCutLeave = $getEmployeeLeaveQuotas['remainAnnualQuotas'] + $getEmployeeLeaveQuotas['used_cut_leave_annual_permit'];
                    $sumCutLeaveAnnualBefore = (int) DPermit::getCutLeaveAnnual($employee->id, $this->currentDate->toDateString())->sum('use_cut_leave');
                    $sumUnpaidLeaveAnnualBefore = (int) DPermit::getCutLeaveAnnual($employee->id, $this->currentDate->toDateString())->sum('use_unpaid_leave');
                    // $remainAnnualQuotasWithoutCutLeave - DPermit::getCutLeaveAnnual($employee->id, Carbon::now()->isoFormat('YYYY-MM-DD'));
                    // dd($remainAnnualQuotasWithoutCutLeave - $cutLeaveAnnualBefore);
                    $period = CarbonPeriod::between($permit->from, $permit->until);
                    $period->filter(function (Carbon $date) use ($wh) {
                        if (in_array($date->dayOfWeek, $wh->working_days)) {
                            return $date;
                        }
                    });
                    $i = 1;
                    foreach ($period as $date) {
                        if ($date->equalTo($this->currentDate)) {
                            break;
                        }
                        $i++;
                    }

                    $currentUsed = ($permit->use_cut_leave + $permit->use_unpaid_leave) - $i;
                    $finalUsed = ($sumCutLeaveAnnualBefore + $sumUnpaidLeaveAnnualBefore) - $currentUsed;
                    // dd($remainAnnualQuotasWithoutCutLeave, $sumCutLeaveAnnualBefore, $sumUnpaidLeaveAnnualBefore, $finalUsed);
                    $id_type = (($remainAnnualQuotasWithoutCutLeave + abs($this->appConfig->limit_leave)) - $finalUsed >= 0) ? 14 : 15;
                } else {
                    $id_type = 4;
                }
            }

            (!$wh) && $id_type = 8;

            // libur atau holiday check
            $holiday = RefHoliday::where('date', $this->currentDate->toDateString())->first();

            //id type 7 is holiday and 17 is mass leave
            if ($holiday) {
                $id_type = ($holiday->is_leave) ? 17 : 7;
            }

            ($leave) && $id_submission =  $leave->id_submission;
            ($permit) && $id_submission = $permit->id_submission;

            // get overtime
            $overtime = TEmployeeSubmission::getActiveSubmissionOvertimeByEmployee($employee)->first();

            if ($overtime) {
                $id_type =  16;
                $id_submission =  $overtime->id;
            }
            // end check overtime

            $bar->advance();
            // return ;

            if ($opt_only_update_attendance) {
                $this->line('');
                $this->info("Only update attendance record on id_employee:{$employee->id} and attendance_date:{$this->currentDate->toDateString()}");
                $dEmployeeAttendance = DEmployeeAttendance::where('id_employee', $employee->id)->where('attendance_date', $this->currentDate->toDateString())->first();
                if (!$dEmployeeAttendance) {
                    $this->error("No record found on id_employee:{$employee->id} and attendance_date:{$this->currentDate->toDateString()}");
                    return;
                }

                // if id_type for offday & holiday
                $id_types = [7, 8];
                if ($overtime && in_array($id_type, $id_types)) {
                    $dEmployeeAttendance->id_type = $id_type;
                    $dEmployeeAttendance->id_submission = null;
                    $dEmployeeAttendance->id_ref_branch_location = null;
                    $dEmployeeAttendance->late_in = null;
                    $dEmployeeAttendance->early_out = null;
                    $dEmployeeAttendance->overtime = null;
                    $dEmployeeAttendance->check_in = null;
                    $dEmployeeAttendance->check_in_datetime = null;
                    $dEmployeeAttendance->lat_in = null;
                    $dEmployeeAttendance->lng_in = null;
                    $dEmployeeAttendance->file_in = null;
                    $dEmployeeAttendance->check_out = null;
                    $dEmployeeAttendance->check_out_datetime = null;
                    $dEmployeeAttendance->lat_out = null;
                    $dEmployeeAttendance->lng_out = null;
                    $dEmployeeAttendance->file_out = null;
                    $dEmployeeAttendance->save();
                    $this->comment("Reset to holiday/offday record");
                    return;
                }
                if ($dEmployeeAttendance->check_in_datetime) {
                    $this->comment("Reupdating late_in");
                    $timeIn = $dEmployeeAttendance->workingHour->time_in;
                    $timeIn_datetime = Carbon::parse($dEmployeeAttendance->check_in_datetime)->setTime($timeIn->hour, $timeIn->minute, $timeIn->second);
                    $late_in = $timeIn_datetime->diffInMinutes($dEmployeeAttendance->check_in_datetime, false);
                    $dEmployeeAttendance->late_in = $late_in > 0 ? $late_in : null;
                }
                // set early_out & overtime
                if ($dEmployeeAttendance->check_out_datetime) {
                    $this->comment("Reupdating early_out & overtime");
                    $timeOut = $dEmployeeAttendance->workingHour->time_out;
                    $timeOut_datetime = Carbon::parse($dEmployeeAttendance->check_in_datetime)->setTime($timeOut->hour, $timeOut->minute, $timeOut->second);
                    $early_out = $dEmployeeAttendance->check_out_datetime->diffInMinutes($timeOut_datetime, false);
                    $overtime = $timeOut_datetime->diffInMinutes($dEmployeeAttendance->check_out_datetime, false);
                    $dEmployeeAttendance->early_out = $early_out > 0 ? $early_out : null;
                    $dEmployeeAttendance->overtime = $overtime > 0 ? $overtime : null;
                }
                $this->info("Saving Record on id_employee:{$employee->id} and attendance_date:{$this->currentDate->toDateString()}");
                $dEmployeeAttendance->save();
                return;
            }

            $this->info("Updating/Insert on id_employee:{$employee->id} and attendance_date:{$this->currentDate->toDateString()}");
            DEmployeeAttendance::updateOrInsert(
                ['id_employee' => $employee->id, 'attendance_date' => $this->currentDate->toDateString()],
                [
                    'id_employee'               => $employee->id,
                    'attendance_date'           => $this->currentDate->toDateString(),
                    'id_ref_working_hour'       => $wh ? $wh->id : null,
                    'id_type'                   => $id_type,
                    'id_submission'             => $id_submission,
                    'created_at'                => Carbon::now(),
                    'updated_at'                => Carbon::now(),
                ]
            );

            if ($getEmployeeLeaveQuotas['empLeaveQuota']->id != null) {
                if ($holiday) {
                    if (($this->currentDate->toDateString() == $holiday->date) && $holiday->is_leave) {
                        DDeductMassLeave::updateOrInsert(
                            [
                                'id_d_emp_leave_quota' => $getEmployeeLeaveQuotas['empLeaveQuota']->id,
                                'id_ref_holiday' => $holiday->id,
                            ],
                            [
                                'id_d_emp_leave_quota' => $getEmployeeLeaveQuotas['empLeaveQuota']->id,
                                'id_ref_holiday' => $holiday->id,
                                'created_at'                => Carbon::now(),
                                'updated_at'                => Carbon::now(),
                            ]
                        );
                    }
                }
                // set employee leave quota
                $this->setEmployeeLeaveQuota($employee, $currentDate);
            }
        });



        $bar->finish();
        $this->line('');
        $this->info('Task finish.');
    }


    private function checkAbsent(Employee $employee)
    {
        $getEmployeeLeaveQuotas = getEmployeeLeaveQuotas($employee->id);
        $remainQuota = $getEmployeeLeaveQuotas['remainAnnualQuotas'] - ($getEmployeeLeaveQuotas['unpaid_leave_attendance'] + $getEmployeeLeaveQuotas['unpaid_leave_in_row_attendance']);

        $lateAttendanceList = DEmployeeAttendance::where('id_employee', $employee->id)->whereIn('id_type', [1, 9, 10, 11, 12, 13])->where('attendance_date', '<', $this->currentDate->toDateString())->limit(2)->orderBy('created_at', 'DESC')->get();
        $grplateAttendanceIdtype = $lateAttendanceList->groupBy(function ($item, $key) {
            return $item['id_type'];
        })->map(function ($item, $key) {
            return collect($item)->count();
        });
        $latestAttendance = $lateAttendanceList->first();

        // dd($latestAttendance);

        if (count($lateAttendanceList) > 0 && count($grplateAttendanceIdtype) > 0 && isset($latestAttendance)) {
            $presentExist = isset($grplateAttendanceIdtype[9]);
            if ($presentExist) {
                if ($latestAttendance->id_type != 9) {
                    $idType = ($remainQuota > $this->appConfig->limit_leave) ? 10 : 11;
                    $latestAttendance->update(['id_type' => $idType]);
                }
            } else {
                if (array_sum($grplateAttendanceIdtype->toArray()) > 1) {
                    $idType = ($remainQuota > $this->appConfig->limit_leave) ? 12 : 13;
                    $lateAttendanceList->each(function ($itemAttendance) use ($idType) {
                        $itemAttendance->update(['id_type' => $idType]);
                    });
                } else {
                    $idType = ($remainQuota > $this->appConfig->limit_leave) ? 10 : 11;
                    $latestAttendance->update(['id_type' => $idType]);
                }
            }
        }
    }

    private function setEmployeeLeaveQuota($employee, Carbon $currentDate = null)
    {
        if (!$currentDate)
            $currentDate = Carbon::now();

        $employeeLeaveQuota = DEmployeeLeaveQuota::getLeaveQuotaByIdEmployee($employee->id, $currentDate)->latest()->first();
        //check today is expired date employee leave quota
        $next_start_date = Carbon::parse($employeeLeaveQuota->start_date)->addYear();
        $current_end_date = Carbon::parse($employeeLeaveQuota->start_date)->addYear()->subDay();
        // dd($employeeLeaveQuota);
        if ($current_end_date->equalTo($this->currentDate)) {
            $join_date = Carbon::parse($employee->hired_at);
            $yearDiff = $join_date->diffInYears($next_start_date);
            // check modulus
            $attendanceCommand = 'attendance:';
            // set command
            if (($yearDiff % $this->appConfig->default_special_leave_year_appear) == 0) {
                $attendanceCommand .= 'create-special-leave-quota';
            } else {
                $attendanceCommand .= ($employeeLeaveQuota->is_alternate) ? 'create-special-leave-quota' : 'create-emp-leave-quota';
            }

            $this->call($attendanceCommand, [
                'employee' => $employee->id,
                '--date'     => $this->currentDate->toDateString(),
            ]);
        }
    }
}
