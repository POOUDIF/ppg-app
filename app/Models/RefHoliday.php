<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RefHoliday extends Model
{
    use SoftDeletes;

    protected $guarded = [];
    protected $casts = [
        'is_leave' => 'boolean'
    ];


    public static function getHolidays($param)
    {
        $self = Self::select('*');

        if ($param->search) {
            $self->where('date', 'LIKE', '%' . $param->search . '%');
            $self->orWhere('event', 'LIKE', '%' . $param->search . '%');
        }
        if ($param->selectedYear) {
            $self->where('year', $param->selectedYear);
        }
        if ($param->sort) {
            return $self->orderBy($param->sort, $param->sortdir);
        }
        return $self->orderBy('created_at', 'desc');
    }

    public static function getUsedMassLeave()
    {
        $self = DB::table(DB::raw('ref_holidays a'))
            ->select(DB::raw('a.*'))
            ->join(DB::raw('ref_annual_periods as b'), 'b.id', '=', 'a.leave_period')
            ->where('b.start_date', '<', Carbon::now()->isoFormat('YYYY-MM-DD'))
            ->where('b.expired_date', '>', Carbon::now()->isoFormat('YYYY-MM-DD'))
            ->where('a.is_leave', 1)
            ->whereNull('a.deleted_at')->get();

        return $self->count();
    }

    public static function getUsedMassLeaveReport($year_period)
    {
        $self = DB::table(DB::raw('ref_holidays a'))
            ->select(DB::raw('a.*'))
            ->join(DB::raw('ref_annual_periods as b'), 'b.id', '=', 'a.leave_period')
            ->where('b.year', $year_period)
            ->where('a.is_leave', 1)
            ->whereNull('a.deleted_at')->get();

        return $self->count();
    }
}
