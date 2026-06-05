<?php

namespace App\Listeners;

use App\Models\DPermit;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleInsertDPermit
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  object  $event
     * @return void
     */
    public function handle($event)
    {
        DPermit::create([
            'id_submission'    => $event->tEmployeeSubmission->id,
            'id_permit_type'   => $event->request->type,
            'from'             => $event->request->from,
            'until'            => $event->request->until,
            'reason'           => $event->request->reason,
            'time_in'          => $event->request->time_in ? Carbon::parse($event->request->time_in)->toTimeString() : null,
            'time_out'         => $event->request->time_out ? Carbon::parse($event->request->time_out)->toTimeString() : null,
        ]);
    }
}
