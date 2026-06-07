<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WilayahKelompok extends Model
{
    protected $table = 'wilayah_kelompok';

    protected $fillable = ['desa_id', 'kode', 'nama', 'alamat', 'created_by'];

    public function desa()
    {
        return $this->belongsTo(WilayahDesa::class, 'desa_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    public static function scopeForUser($query, $user)
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) return $query;

        if ($user->hasLevel('daerah') && $user->wilayah_id) {
            return $query->whereHas('desa', function ($q) use ($user) {
                $q->where('daerah_id', $user->wilayah_id);
            });
        }

        if ($user->hasLevel('desa') && $user->wilayah_id) {
            return $query->where('desa_id', $user->wilayah_id);
        }

        if ($user->hasLevel('kelompok') && $user->wilayah_id) {
            return $query->where('id', $user->wilayah_id);
        }

        return $query->whereRaw('0 = 1');
    }
}
