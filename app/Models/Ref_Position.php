<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Session;

class Ref_Position extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $connection = 'opis_db';
    protected $table = 'ref_positions';

    protected $fillable = ['position_name', 'id_department'];
    use SoftDeletes;

    public function department()
    {
        return $this->belongsTo(Department::class, 'id_department', 'id')->select('id', 'department_name', 'alias');
    }

    public function emp_history()
    {
        return $this->hasMany(Employee_History::class, 'id_position', 'id');
    }

    public function position_now()
    {
        return $this->hasOne(Employee_History::class, 'id_position')->select('id', 'id_employee', 'id_branch', 'id_position', 'branch_scope', 'year_started', 'year_finished')->where(function ($q) {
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

    public function positions_now()
    {
        return $this->hasMany(Employee_History::class, 'id_position')->select('id', 'id_employee', 'id_branch', 'id_position', 'branch_scope', 'year_started', 'year_finished')->where(function ($q) {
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

    public static function getRef_Positions($search = null)
    {
        $position = Self::select('*')
            ->orderBy('id', 'desc');

        if ($search) {
            $position->where('position_name', 'LIKE', '%' . $search . '%');
        }
        return $position;
    }


    public static function getPositions($param)
    {
        $self = Self::select('*')->with('department');

        if ($param->search) {
            $self->where('position_name', 'LIKE', '%' . $param->search . '%');
        }
        if ($param->sort) {
            return $self->orderBy($param->sort, $param->sortdir);
        }
        return $self->orderBy('created_at', 'desc');
    }

    protected static function booted()
    {
        static::deleting(function ($position) {
            if ($position->emp_history()->count() > 0) {
                $message = 'Cannot delete position because it has related employee history.';
                Session::flash('error', $message);
                return false;
            }
        });
    }
}
