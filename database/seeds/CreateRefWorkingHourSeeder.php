<?php

use App\Models\RefWorkingHour;
use Illuminate\Database\Seeder;

class CreateRefWorkingHourSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        RefWorkingHour::insert([
            array(
                'name'          => 'Working Hour HO',
                'time_in'       => '08:00',
                'time_out'      => '17:00',
                'working_days'  => json_encode(
                    [1, 2, 3, 4, 5]
                ),
                'holiday_rule'  => true,
                'id_wh_opt'     => 2,
                'selected_for'  => json_encode(
                    [1]
                ),
            ),
            array(
                'name'          => 'Working Hour Branch, CA & CSC',
                'time_in'       => '08:30',
                'time_out'      => '16:30',
                'working_days'  => json_encode(
                    [1, 2, 3, 4, 5]
                ),
                'holiday_rule'  => true,
                'id_wh_opt'     => 3,
                'selected_for'  => json_encode(
                    [5, 11, 17, 18, 19, 20, 21, 22]
                ),
            ),
            array(
                'name'          => 'Working Hour Saturday Branch, CA & CSC',
                'time_in'       => '09:00',
                'time_out'      => '15:00',
                'working_days'  => json_encode(
                    [6]
                ),
                'holiday_rule'  => true,
                'id_wh_opt'     => 3,
                'selected_for'  => json_encode(
                    [5, 11, 17, 18, 19, 20, 21, 22]
                ),
            )
        ]);
    }
}
