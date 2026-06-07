<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WilayahDesa extends Model
{
    protected $table = 'wilayah_desa';

    protected $fillable = ['daerah_id', 'kode', 'nama', 'alamat', 'created_by'];

    public function daerah()
    {
        return $this->belongsTo(WilayahDaerah::class, 'daerah_id');
    }

    public function kelompok()
    {
        return $this->hasMany(WilayahKelompok::class, 'desa_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    public static function scopeForUser($query, $user)
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) return $query;

        if ($user->hasLevel('daerah') && $user->wilayah_id) {
            $daerah = WilayahDaerah::find($user->wilayah_id);
            return $daerah ? $query->where('daerah_id', $daerah->id) : $query->whereRaw('0 = 1');
        }

        if ($user->hasLevel('desa') && $user->wilayah_id) {
            return $query->where('id', $user->wilayah_id);
        }

        return $query->whereRaw('0 = 1');
    }
}
