<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgendaDokumentasi extends Model
{
    protected $table = 'agenda_dokumentasi';

    protected $fillable = ['agenda_id', 'file_path', 'file_type', 'keterangan', 'uploaded_by'];

    public function agenda()
    {
        return $this->belongsTo(Agenda::class, 'agenda_id');
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->file_path);
    }
}
