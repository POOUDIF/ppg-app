<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    protected $table = 'absensi';

    protected $fillable = ['kelompok_id', 'judul', 'tanggal', 'keterangan', 'dicatat_oleh'];

    protected $casts = ['tanggal' => 'date'];

    public function kelompok()
    {
        return $this->belongsTo(WilayahKelompok::class, 'kelompok_id');
    }

    public function detail()
    {
        return $this->hasMany(AbsensiDetail::class, 'absensi_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(\App\User::class, 'dicatat_oleh');
    }

    public function hadir()
    {
        return $this->hasMany(AbsensiDetail::class, 'absensi_id')->where('status', 'hadir');
    }

    public static function scopeForUser($query, $user)
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) return $query;

        if ($user->hasLevel('daerah') && $user->wilayah_id) {
            return $query->whereHas('kelompok.desa', fn($q) => $q->where('daerah_id', $user->wilayah_id));
        }

        if ($user->hasLevel('desa') && $user->wilayah_id) {
            return $query->whereHas('kelompok', fn($q) => $q->where('desa_id', $user->wilayah_id));
        }

        if ($user->hasLevel('kelompok') && $user->wilayah_id) {
            return $query->where('kelompok_id', $user->wilayah_id);
        }

        return $query->whereRaw('0 = 1');
    }
}
