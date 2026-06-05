<?php

namespace Tests\Unit;

use App\Models\DEmployeeAttendance;
use App\Models\RefWorkingHour;
use App\User;
use Carbon\Carbon;
use Tests\TestCase;

class TestAttendanceDatetime extends TestCase
{
    public function testCheckIn()
    {
        $now = Carbon::today()->setTime(8, 30, 0);
        $update = DEmployeeAttendance::updateOrCreate(
            ['id_employee' => 59, 'attendance_date' => Carbon::today()->toDateString()],
            [
                'id_employee'               => 59,
                'id_ref_working_hour'       => 1,
                'id_type'                   => 3,
                'id_ref_branch_location'    => 1,
                'lat_in'                    => '-6.2062592',
                'lng_in'                    => '106.8302336',
                'file_in'                   => null,
                'attendance_date'           => Carbon::today()->toDateString(),
                'check_in'                  => $now->format('H:i:s'),
                'check_in_datetime'         => $now,
            ]
        );
        $this->assertEquals($now, $update->check_in_datetime);
    }

    public function testCheckOutNextDay()
    {
        $tomorrow = Carbon::today()->addDay()->setTime(1, 0, 0);
        $dEmployeeAttendance = DEmployeeAttendance::where('id_employee', 59)->orderBy('id', 'desc')->first();
        $dEmployeeAttendance->check_out = $tomorrow->format('H:i:s');
        $dEmployeeAttendance->check_out_datetime = $tomorrow;
        $dEmployeeAttendance->id_type = 9;
        $dEmployeeAttendance->id_ref_branch_location = 1;
        $dEmployeeAttendance->lat_out = '-6.2062592';
        $dEmployeeAttendance->lng_out = '106.8302336';
        $dEmployeeAttendance->save();

        $this->assertEquals($tomorrow, $dEmployeeAttendance->check_out_datetime);
    }

    public function testComeInLate()
    {
        $attendance = DEmployeeAttendance::where('id_employee', 59)->orderBy('id', 'desc')->first();
        $this->assertEquals('30', $attendance->late_in);
    }

    public function testEarlyOut()
    {
        $attendance = DEmployeeAttendance::where('id_employee', 59)->orderBy('id', 'desc')->first();
        $this->assertEquals('30', $attendance->early_out);
    }

    // public function testOvertime()
    // {
    //     $wh = RefWorkingHour::first();
    //     $attendance = DEmployeeAttendance::where('id_employee', 59)->orderBy('id', 'desc')->first();
    //     $this->assertEquals('480 Minutes', $attendance->overtime);
    // }
}
