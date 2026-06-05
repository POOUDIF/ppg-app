<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DDeductMassLeave extends Model
{
    protected $guarded = [];
    protected $table = 'd_deduct_mass_leaves';

    public static function getUsedMassLeave($emp_leave_quota)
    {

        $used_mass_leave = DB::table(DB::raw('d_deduct_mass_leaves a'))
            ->joinSub($emp_leave_quota, 'b', function ($join) {
                $join->on('b.id', '=', 'a.id_d_emp_leave_quota');
            })
            ->groupBy('a.id_d_emp_leave_quota')
            ->select(DB::raw('a.id_d_emp_leave_quota, count(a.id) as used_mass_leave'));

        return $used_mass_leave;
    }

    public static function getUsedMassLeaveProfile($emp_leave_quota)
    {
        $used_mass_leave = DB::table(DB::raw('d_deduct_mass_leaves'))
            ->where('id_d_emp_leave_quota', $emp_leave_quota->id)
            ->groupBy('id_d_emp_leave_quota')
            ->first(DB::raw('count(id) as used_mass_leave'));

        if (!$used_mass_leave) {
            return 0;
        }
        return (int) $used_mass_leave->used_mass_leave;
    }
}
