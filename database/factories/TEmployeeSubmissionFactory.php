<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\TEmployeeSubmission;
use Faker\Generator as Faker;

$factory->define(TEmployeeSubmission::class, function (Faker $faker) {
    return [
        'id_submission_type' => $faker->numberBetween(1, 4),
        'id_employee' => $faker->numberBetween(56, 59),
        'status' => 'edit',
    ];
});
