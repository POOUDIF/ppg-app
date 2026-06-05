<?php

use App\Models\EmployeeLevel;
use Illuminate\Database\Seeder;

class CreateEmployeeLevelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $levels = [
            [
                'id_employee' => 59,
                'id_supervisor' => 56,
            ],
            [
                'id_employee' => 56,
                'id_supervisor' => 0,
            ],
        ];

        foreach ($levels as $key => $value) {
            EmployeeLevel::create($value);
        }
    }
}
