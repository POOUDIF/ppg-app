<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;


class DSubmissionAttachment extends Model
{
    protected $guarded = [];
    protected $appends = ['url'];

    public function tEmployeeSubmision()
    {
        return $this->belongsTo(TEmployeeSubmission::class, 'id_submission', 'id');
    }

    public function getUrlAttribute()
    {

        return $this->name = Storage::url('public/uploads/submission/attach/' . $this->name);
    }

    protected static function booted()
    {
        static::deleting(function ($attach) {
            $filepath = 'public/uploads/submission/attach/' . $attach->name;
            // check on ftp
            if (Storage::disk('sftp')->exists($filepath)) {
                Storage::disk('sftp')->delete($filepath);
                return;
            }
            Storage::delete($filepath);
        });
    }
}
