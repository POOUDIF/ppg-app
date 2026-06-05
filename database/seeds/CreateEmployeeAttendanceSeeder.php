<?php

use App\Models\DEmployeeAttendance;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CreateEmployeeAttendanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        for ($i = 1; $i < 21; $i++) {
            $now = Carbon::now();
            $faker = Faker\Factory::create();
            $random_id_type = random_int(1, 3);
            $attendance =  [
                'id_ref_working_hour' => 1,
                'id_type'   => $random_id_type,
                'id_employee' => 59,
                'attendance_date' => $now->subDays($i),
                'check_in' => $random_id_type ? rand(7, 8) . ":" . rand(0, 10) . ":00" : NULL,
                'check_out' => in_array($random_id_type, [1, 2]) ? (($random_id_type == 2) ? 16 : 17) . ":" . rand(0, 20) . ":00" : NULL,
            ];

            DEmployeeAttendance::create($attendance);
        }
    }
}
