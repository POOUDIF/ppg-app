<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Session;

class Branch extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $connection = 'opis_db';

    protected $table = 'm_branches';

    protected $fillable = ['branch_name', 'is_head'];

    protected $casts = [
        'is_head' => 'boolean',
    ];

    use SoftDeletes;

    public function employee()
    {
        return $this->hasMany(Employee::class);
    }

    public function emp_history()
    {
        return $this->hasMany(Employee_History::class, 'id_branch', 'id');
    }

    public static function getBranches($param)
    {
        $self = Self::select('*');

        if ($param->search) {
            $self->where('branch_name', 'LIKE', '%' . $param->search . '%');
        }
        if ($param->sort) {
            return $self->orderBy($param->sort, $param->sortdir);
        }
        return $self->orderBy('created_at', 'desc');
    }

    protected static function booted()
    {
        static::deleting(function ($branch) {
            if ($branch->emp_history()->count() > 0) {
                $message = 'Cannot delete department because it has related employee history.';
                Session::flash('error', $message);
                return false;
            }
            if ($branch->employee()->count() > 0) {
                $message = 'Cannot delete department because it has related employee.';
                Session::flash('error', $message);
                return false;
            }
        });
    }
}
