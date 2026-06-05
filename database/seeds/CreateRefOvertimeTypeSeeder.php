<?php

use App\Models\RefOvertimeType;
use Illuminate\Database\Seeder;

class CreateRefOvertimeTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data = [
            ['name' => 'Current'],
            ['name' => 'Planning']
        ];
        foreach ($data as $ref) {
            RefOvertimeType::create($ref);
        }
    }
}
