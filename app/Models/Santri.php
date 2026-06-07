<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Santri extends Model
{
    use SoftDeletes;

    protected $table = 'santri';

    protected $fillable = [
        'no_anggota', 'nik', 'nama', 'tempat_lahir', 'tgl_lahir',
        'jenis_kelamin', 'alamat', 'no_hp', 'foto', 'status',
        'kelompok_id', 'tgl_bergabung', 'catatan', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'tgl_lahir'     => 'date',
        'tgl_bergabung' => 'date',
    ];

    // ─── Relations ───────────────────────────────────────────────

    public function kelompok()
    {
        return $this->belongsTo(WilayahKelompok::class, 'kelompok_id');
    }

    public function history()
    {
        return $this->hasMany(SantriHistory::class, 'santri_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    // ─── Scopes ──────────────────────────────────────────────────

    public static function scopeForUser($query, $user)
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) return $query;

        if ($user->hasLevel('daerah') && $user->wilayah_id) {
            return $query->whereHas('kelompok.desa', function ($q) use ($user) {
                $q->where('daerah_id', $user->wilayah_id);
            });
        }

        if ($user->hasLevel('desa') && $user->wilayah_id) {
            return $query->whereHas('kelompok', function ($q) use ($user) {
                $q->where('desa_id', $user->wilayah_id);
            });
        }

        if ($user->hasLevel('kelompok') && $user->wilayah_id) {
            return $query->where('kelompok_id', $user->wilayah_id);
        }

        return $query->whereRaw('0 = 1');
    }

    // ─── Auto Generate No Anggota ────────────────────────────────

    public static function generateNoAnggota(): string
    {
        $prefix = 'PPG-' . Carbon::now()->format('Ymd') . '-';
        $last   = static::withTrashed()
            ->where('no_anggota', 'like', $prefix . '%')
            ->orderByDesc('no_anggota')
            ->value('no_anggota');

        $seq = $last ? (int) substr($last, -4) + 1 : 1;

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
