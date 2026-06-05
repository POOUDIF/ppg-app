<?php

namespace App\Console\Commands;

use App\AppConfig;
use App\Models\DEmployeeLeaveQuota;
use App\Models\DLeave;
use App\Models\Employee;
use App\Models\TEmployeeSubmission;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Artisan;

class CreateSpecialLeaveQuota extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:create-special-leave-quota
                            {--date= : Attendance date.} 
                            {employee : The ID of the employee}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command to create employee special leave quota';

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
        $currentDate = ($date) ? Carbon::parse($date) : Carbon::now();

        $getEmployeeLeaveQuotas = getEmployeeLeaveQuotas($employee_id, $currentDate);

        $employee = Employee::whereNull('terminated_at')->with(['position_now' => function ($query) {
            $query->with(['position' => function ($position) {
                $position->with('department');
            }]);
        }])->where('id', $employee_id)->first();

        $appConfig = AppConfig::first();
        $quota = $appConfig->default_special_leave_quota;
        $year_expired = $appConfig->default_special_leave_year_expired;

        if ($getEmployeeLeaveQuotas['remainAnnualQuotasProfile'] < 0) $quota += $getEmployeeLeaveQuotas['remainAnnualQuotasProfile'];
        $start_date = Carbon::parse($getEmployeeLeaveQuotas['empLeaveQuota']->start_date)->addYear()->toDateString();
        $expired_date = Carbon::parse($getEmployeeLeaveQuotas['empLeaveQuota']->expired_date)->addYears($year_expired)->toDateString();

        // check temployee submission kusus maternity & cuti diluar tonggungan
        $tEmployeeSubmission = TEmployeeSubmission::with('dleave')->whereHas('dleave', function ($dleave) use ($start_date, $expired_date) {
            $dleave->whereHas('ref_leave_type', function ($query) {
                $query->whereIn('alias', ['ML', 'LOD']);
            })
                ->where('from', '>=', $start_date)
                ->where('until', '<=', $expired_date);
        })->where('status', 'approve')->get();
        // jika ada maka panggil create-emp-leave-quota
        if ($tEmployeeSubmission->isNotEmpty()) {
            Artisan::call('attendance:create-emp-leave-quota', [
                'employee'      => $employee_id,
                '--date'        => $date,
                '--alternate'   => true
            ]);
            return;
        }

        DEmployeeLeaveQuota::updateOrInsert(
            [
                'id_employee'   => $employee->id,
                'start_date'    => $start_date,
                'expired_date'  => $expired_date,
            ],
            [
                'id_employee'   => $employee->id,
                'quota'         => $quota,
                'bl_quota'      => 0,
                'start_date'    => $start_date,
                'expired_date'  => $expired_date,
                'is_special'    => true,
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ]
        );
    }
}
