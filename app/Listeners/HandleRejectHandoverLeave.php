<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Models\TEmployeeSubmission;
use Illuminate\Support\Facades\Mail;
use App\Events\OnLoggingActivity;


class HandleRejectHandoverLeave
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
        TEmployeeSubmission::where('id', $event->request->id_submission)->update(['status' => 'edit']);

        $submission = TEmployeeSubmission::where('id', $event->request->id_submission)->with('proposeemployee')->with('dleave')->first();
        $detailspropose = [
            'doc_no'   => $submission->dleave->code,
            'type'     => "danger",
            'subject' => "Leave Approval {$submission->dleave->code} handover rejected",
            'message' => "Leave Approval {$submission->dleave->code} handover has rejected and sent back to draft",
            'status_approver' => 'reject',
        ];

        $subjectLog = $submission;
        $logMessage = "leave handover has been rejected";
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($event->logName, $logMessage, $subjectLog, $properties));

        // notif ke user propose
        Mail::to($submission->proposeemployee->email)->send(new \App\Mail\NotifUserProposeMail($detailspropose));
    }
}
