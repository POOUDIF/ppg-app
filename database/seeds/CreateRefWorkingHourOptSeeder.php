<?php

use App\Models\RefWorkingHourOpt;
use Illuminate\Database\Seeder;

class CreateRefWorkingHourOptSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        RefWorkingHourOpt::insert([
            array(
                'name'  => 'All',
                'route' => null,
            ),
            array(
                'name'  => 'Only Selected Branch',
                'route' => 'ref.branch',
            ),
            array(
                'name'  => 'Only Selected Department',
                'route' => 'ref.department',
            ),
        ]);
    }
}
