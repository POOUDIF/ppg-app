<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee_History extends Model
{
    protected $connection = 'opis_db';
    protected $table = 'emp_history';
    protected $guarded = [];

    protected $appends = ['can'];
    protected $casts = [
        'branch_scope' => 'array',
    ];

    public static $withoutAppends = false;



    public function branch()
    {
        return $this->belongsTo(Branch::class, 'id_branch', 'id')->select('id', 'branch_name', 'is_head');
    }

    public function position()
    {
        return $this->belongsTo(Ref_Position::class, 'id_position', 'id')->select('id', 'id_department', 'position_name');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    public static function position_now()
    {
        return self::select('id', 'id_employee', 'id_branch', 'id_position', 'year_started', 'year_finished', 'branch_scope')
            ->where(function ($q) {
                $q->where(function ($query) {
                    $query->where('year_started', '<=', Carbon::now()->toDateString())
                        ->where('year_finished', '>=', Carbon::now()->toDateString());
                })
                    ->orWhere(function ($query) {
                        $query->where('year_started', '<=', Carbon::now()->toDateString())
                            ->where('year_finished', null);
                    });
            });
    }

    public function getCanAttribute()
    {
        if (self::$withoutAppends) {
            return [];
        }

        return [
            'update' => auth()->user()->can('update', $this),
            'delete' => auth()->user()->can('delete', $this)
        ];
    }
}
