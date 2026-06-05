<?php

namespace App\Services\SubAgenda;

use App\Events\OnSubAgendaCompleted;
use App\Models\DEmpSubAgenda;
use App\Models\DEmployeeAgenda;
use Illuminate\Http\Request;

/**
 * Sub-agenda service for AHO positions (defined in config/hopes.php → positions).
 * Validates and stores HOPES fields: ppk, cix_no, main_cd, sub_cd, prom_dt.
 * Changes to critical fields after a successful sync trigger a re-sync.
 */
class AHOSubAgendaService implements SubAgendaServiceInterface
{
    private function hopesRules(): array
    {
        return [
            'ppk'     => 'required|string',
            'cix_no'  => 'required|string',
            'cust_nm' => 'nullable|string',
            'main_cd' => 'required|string',
            'sub_cd'  => 'required|string',
            'prom_dt' => 'nullable|date|required_if:sub_cd,100',
        ];
    }

    private function hopesMessages(): array
    {
        return [
            'main_cd.required' => 'The Status Kunjungan field is required.',
            'sub_cd.required'  => 'The Sub Status field is required.',
        ];
    }

    public function store(Request $request, DEmployeeAgenda $agenda): DEmpSubAgenda
    {
        $request->validate(
            array_merge(['title' => 'required'], $this->hopesRules()),
            $this->hopesMessages()
        );

        return DEmpSubAgenda::create([
            'id_emp_agenda' => $agenda->id,
            'title'         => $request->input('title'),
            'ppk'           => $request->input('ppk'),
            'cix_no'        => $request->input('cix_no'),
            'cust_nm'       => $request->input('cust_nm'),
            'main_cd'       => $request->input('main_cd', '10'),
            'sub_cd'        => $request->input('sub_cd'),
            'prom_dt'       => $request->input('prom_dt'),
        ]);
    }

    public function update(Request $request, DEmpSubAgenda $subAgenda): DEmpSubAgenda
    {
        $baseRules = $request->input('time_out') !== null
            ? ['title' => 'required', 'description' => 'required']
            : ['title' => 'required'];

        $request->validate(
            array_merge($baseRules, $this->hopesRules()),
            $this->hopesMessages()
        );

        $hopesFields = [
            'ppk'     => $request->input('ppk'),
            'cix_no'  => $request->input('cix_no'),
            'cust_nm' => $request->input('cust_nm'),
            'main_cd' => $request->input('main_cd'),
            'sub_cd'  => $request->input('sub_cd'),
            'prom_dt' => $request->input('prom_dt'),
        ];

        // If PPK is explicitly cleared, reset all HOPES sync state.
        if (empty($hopesFields['ppk'])) {
            $hopesFields['hopes_sync_status'] = null;
            $hopesFields['hopes_response']    = null;
            $hopesFields['hopes_synced_at']   = null;
        }

        // Snapshot critical fields before update to detect changes that require re-sync.
        $criticalBefore = $this->snapshotCriticalFields($subAgenda);

        $subAgenda->update(array_merge([
            'title'       => $request->input('title'),
            'description' => $request->input('description'),
        ], $hopesFields));

        $subAgenda->refresh();

        $criticalAfter = $this->snapshotCriticalFields($subAgenda);
        $hasChanged    = $criticalBefore !== $criticalAfter;

        // Re-sync to HOPES if: checked-out, PPK+CIX present, not already pending,
        // and either never synced or a critical field changed.
        if (
            $subAgenda->time_out !== null
            && !empty($subAgenda->ppk)
            && !empty($subAgenda->cix_no)
            && $subAgenda->hopes_sync_status !== 'pending'
            && ($subAgenda->hopes_sync_status !== 'success' || $hasChanged)
        ) {
            $subAgenda->update(['hopes_sync_status' => 'pending']);
            event(new OnSubAgendaCompleted($subAgenda));
        }

        return $subAgenda;
    }

    private function snapshotCriticalFields(DEmpSubAgenda $subAgenda): array
    {
        return [
            'ppk'         => $subAgenda->ppk,
            'cix_no'      => $subAgenda->cix_no,
            'main_cd'     => $subAgenda->main_cd,
            'sub_cd'      => $subAgenda->sub_cd,
            'prom_dt'     => $subAgenda->prom_dt ? $subAgenda->prom_dt->format('Y-m-d') : null,
            'description' => $subAgenda->description,
        ];
    }
}
