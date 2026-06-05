<?php

namespace App\Console\Commands;

use App\Events\OnReviewingEmployeeAttendance;
use App\Models\DEmployeeAttendance;
use App\Models\DEmployeeAttendanceReview;
use App\Models\Employee;
use App\Models\WarningLetterCategory;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

class ReviewingEmployeeAttendance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:review
                            {--date= : Perioder date.}
                            {--id-employee=* : The ID of the employee, if null it will creating all of employees.}
                            ';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reviewing Employee Attendance';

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
        $this->info('Reviewing attendance employee records.');
        $queryemployees = Employee::whereNull('terminated_at')->where('non_employee', false)->with(['position_now' => function ($query) {
            $query->with(['position' => function ($position) {
                $position->with('department');
            }]);
        }]);

        $opt_id_employee = $this->option('id-employee');

        if (count($opt_id_employee) > 0) {
            $queryemployees->whereIn('id', $opt_id_employee);
        }
        $employees = $queryemployees->get();
        $this->reviewing($employees);
    }

    private function reviewing(Collection $employees)
    {

        $bar = $this->output->createProgressBar(count($employees));
        $bar->start();

        $date = $this->option('date');
        if ($date) {
            $today = CarbonImmutable::parse($date)->endOfDay();
        } else {
            $today = CarbonImmutable::now()->endOfDay();
        }
        $fromDate = $today->subDay()->endOfDay();
        $toDate = $fromDate->firstOfMonth()->startOfDay();

        $employees->each(
            function ($employee, $key) use ($bar, $fromDate, $toDate) {
                event(new OnReviewingEmployeeAttendance($this, $employee, $fromDate, $toDate));
                $bar->advance();
            }
        );
        $bar->finish();
    }
}
