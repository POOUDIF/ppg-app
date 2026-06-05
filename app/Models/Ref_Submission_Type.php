<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ref_Submission_Type extends Model
{
    //
    use SoftDeletes;

    protected $table = 'ref_submission_type';
    protected $guarded = [];
    protected $casts = [
        'is_payment' => 'boolean',
    ];

    public static function getRef_Submission_Type($param)
    {
        $submission_type = Self::select('*');

        if ($param->search) {
            $submission_type->where('name', 'LIKE', '%' . $param->search . '%');
            $submission_type->orWhere('alias', 'LIKE', '%' . $param->search . '%');
        }
        if ($param->sort) {
            return $submission_type->orderBy($param->sort, $param->sortdir);
        }
        return $submission_type->orderBy('created_at', 'desc');
    }

    public function setAliasAttribute($value)
    {
        $this->attributes['alias'] = strtoupper($value);
    }
}
