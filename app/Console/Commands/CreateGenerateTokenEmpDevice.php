<?php

namespace App\Console\Commands;

use App\AppConfig;
use App\Models\Employee;
use App\Models\EmployeeDevice;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateGenerateTokenEmpDevice extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'device:generate
                                {--id-employee=* : The ID of the employee, if null it will creating all of employees.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate three device tokens for each employee';

    /**
     * Create a new command instance.
     *
     * @return void
     */

    private $appConfig;
    public function __construct()
    {
        parent::__construct();
        // $this->appConfig = AppConfig::first();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->appConfig = AppConfig::first();

        $opt_id_employee = $this->option('id-employee');
        $this->info('Set three device tokens for each employee');
        $queryemployees = Employee::whereNull('terminated_at')->whereNotNull('nik');

        if (count($opt_id_employee) > 0) {
            $queryemployees->whereIn('id', $opt_id_employee);
        }
        $employees = $queryemployees->get();
        $bar = $this->output->createProgressBar(count($employees));

        $bar->start();
        $employees->each(function ($employee, $key) use ($bar) {
            for ($i = 1; $i <= $this->appConfig->limit_device; $i++) {
                $token = [
                    'id_employee'   => $employee->id,
                    'token'         => Str::random(12),
                    'created_at'    => Carbon::now(),
                    'updated_at'    => Carbon::now(),
                ];
                EmployeeDevice::create($token);
            }
            $bar->advance();
        });
        $bar->finish();
        $this->line('');
        $this->info('Task finish.');
    }
}
