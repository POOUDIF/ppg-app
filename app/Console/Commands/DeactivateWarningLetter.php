<?php

namespace App\Console\Commands;

use App\Models\DEmployeeWarningLetter;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class DeactivateWarningLetter extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'warning-letter:deactivate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deactivate punishment warning letter';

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
        $this->info('Check status active warning letter out of active periode date.');
        $today = CarbonImmutable::now();
        $queryDEmployeeWarningLetter = DEmployeeWarningLetter::where('is_active', true)->where('active_until', '<', $today);
        $countDEmployeeWarningLetter = $queryDEmployeeWarningLetter->count();
        if ($countDEmployeeWarningLetter > 0) {
            $this->info("Found $countDEmployeeWarningLetter");
            $this->info('Deactivating...');
            $queryDEmployeeWarningLetter->update(['is_active' => false]);
            $this->info('Successfully deactivate');
            return;
        }
        $this->info('No record found');
        return;
    }
}
