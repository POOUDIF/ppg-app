<?php

use App\Models\RefAnnualPeriod;
use Illuminate\Database\Seeder;

class CreateRefAnnualPeriodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $refLeaveType = [
            [
                'name' => 'Annual Leave',
                'year' => 2022,
                'quota' => 12,
                'bl_quota' => 5,
                'leave_deduction' => true,
            ],
        ];

        foreach ($refLeaveType as $key => $value) {
            RefAnnualPeriod::create($value);
        }
    }
}
