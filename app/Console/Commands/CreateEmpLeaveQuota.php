<?php

namespace App\Console\Commands;

use App\AppConfig;
use App\Models\DEmployeeLeaveQuota;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CreateEmpLeaveQuota extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:create-emp-leave-quota
                            {--date= : Attendance date.}
                            {--alternate : Is alternate.}
                            {--special-leave : Type special leave.}
                            {employee : The ID of the employee}
                        ';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command to create employee leave quota';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {

        $employee_id = $this->argument('employee');
        $date = $this->option('date');
        $alternate = $this->option('alternate');
        $special_leave = $this->option('special-leave');

        $currentDate = ($date) ? Carbon::parse($date) : Carbon::now();
        $getEmployeeLeaveQuotas = getEmployeeLeaveQuotas($employee_id, $currentDate, $orderOldest = false);
        $employee = Employee::whereNull('terminated_at')->with(['position_now' => function ($query) {
            $query->with(['position' => function ($position) {
                $position->with('department');
            }]);
        }])->where('id', $employee_id)->first();

        $appConfig = AppConfig::first();
        $quota = ($employee->position_now && $employee->position_now->position->department->alias == 'BOD') ? $appConfig->default_annual_leave_quota_bod : $appConfig->default_annual_leave_quota;

        if ($getEmployeeLeaveQuotas['remainAnnualQuotasProfile'] < 0) $quota += $getEmployeeLeaveQuotas['remainAnnualQuotasProfile'];
        $start_date = Carbon::parse($getEmployeeLeaveQuotas['empLeaveQuota']->start_date)->addYear()->toDateString();
        $expired_date = Carbon::parse($start_date)->addYear()->subDay()->toDateString();

        DEmployeeLeaveQuota::updateOrInsert(
            [
                'id_employee'   => $employee->id,
                'start_date'    => $start_date,
                'expired_date'  => $expired_date,
            ],
            [
                'id_employee'   => $employee->id,
                'quota'         => $quota,
                'bl_quota'      => $appConfig->default_bl_quota,
                'start_date'    => $start_date,
                'is_alternate'  => $alternate,
                'is_special'    => $special_leave,
                'expired_date'  => $expired_date,
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ]
        );
    }
}
