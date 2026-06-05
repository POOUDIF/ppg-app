<?php

namespace App\Listeners;

use App\Events\OnLoggingActivity;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Models\TEmployeeSubmission;
use App\Models\DLeave;
use App\Models\DSubmissionApproval;
use Illuminate\Support\Facades\Mail;
use App\Notifications\ApprovalNotification;

class HandleAcceptHandoverLeave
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
        $submission = TEmployeeSubmission::where('id', $event->request->id_submission)->with('proposeemployee')->with('dleave')->first();
        DLeave::where('id_submission', $event->request->id_submission)->update(['approve_handover' => $event->request->boolean('status')]);
         //event activity log
         $subjectLog = $submission;
         $logMessage = "Leave handover has been accepted";
         $properties = ['key' => 'status', 'value' => 'success'];
         event(new OnLoggingActivity($event->logName, $logMessage, $subjectLog, $properties));

        DSubmissionApproval::where('id_submission', $event->request->id_submission)->update(['status' => 'submit']);
        $firstApprover = DSubmissionApproval::where('id_submission', $event->request->id_submission)->where('status', 'submit')->with('employee')->orderBy('idx', 'asc')->first();
        $mailApprover = $firstApprover->employee->email;
        $details = [
            'subject' => "Leave Approval {$submission->dleave->code}",
            'url'     => route('approval.leave.detail', $event->request->id_submission),
            'info_submission' => $submission->dleave,
            'proposeEmp' => $submission->proposeemployee->fullname,
            'submission_type' => 'Leave',
        ];

        $detailapprovers = [
            'doc_no'   => $submission->dleave->code,
            'type'     => "warning",
            'subject' => "New submission leave {$submission->dleave->code}. Click here for approve"
        ];

        $detailspropose = [
            'doc_no'   => $submission->dleave->code,
            'type'     => "info",
            'subject' => "Leave Approval {$submission->dleave->code} handover accepted",
            'message' => "Leave Approval {$submission->dleave->code} handover has accepted",
            'status_approver' => 'approve',
        ];

        //event activity log
        $logMessage = "leave approval has been sent to approver - {$firstApprover->employee->fullname}";
        $subjectLog = $submission;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($event->logName, $logMessage, $subjectLog, $properties));

        // notif ke user propose
        Mail::to($submission->proposeemployee->email)->send(new \App\Mail\NotifUserProposeMail($detailspropose));

        Mail::to($mailApprover)->send(new \App\Mail\ApprovalSubmissionMail($details));
        $firstApprover->employee->user->notify(new ApprovalNotification($detailapprovers, route('approval.leave.detail', $event->request->id_submission)));
    }
}
