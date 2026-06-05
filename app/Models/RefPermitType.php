<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;;

class RefPermitType extends Model
{
    use SoftDeletes;
    protected $table = 'ref_permit_type';
    protected $guarded = [];
}
