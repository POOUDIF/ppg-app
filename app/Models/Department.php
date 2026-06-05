<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Session;

class Department extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $connection = 'opis_db';

    protected $table = 'm_departments';

    protected $fillable = ['department_name', 'alias'];
    use SoftDeletes;

    public function position()
    {
        return $this->hasMany(Ref_Position::class, 'id_department', 'id');
    }


    public static function getDepartments($param)
    {
        $self = Self::select('*');

        if ($param->search) {
            $self->where('department_name', 'LIKE', '%' . $param->search . '%');
        }
        if ($param->sort) {
            return $self->orderBy($param->sort, $param->sortdir);
        }
        return $self->orderBy('created_at', 'desc');
    }

    protected static function booted()
    {
        static::deleting(function ($position) {
            if ($position->position()->count() > 0) {
                $message = 'Cannot delete department because it has related position.';
                Session::flash('error', $message);
                return false;
            }
        });
    }
}
