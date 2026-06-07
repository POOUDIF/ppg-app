<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SantriHistory extends Model
{
    protected $table = 'santri_history';

    protected $fillable = ['santri_id', 'field_changed', 'old_value', 'new_value', 'changed_by'];

    public function santri()
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\User::class, 'changed_by');
    }
}
