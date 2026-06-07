<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WilayahDaerah extends Model
{
    protected $table = 'wilayah_daerah';

    protected $fillable = ['kode', 'nama', 'alamat', 'created_by'];

    public function desa()
    {
        return $this->hasMany(WilayahDesa::class, 'daerah_id');
    }

    public function kelompok()
    {
        return $this->hasManyThrough(WilayahKelompok::class, WilayahDesa::class, 'daerah_id', 'desa_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    public static function scopeForUser($query, $user)
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) return $query;

        if ($user->hasLevel('daerah') && $user->wilayah_id) {
            return $query->where('id', $user->wilayah_id);
        }

        return $query->whereRaw('0 = 1');
    }
}
