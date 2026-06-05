<?php

namespace App\Listeners;

use App\Models\DOvertime;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleInsertDOvertime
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
        DOvertime::create([
            'id_submission'             => $event->tEmployeeSubmission->id,
            'id_overtime_type'          =>  $event->request->type,
            'members'                   =>  $event->request->members,
            'date_range'                =>  $event->request->date_range,
            'detail'                    =>  $event->request->detail,
            'purpose'                    =>  $event->request->purpose,
        ]);
    }
}
