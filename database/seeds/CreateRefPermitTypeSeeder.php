<?php

use App\Models\RefPermitType;
use Illuminate\Database\Seeder;

class CreateRefPermitTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permit = [
            [
                'name' => 'Come Late',
            ],
            [
                'name' => 'Leave Early',
            ],
            [
                'name' => 'Sick',
            ],
            [
                'name' => 'Personal Use',
            ],
        ];

        foreach ($permit as $key => $value) {
            RefPermitType::create($value);
        }
    }
}
