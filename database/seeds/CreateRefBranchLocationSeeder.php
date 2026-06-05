<?php

use App\Models\RefBranchLocation;
use Illuminate\Database\Seeder;

class CreateRefBranchLocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        RefBranchLocation::insert([
            array(
                'id_branch'     => 1,
                'ip'            => '66.96.247.178',
                'lat'           => -6.16704313,
                'lng'           => 106.79982517,
                'is_active'  => true,
            )
        ]);
    }
}
