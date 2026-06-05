<?php

namespace App\Listeners;

use App\Models\DPermit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleUpdateDPermit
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
        DPermit::where('id_submission',$event->tEmployeeSubmission->id,)->update([
            'id_permit_type'   => $event->request->type,
            'from'             => $event->request->from,
            'until'            => $event->request->until,
            'reason'           => $event->request->reason,
            'time_in'          => $event->request->time_in,
            'time_out'         => $event->request->time_out,
        ]);
    }
}
