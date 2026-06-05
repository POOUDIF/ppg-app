<?php

namespace Tests\Unit;

use App\Models\Employee;
use App\User;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class HelperFindWhTest extends TestCase
{
    private $refWorkingHours = [];
    private $saturday, $monday;

    public function __construct()
    {
        parent::__construct();
        $this->refWorkingHours = new Collection([
            (object)[
                'id' => 1,
                'working_days' => [1, 2, 3, 4, 5],
                'selected_for' => [1],
                'id_wh_opt' => 2,
            ],
            (object)[
                'id' => 2,
                'working_days' => [1, 2, 3, 4, 5],
                'selected_for' => [5, 11, 17, 18, 19, 20, 21, 22],
                'id_wh_opt' => 3,
            ],
            (object)[
                'id' => 3,
                'working_days' => [6],
                'selected_for' => [5, 11, 17, 18, 19, 20, 21, 22],
                'id_wh_opt' => 3,
            ],
            (object)[
                'id' => 4,
                'working_days' => [1, 2, 3, 4, 5, 6, 0],
                'selected_for' => [86, 53, 52],
                'id_wh_opt' => 4,
            ],
            (object)[
                'id' => 5,
                'working_days' => [6],
                'selected_for' => [6],
                'id_wh_opt' => 3,
            ],
        ]);

        $this->saturday = \Carbon\CarbonImmutable::parse('2023-04-15');
        $this->monday = \Carbon\CarbonImmutable::parse('2023-04-17');
    }

    public function testFindDriverWh()
    {
        // ade jaelani driver
        $employee = Employee::with(['position_now' => function ($query) {
            $query->with('position');
        }])->find(490);

        $filteredWh = findWh($this->refWorkingHours, $this->saturday, $employee->position_now->id_branch, $employee->position_now->position->id_department, $employee->position_now->id_position);
        // dd($filteredWh);
        $this->assertEquals($filteredWh, (object)[
            'id' => 4,
            'working_days' => [1, 2, 3, 4, 5, 6, 0],
            'selected_for' => [86, 53, 52],
            'id_wh_opt' => 4,
        ], 'find on weekend');

        $filteredWh = findWh($this->refWorkingHours, $this->monday, $employee->position_now->id_branch, $employee->position_now->position->id_department, $employee->position_now->id_position);
        // dd($filteredWh);
        $this->assertEquals($filteredWh, (object)[
            'id' => 4,
            'working_days' => [1, 2, 3, 4, 5, 6, 0],
            'selected_for' => [86, 53, 52],
            'id_wh_opt' => 4,
        ], 'find on weekday');
    }

    public function testFindDepartmentWh()
    {
        $employee = Employee::with(['position_now' => function ($query) {
            $query->with('position');
        }])->find(19);
        $filteredWh = findWh($this->refWorkingHours, $this->saturday, $employee->position_now->id_branch, $employee->position_now->position->id_department, $employee->position_now->id_position);
        // dd($filteredWh);
        $this->assertEquals($filteredWh, (object)[
            'id' => 5,
            'working_days' => [6],
            'selected_for' => [6],
            'id_wh_opt' => 3,
        ], 'find on weekend');

        $filteredWh = findWh($this->refWorkingHours, $this->monday, $employee->position_now->id_branch, $employee->position_now->position->id_department, $employee->position_now->id_position);
        // dd($filteredWh);
        $this->assertEquals($filteredWh, (object)[
            'id' => 1,
            'working_days' => [1, 2, 3, 4, 5],
            'selected_for' => [1],
            'id_wh_opt' => 2,
        ], 'find on weekday');
    }


    public function testFindBranchHoWh()
    {
        $day = \Carbon\CarbonImmutable::parse('2023-04-15');
        // 
        $employee = Employee::with(['position_now' => function ($query) {
            $query->with('position');
        }])->find(59);
        $filteredWh = findWh($this->refWorkingHours, $this->saturday, $employee->position_now->id_branch, $employee->position_now->position->id_department, $employee->position_now->id_position);
        $this->assertEquals($filteredWh, null, 'find on weekend');

        $filteredWh = findWh($this->refWorkingHours, $this->monday, $employee->position_now->id_branch, $employee->position_now->position->id_department, $employee->position_now->id_position);
        // dd($filteredWh);
        $this->assertEquals($filteredWh, (object)[
            'id' => 1,
            'working_days' => [1, 2, 3, 4, 5],
            'selected_for' => [1],
            'id_wh_opt' => 2,
        ], 'find on weekday');
    }
}
