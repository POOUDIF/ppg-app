<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RefBranchLocation extends Model
{
    protected $guarded = [];
    protected $casts = [
        'is_active' => 'boolean'
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'id_branch');
    }

    public static function getLocation($param)
    {
        $self = Self::select('*')->with('branch');

        if ($param->search) {
            $id_branches = Branch::where('branch_name', 'like', '%' . $param->search . '%')->pluck('id');
            $self->whereIn('id_branch', $id_branches);
            $self->orWhere('ip', 'LIKE', '%' . $param->search . '%');
            $self->orWhere('lat', 'LIKE', '%' . $param->search . '%');
            $self->orWhere('lng', 'LIKE', '%' . $param->search . '%');
        }
        if ($param->sort) {
            return $self->orderBy($param->sort, $param->sortdir);
        }
        return $self->orderBy('created_at', 'desc');
    }
}
