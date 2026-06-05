<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WarningLetterCategory extends Model
{
    use SoftDeletes;

    protected $guarded = [];
    use \Staudenmeir\LaravelAdjacencyList\Eloquent\HasRecursiveRelationships;

    public function getLocalKeyName()
    {
        return 'id';
    }

    public function getParentKeyName()
    {
        return 'id_parent';
    }

    public function getDepthName()
    {
        return 'depth';
    }

    public static function getWLCategoty($param)
    {
        $self = Self::select('*')->with('parent');

        if ($param->search) {
            $self->where('name', 'LIKE', '%' . $param->search . '%');
            $self->orWhere('active_month', 'LIKE', '%' . $param->search . '%');
        }
        if ($param->sort) {
            return $self->orderBy($param->sort, $param->sortdir);
        }
        return $self->orderBy('created_at', 'desc');
    }
}
