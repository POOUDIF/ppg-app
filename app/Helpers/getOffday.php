<?php

use App\Models\Ref_Submission_Type;
use App\Models\RefHoliday;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

function getOffday($id_employee)
{
    $offday = null;
    $today = Carbon::now();
    // share if today is permit
    $permit = DB::table(DB::raw('t_employee_submissions a'))
        ->join(DB::raw('d_permits b'), 'a.id', '=', 'b.id_submission')
        ->where('a.status', 'approve')
        ->whereIn('b.id_permit_type', [3, 4])
        ->whereIn('a.id_submission_type', Ref_Submission_Type::select('id')->where('alias', 'PSM')->first())
        ->where('a.id_employee', $id_employee)
        ->where('b.from', '<=', $today->toDateString())
        ->where('b.until', '>=', $today->toDateString())
        ->first();
    if ($permit) $offday = array('event' => "Permit {$permit->code}", 'is_leave' => true, 'leave_period' =>  null);
    // share if today is leave day
    $leave = DB::table(DB::raw('t_employee_submissions a'))
        ->join(DB::raw('d_leaves b'), 'a.id', '=', 'b.id_submission')
        ->where('a.status', 'approve')
        ->whereIn('a.id_submission_type', Ref_Submission_Type::select('id')->where('alias', 'LSM')->first())
        ->where('a.id_employee', $id_employee)
        ->where('b.from', '<=', $today->toDateString())
        ->where('b.until', '>=', $today->toDateString())
        ->first();
    // dd($leave);
    if ($leave) $offday = array('event' => "Leave {$leave->code}, Enjoy your offday!", 'is_leave' => true, 'leave_period' =>  null);
    // share if today is sunday
    if ($today->dayOfWeek == Carbon::SUNDAY) $offday = array('event' => 'Happy Sunday!', 'is_leave' => false, 'leave_period' => null);
    // share if now is holiday
    $refHoliday = RefHoliday::where('date', Carbon::now()->toDateString())->first(['event', 'is_leave', 'leave_period']);
    if ($refHoliday) $offday = $refHoliday;

    return $offday;
}
