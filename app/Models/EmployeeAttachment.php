<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class EmployeeAttachment extends Model
{
    protected $table = 'd_employee_attachment';
    protected $guarded = [];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    protected static function booted()
    {
        static::deleting(function ($attach) {
            $filepath = 'public/uploads/employee/attach/' . $attach->name;
            // check on ftp
            if (Storage::disk('sftp')->exists($filepath)) {
                Storage::disk('sftp')->delete($filepath);
                return;
            }
            Storage::delete($filepath);
        });
    }
}
