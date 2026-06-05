<?php

use App\Models\Ref_Submission_Type;
use Illuminate\Database\Seeder;

class CreateRefSubmissionTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $refSubmissionType = [
            [
                'name' => 'Leave Submission Module',
                'alias' => 'LSM',
            ],
            [
                'name' => 'Permit Submission Module',
                'alias' => 'PSM',
            ],
            [
                'name' => 'Block Leave Permit Submission Module',
                'alias' => 'BLSM',
            ],
            [
                'name' => 'Overtime Submission Module',
                'alias' => 'OSM',
            ],
        ];

        foreach ($refSubmissionType as $key => $value) {
            Ref_Submission_Type::create($value);
        }
    }
}
