<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['name', 'slug', 'level', 'is_system'];

    protected $casts = ['is_system' => 'boolean'];

    public function users()
    {
        return $this->hasMany(\App\User::class);
    }

    public static function getByLevel(string $level)
    {
        return static::where('level', $level)->get();
    }
}
