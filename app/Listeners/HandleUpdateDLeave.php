<?php

namespace App\Listeners;

use App\Models\DLeave;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleUpdateDLeave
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
        //
        // dd($event);
        DLeave::where('id_submission', $event->tEmployeeSubmission->id,)->update([
            'id_ref_leave_type'         =>  $event->request->type,
            'id_d_emp_leave_quota'      =>  $event->request->emp_leave_quota,
            'handover'                  =>  $event->request->handover,
            'from'                      =>  $event->request->from,
            'until'                     =>  $event->request->until,
            'reason'                    =>  $event->request->reason,
            'use'                       =>  $event->request->use,
            'others'                    =>  $event->request->others,
            'status_bl'                 =>  $event->request->boolean('status_bl'),
        ]);
    }
}
