<?php

use App\Models\RefAttendanceType;
use Illuminate\Database\Seeder;

class CreateRefAttendanceTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user = [
            [
                'name' => '-',
            ],
            [
                'name' => 'Earlier Checkout',
            ],
            [
                'name' => "Haven't checked out yet",
            ],
            [
                'name' => 'Permit',
            ],
            [
                'name' => 'Leave',
            ],
            [
                'name' => 'Unpaid Leave',
            ],
            [
                'name' => 'Holiday',
            ],
            [
                'name' => 'Offday',
            ],
            [
                'name' => 'Present',
            ],
            [
                'name' => 'Absent',
            ],
            // for unpaid
            [
                'name' => 'Absent',
            ],
            [
                'name' => 'Absent in a row',
            ],
            // for unpaid
            [
                'name' => 'Absent in a row',
            ],
            [
                'name' => 'Permit cut leave',
            ],
            // for unpaid
            [
                'name' => 'Permit',
            ],
            [
                'name' => 'Overtime',
            ],
        ];

        foreach ($user as $key => $value) {
            RefAttendanceType::create($value);
        }
    }
}
