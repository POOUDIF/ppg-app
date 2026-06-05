<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ReqUpdateAttendance extends Model
{
    protected $guarded = [];
    protected $casts = [
        'is_active' => 'boolean',
        'check_in' => 'datetime:H:i',
        'check_out' => 'datetime:H:i',
    ];
    protected $appends = ['url', 'is_proposed'];

    public function getIsProposedAttribute()
    {
        return $this->status != 'reject';
    }

    public function getUrlAttribute()
    {

        return Storage::url('public/uploads/employee/attendance/attach/' . $this->attachment);
    }
}
