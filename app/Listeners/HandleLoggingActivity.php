<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleLoggingActivity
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
        $activity = activity($event->logName)
            ->causedBy(auth()->user())
            ->withProperties($event->properties == null ? $event->properties :  [$event->properties['key'] => $event->properties['value']]);

        if ($event->subject) {
            $activity->performedOn($event->subject)
                ->log($event->logMessage);
        } else {
            $activity->log($event->logMessage);
        }
    }
}
