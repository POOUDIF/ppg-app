<?php

namespace App\Services\SubAgenda;

use App\Models\DEmpSubAgenda;
use App\Models\DEmployeeAgenda;
use Illuminate\Http\Request;

/**
 * Sub-agenda service for non-AHO positions.
 * Only title and description are validated; HOPES columns remain null.
 */
class SubAgendaService implements SubAgendaServiceInterface
{
    public function store(Request $request, DEmployeeAgenda $agenda): DEmpSubAgenda
    {
        $request->validate([
            'title' => 'required',
        ]);

        return DEmpSubAgenda::create([
            'id_emp_agenda' => $agenda->id,
            'title'         => $request->input('title'),
        ]);
    }

    public function update(Request $request, DEmpSubAgenda $subAgenda): DEmpSubAgenda
    {
        $rules = ['title' => 'required'];
        if ($request->input('time_out') !== null) {
            $rules['description'] = 'required';
        }

        $request->validate($rules);

        $subAgenda->update([
            'title'       => $request->input('title'),
            'description' => $request->input('description'),
        ]);

        $subAgenda->refresh();
        return $subAgenda;
    }
}
