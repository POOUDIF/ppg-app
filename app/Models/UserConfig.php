<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class UserConfig extends Model
{

    protected $connection = 'mysql';
    protected $table = 'user_config';

    protected $guarded = [];

    protected $casts = [
        'is_first_time' => 'boolean',
    ];

    protected $hidden = ['photo'];

    protected $appends = ['photo_url'];

    public function getPhotoUrlAttribute()
    {
        if ($this->photo) {
            return Storage::url($this->photo);
        }
    }
}
