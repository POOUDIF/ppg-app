<?php

namespace App\Listeners;

use App\Events\OnSubAgendaCompleted;
use App\Jobs\PostToHopesJob;
use App\Models\DEmployeeAgenda;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SyncToHopesHdlr
{
    public function __construct() {}

    public function handle(OnSubAgendaCompleted $event)
    {
        $subAgenda = $event->subAgenda;

        // Only sync if HOPES-required fields are present
        if (empty($subAgenda->ppk) || empty($subAgenda->cix_no)) {
            Log::channel('daily')->debug('HOPES sync skipped: missing ppk or cix_no.', [
                'sub_agenda_id' => $subAgenda->id,
                'ppk'           => $subAgenda->ppk,
                'cix_no'        => $subAgenda->cix_no,
            ]);
            return;
        }

        // main_cd and sub_cd are required by HOPES API; null values must be recorded
        // as 'failed' so admins can identify and fix them manually.
        if (empty($subAgenda->main_cd) || empty($subAgenda->sub_cd)) {
            Log::channel('daily')->warning('HOPES sync skipped: missing main_cd or sub_cd.', [
                'sub_agenda_id' => $subAgenda->id,
                'ppk'           => $subAgenda->ppk,
                'main_cd'       => $subAgenda->main_cd,
                'sub_cd'        => $subAgenda->sub_cd,
            ]);

            $subAgenda->update([
                'hopes_sync_status' => 'failed',
                'hopes_response'    => json_encode([
                    'error'   => 'Sync aborted: missing main_cd or sub_cd.',
                    'main_cd' => $subAgenda->main_cd,
                    'sub_cd'  => $subAgenda->sub_cd,
                ]),
                'hopes_synced_at' => Carbon::now(),
            ]);

            return;
        }

        $agenda = DEmployeeAgenda::where('id', $subAgenda->id_emp_agenda)
            ->with('employee')
            ->first();

        if (!$agenda || !$agenda->employee) {
            Log::channel('daily')->warning('HOPES sync skipped: agenda or employee not found.', [
                'sub_agenda_id' => $subAgenda->id,
                'id_emp_agenda' => $subAgenda->id_emp_agenda,
            ]);
            return;
        }

        $employee = $agenda->employee;

        // Use actual check-out time as the visit timestamp; fall back to now if missing.
        $visitTime = $subAgenda->time_out
            ? Carbon::parse($subAgenda->time_out)
            : Carbon::now();

        $registDt = $visitTime->format('Y-m-d');
        $registTm = $visitTime->format('H:i:s');
        $opNo = $employee->nik;
        $opNm = $employee->fullname;

        $encryptionKey = config('hopes.encryption_key');
        $signatureRaw = $subAgenda->ppk . $registDt . $registTm . $opNo . $encryptionKey;
        $signature = strtoupper(sha1($signatureRaw));

        // Use check-out photo URL as the OPIS file_name sent to HOPES.
        // Falls back to empty string for legacy records without a photo.
        $fileUrlForHopes = '';
        if (!empty($subAgenda->file_out)) {
            $fileUrlForHopes = route('agenda.public-image', [
                'idAgenda' => $subAgenda->id_emp_agenda,
                'filename' => $subAgenda->file_out,
            ]);
        }

        $payload = [
            'ppk'        => $subAgenda->ppk,
            'cix_no'     => $subAgenda->cix_no,
            'regist_dt'  => $registDt,
            'regist_tm'  => $registTm,
            'op_no'      => $opNo,
            'op_nm'      => $opNm,
            'main_cd'    => $subAgenda->main_cd,
            'sub_cd'     => $subAgenda->sub_cd,
            'conts'      => $subAgenda->description ?? $subAgenda->title,
            'promDt'     => $subAgenda->prom_dt ? $subAgenda->prom_dt->format('Y-m-d') : '',
            'file_name'  => $fileUrlForHopes,
            'signature'  => $signature,
        ];

        PostToHopesJob::dispatch($subAgenda, $payload);
    }
}
