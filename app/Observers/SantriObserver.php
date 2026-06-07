<?php

namespace App\Observers;

use App\Models\Santri;
use App\Models\SantriHistory;

class SantriObserver
{
    // Field yang dicatat saat berubah
    private $trackedFields = [
        'nama', 'nik', 'tempat_lahir', 'tgl_lahir', 'jenis_kelamin',
        'alamat', 'no_hp', 'status', 'kelompok_id', 'tgl_bergabung',
    ];

    public function updating(Santri $santri)
    {
        $changed = $santri->getDirty();

        foreach ($this->trackedFields as $field) {
            if (array_key_exists($field, $changed)) {
                SantriHistory::create([
                    'santri_id'     => $santri->id,
                    'field_changed' => $field,
                    'old_value'     => $santri->getOriginal($field),
                    'new_value'     => $changed[$field],
                    'changed_by'    => auth()->id(),
                ]);
            }
        }
    }
}
