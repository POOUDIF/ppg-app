<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RefLeaveType extends Model
{
    use SoftDeletes;

    protected $table = 'ref_leave_types';
    protected $guarded = [];

}
