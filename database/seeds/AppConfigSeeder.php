<?php

use App\AppConfig;
use Illuminate\Database\Seeder;

class AppConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        AppConfig::updateOrCreate(
            ['id' => 1],
            ['leave_lvl' => 2, 'outpatient_lvl' => 2, 'permit_lvl' => 1, 'outside_dependent_leave_interlude_months' => 1,  'leave_limit_anually' => '05-01', 'limit_leave' => -12, 'limit_leave_maternity' => 3, 'default_bl_quota' => 5, 'attendance_location_radius' => 50, 'limit_device' => 3]
        );
    }
}
