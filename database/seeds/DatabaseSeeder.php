<?php

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            // CreateUsersSeeder::class
            CreateUserConfigSeeder::class,
            AppConfigSeeder::class,
            CreateEmployeeLevelSeeder::class,
            CreateRefSubmissionTypeSeeder::class,
            CreateRefAnnualPeriodSeeder::class,
            CreateRefAttendanceTypeSeeder::class,
            CreateRefWorkingHourSeeder::class,
            CreateRefPermitTypeSeeder::class,
            CreateRefLeaveTypeSeeder::class,
            CreateRefBranchLocationSeeder::class,
            CreateRefWorkingHourOptSeeder::class,
            CreateUserConfigLocaleSeeder::class,
            // CreateEmployeeAttendanceSeeder::class,
        ]);
    }
}
