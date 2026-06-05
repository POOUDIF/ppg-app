<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AppConfig extends Model
{
    protected $guarded = [];
    protected $casts = [
        'annual_leave_position' => 'array',
        'agenda_branch_rule' => 'array',
        'agenda_position_rule' => 'array',
        'wl_exclude_employee' => 'array',
        'wl_auto_publish_and_send_email' => 'boolean',
        'overtime_employee_position' => 'array',
    ];
}
