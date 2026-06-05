<?php

namespace Tests\Unit;

use App\Console\Commands\CreateDefaultAttendance;
use App\Models\Employee;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class CreateEmpLeaveQuotaTest extends TestCase
{
    /**
     * A basic unit test example.
     *
     * @return void
     */
    public function testCreate()
    {
        $employee = Employee::find(184);
        $getEmployeeLeaveQuotas = getEmployeeLeaveQuotas($employee->id);
        if (Carbon::parse($getEmployeeLeaveQuotas['empLeaveQuota']->expired_date)->equalTo(CarbonImmutable::today())) {
            $this->assertTrue(true);
            $createDefaultAttendance = new CreateDefaultAttendance;
            $createDefaultAttendance->createEmpLeaveQuota($employee, $getEmployeeLeaveQuotas);
        }
    }
}
