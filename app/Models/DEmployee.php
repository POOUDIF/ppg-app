<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DEmployee extends Model
{
    protected $connection = 'mysql';
    protected $table = 'd_employee';
    protected $guarded = [];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }
}
