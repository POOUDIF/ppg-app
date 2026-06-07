<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Agenda extends Model
{
    use SoftDeletes;

    protected $table = 'agenda';

    protected $fillable = [
        'judul', 'deskripsi', 'tujuan', 'tempat',
        'tgl_mulai', 'tgl_selesai',
        'penyelenggara_type', 'penyelenggara_id',
        'status', 'catatan_approver',
        'disetujui_oleh', 'tgl_disetujui', 'dibuat_oleh',
    ];

    protected $casts = [
        'tgl_mulai'    => 'date',
        'tgl_selesai'  => 'date',
        'tgl_disetujui'=> 'datetime',
    ];

    // ─── Relations ───────────────────────────────────────────────

    public function dokumentasi()
    {
        return $this->hasMany(AgendaDokumentasi::class, 'agenda_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(\App\User::class, 'dibuat_oleh');
    }

    public function approver()
    {
        return $this->belongsTo(\App\User::class, 'disetujui_oleh');
    }

    public function penyelenggara()
    {
        $map = [
            'daerah'   => WilayahDaerah::class,
            'desa'     => WilayahDesa::class,
            'kelompok' => WilayahKelompok::class,
        ];
        $class = $map[$this->penyelenggara_type] ?? null;
        return $class ? $class::find($this->penyelenggara_id) : null;
    }

    // ─── Status Helpers ──────────────────────────────────────────

    public function isDraft()     { return $this->status === 'draft'; }
    public function isDiajukan()  { return $this->status === 'diajukan'; }
    public function isDisetujui() { return $this->status === 'disetujui'; }
    public function isDitolak()   { return $this->status === 'ditolak'; }
    public function isSelesai()   { return $this->status === 'selesai'; }

    public function canEdit(): bool
    {
        return in_array($this->status, ['draft', 'ditolak']);
    }

    public function canSubmit(): bool { return $this->isDraft() || $this->isDitolak(); }
    public function canComplete(): bool { return $this->isDisetujui(); }

    // Siapa yang berhak approve agenda ini?
    public function approverLevel(): string
    {
        switch ($this->penyelenggara_type) {
            case 'kelompok': return 'desa';
            case 'desa':     return 'daerah';
            default:         return 'system';
        }
    }

    // ─── Scope ───────────────────────────────────────────────────

    public static function scopeForUser($query, $user)
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) return $query;

        if ($user->hasLevel('daerah') && $user->wilayah_id) {
            // Lihat semua agenda di daerahnya + agenda desa & kelompok bawahannya
            $desaIds = WilayahDesa::where('daerah_id', $user->wilayah_id)->pluck('id');
            $kelompokIds = WilayahKelompok::whereIn('desa_id', $desaIds)->pluck('id');
            return $query->where(function ($q) use ($user, $desaIds, $kelompokIds) {
                $q->where(fn($x) => $x->where('penyelenggara_type', 'daerah')->where('penyelenggara_id', $user->wilayah_id))
                  ->orWhere(fn($x) => $x->where('penyelenggara_type', 'desa')->whereIn('penyelenggara_id', $desaIds))
                  ->orWhere(fn($x) => $x->where('penyelenggara_type', 'kelompok')->whereIn('penyelenggara_id', $kelompokIds));
            });
        }

        if ($user->hasLevel('desa') && $user->wilayah_id) {
            $kelompokIds = WilayahKelompok::where('desa_id', $user->wilayah_id)->pluck('id');
            return $query->where(function ($q) use ($user, $kelompokIds) {
                $q->where(fn($x) => $x->where('penyelenggara_type', 'desa')->where('penyelenggara_id', $user->wilayah_id))
                  ->orWhere(fn($x) => $x->where('penyelenggara_type', 'kelompok')->whereIn('penyelenggara_id', $kelompokIds));
            });
        }

        if ($user->hasLevel('kelompok') && $user->wilayah_id) {
            return $query->where('penyelenggara_type', 'kelompok')
                         ->where('penyelenggara_id', $user->wilayah_id);
        }

        return $query->whereRaw('0 = 1');
    }

    // Agenda yang perlu di-approve oleh user ini
    public static function scopeNeedApproval($query, $user)
    {
        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return $query->where('status', 'diajukan');
        }

        if ($user->hasLevel('daerah') && $user->wilayah_id) {
            $desaIds = WilayahDesa::where('daerah_id', $user->wilayah_id)->pluck('id');
            return $query->where('status', 'diajukan')
                ->where(function ($q) use ($desaIds) {
                    $q->where(fn($x) => $x->where('penyelenggara_type', 'desa')->whereIn('penyelenggara_id', $desaIds));
                });
        }

        if ($user->hasLevel('desa') && $user->wilayah_id) {
            $kelompokIds = WilayahKelompok::where('desa_id', $user->wilayah_id)->pluck('id');
            return $query->where('status', 'diajukan')
                ->where(fn($q) => $q->where('penyelenggara_type', 'kelompok')->whereIn('penyelenggara_id', $kelompokIds));
        }

        return $query->whereRaw('0 = 1');
    }
}
