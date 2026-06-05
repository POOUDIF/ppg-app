<?php

use App\Models\RefLeaveType;
use Illuminate\Database\Seeder;

class CreateRefLeaveTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $leave = [
            [
                'name' => 'Annual Leave',
                'alias'     => 'AL',
            ],
            [
                'name' => 'Maternity Leave',
                'alias'     => 'ML',
            ],
            [
                'name' => 'Leave Outside Dependent',
                'alias'     => 'LOD',
            ],
        ];

        foreach ($leave as $key => $value) {
            RefLeaveType::create($value);
        }
    }
}
