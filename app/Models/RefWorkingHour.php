<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class RefWorkingHour extends Model
{
    use SoftDeletes;

    protected $guarded = [];
    protected $casts = [
        'holiday_rule' => 'boolean',
        'time_in' => 'datetime:H:i',
        'time_out' => 'datetime:H:i',
        'working_days' => 'array',
        'selected_for' => 'array',
        'active' => 'boolean',
    ];

    protected $appends = ['describe_days', 'selected_for_label'];
    protected $with = ['whOpt'];

    public function whOpt()
    {
        return $this->hasOne(RefWorkingHourOpt::class, 'id', 'id_wh_opt')->select('id', 'name', 'route');
    }

    public static function getWorkingHours($param)
    {
        $self = Self::select('*');

        if ($param->search) {
            $self->where('name', 'LIKE', '%' . $param->search . '%');
        }
        if ($param->sort) {
            return $self->orderBy($param->sort, $param->sortdir);
        }
        return $self->orderBy('created_at', 'desc');
    }

    public function getDescribeDaysAttribute()
    {
        return describe_days($this->working_days);
    }

    public function getSelectedForLabelAttribute()
    {
        // for id 1 All
        if ($this->id_wh_opt == 1) {
            return collect(array(['name' => 'All']));
        }
        // for id 2 Branch
        if ($this->selected_for && $this->id_wh_opt == 2) {
            return Branch::whereIn('id', $this->selected_for)->get(DB::raw('branch_name as name'));
        }
        // for id 3 Department
        if ($this->selected_for && $this->id_wh_opt == 3) {
            return Department::whereIn('id', $this->selected_for)->get(DB::raw('department_name as name'));
        }
        // for id 4 Department
        if (
            $this->selected_for && $this->id_wh_opt == 4
        ) {
            return Ref_Position::whereIn('id', $this->selected_for)->get(DB::raw('position_name as name'));
        }
    }
}
