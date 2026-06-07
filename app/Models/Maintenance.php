<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Maintenance extends Model
{
    protected $table = 'm_maintenance';

    protected $fillable = ['msg', 'status', 'type'];

    public static function getMsgMaintenanceShow()
    {
        return static::where('status', 'show')->orderBy('id', 'desc')->get();
    }
}
