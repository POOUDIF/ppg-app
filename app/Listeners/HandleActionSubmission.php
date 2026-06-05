<?php

namespace App\Listeners;

use App\AppConfig;
use App\Events\OnLoggingActivity;
use App\Models\DDeductMassLeave;
use App\Models\DEmployeeAttendance;
use App\Models\DEmployeeLeaveQuota;
use App\Models\DLeave;
use App\Models\DSubmissionApproval;
use App\Models\DPermit;
use App\Notifications\ApprovalNotification;
use Carbon\Carbon;
use ExpoSDK\Expo;
use ExpoSDK\ExpoMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

class HandleActionSubmission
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
        $appConfig = AppConfig::first();

        if ($event->info['type'] == 'Unlock Block Leave') {
            $doc_no = $event->info['detail']->title;
        } else {
            $doc_no = $event->info['detail']->code;
        }
        if ($event->info['status_approver'] == 'approve') {
            $valueLog = 'success';
            $nextApprover = DSubmissionApproval::where('id_submission', $event->approver->id_submission)->where('status', 'submit')->with('employee')->orderBy('idx', 'asc')->first();
            if ($nextApprover) {
                // send email to next approver
                $mailApprover = $nextApprover->employee->email;
                $details = [
                    'subject' => "{$event->info['type']} {$doc_no}",
                    'url'     => $event->info['url_mail_approver'],
                    'info_submission' => $event->info['detail'],
                    'proposeEmp' => $event->submission->proposeemployee->fullname,
                    'submission_type' => "{$event->info['type']}",
                ];
                if ($event->info['type'] == 'Permit') {
                    array_push($details, ['permit_type' => $event->submission->permit_type->name]);
                }
                $detailspropose = [
                    'doc_no'   => $doc_no,
                    'type'     => "info",
                    'subject' => "{$event->info['type']} {$doc_no} approved by {$event->approver->employee->firstname}",
                    'message' => "{$event->info['type']} {$doc_no} has been approved by {$event->approver->employee->firstname} {$event->approver->employee->lastname}. {$event->info['message']}",
                    'status_approver' => $event->info['status_approver'],
                ];
                $detailapprovers = [
                    'doc_no'   => $doc_no,
                    'type'     => "warning",
                    'submission_type' => "{$event->info['type']}",
                    'submission_id' => $event->submission->id,
                    'submission_id_approver' => $nextApprover->id,
                    'subject' => "New Submission {$event->info['type']} {$doc_no}. Click here for approve",
                    'subject_mobile' => "New submission {$event->info['type']} {$doc_no} from {$event->submission->proposeemployee->fullname}. Tap here for action",
                ];

                //event activity propose log
                $logMessage = $detailspropose['message'];
                $subjectLog = $event->submission;
                $properties = ['key' => 'status', 'value' => $valueLog];
                event(new OnLoggingActivity($event->logName, $logMessage, $subjectLog, $properties));

                //event activity send to next approver log
                $logMessage = "{$event->info['type']} {$doc_no}. has been submitted to {$nextApprover->employee->firstname}";
                $subjectLog = $event->submission;
                $properties = ['key' => 'status', 'value' => 'info'];
                event(new OnLoggingActivity($event->logName, $logMessage, $subjectLog, $properties));

                // notif app
                $nextApproverUser = $nextApprover->employee->user;
                $nextApproverUser->notify(new ApprovalNotification($detailapprovers, $event->info['url_notify_propose']));

                // notif to expo app
                $userPushTokens = $nextApproverUser->pushTokens;

                if ($userPushTokens->count() > 0) {
                    $expoMessage = (new ExpoMessage([
                        'title' => "Approval  {$event->info['type']} {$doc_no}",
                        'body' => $detailapprovers['subject_mobile'],
                    ]))
                        ->setData($detailapprovers)
                        ->setChannelId('default')
                        ->setBadge(0)
                        ->playSound();
                    (new Expo(null, ['verify' => false]))->send($expoMessage)->to($userPushTokens->pluck('token')->toArray())->push();
                }
                Mail::to($mailApprover)->send(new \App\Mail\ApprovalSubmissionMail($details));
            } else {
                $details = [
                    'info_submission' => $event->info['detail'],
                    'proposeEmp' =>  $event->submission->proposeemployee->fullname,
                    'submission_type' => $event->info['type'],
                    'subject' => "{$event->submission->proposeemployee->fullname}'s {$event->info['type']} request has been approved"
                ];

                // if permit or leave is on today
                $id_type_attendance = 1;
                if ($event->info['type'] == 'Permit') {
                    DPermit::where('id_submission', $event->submission->id)->update(['hrd_status' => 'submit']);
                    $event->submission->status = 'approve';
                    $submission = $event->submission->dpermit;
                    $id_type_attendance = 4;
                    $details['permit_type'] = $event->info['permit_type'];
                } else {
                    $event->submission->status = 'approve';
                }
                if ($event->info['type'] == 'Leave') {
                    $submission = $event->submission->dleave;
                    $id_type_attendance = 5;
                    // update leave quota jika maternity/outside dependent leave
                    $aliases = ['ML', 'LOD'];
                    if (in_array($submission->ref_leave_type->alias, $aliases))
                        $this->actionUpdateLeaveQuota($event->submission);
                }

                if ($event->info['type'] == 'Overtime') {
                    $submission = $event->submission->dovertime;
                    $id_type_attendance = 16;
                    $details['members'] = $event->info['members'];
                    $details['overtime_type'] = $event->info['overtime_type'];
                }

                // selain unlock block leave
                if ($event->info['type'] != 'Unlock Block Leave') {
                    // if ($submission->from && $submission->until) {
                    // $now = Carbon::now()->toDateString();
                    // if (Carbon::parse($now)->between(Carbon::parse($submission->from), Carbon::parse($submission->until)))
                    $demployeeAttendance = DEmployeeAttendance::where('id_employee', $event->submission->id_employee);

                    if ($event->info['type'] == 'Overtime') {
                        $demployeeAttendance = DEmployeeAttendance::whereIn('id_employee', $submission->members)->whereIn('attendance_date', $submission->date_range);
                        // dd($demployeeAttendance->get());
                    } else {
                        $demployeeAttendance->whereBetween('attendance_date', [$submission->from, $submission->until ?? $submission->from]);
                    }


                    $demployeeAttendance->update([
                        'id_submission' => $event->submission->id,
                        'id_type' => $id_type_attendance
                    ]);
                    // }

                }

                $detailspropose = [
                    'doc_no'   => $doc_no,
                    'type'      => 'success',
                    'subject' => "{$event->info['type']} Approval {$doc_no} approved",
                    'message' => "{$event->info['type']} Approval {$doc_no} has been approved. {$event->info['message']}",
                    'status_approver' => $event->info['status_approver'],
                ];

                $logMessage = $detailspropose['message'];
                $subjectLog = $event->submission;
                $properties = ['key' => 'status', 'value' => 'success'];
                event(new OnLoggingActivity($event->logName, $logMessage, $subjectLog, $properties));

                if ($appConfig->email_cc != null) {
                    $emailCC = explode(",", $appConfig->email_cc);;
                    // notif to HR Mail if submission is approve
                    Mail::send('emails.notifEmailAllActivityHRIS', $details, function ($message) use ($emailCC, $details) {
                        $message->to($emailCC)
                            ->subject($details["subject"]);
                    });
                }
            }
        }
        if ($event->info['status_approver'] == 'revisi') {
            $event->submission->status = 'revisi';
            $valueLog = 'warning';
            $detailspropose = [
                'doc_no'   => $doc_no,
                'type'      => 'secondary',
                'subject' => "{$event->info['type']} Approval {$doc_no} revised",
                'message' => "{$event->info['type']} Approval {$doc_no} has been revised by approver lvl {$event->approver->idx} ({$event->approver->employee->firstname} {$event->approver->employee->lastname}). {$event->info['message']}",
                'status_approver' => $event->info['status_approver'],
            ];

            //event activity submission log
            $logMessage = $detailspropose['message'];
            $subjectLog = $event->submission;
            $properties = ['key' => 'status', 'value' => $valueLog];
            event(new OnLoggingActivity($event->logName, $logMessage, $subjectLog, $properties));
        }
        if ($event->info['status_approver'] == 'reject') {
            $event->submission->status = 'reject';
            $valueLog = 'danger';
            $detailspropose = [
                'doc_no'   => $doc_no,
                'type'      => 'danger',
                'subject' => "{$event->info['type']} Approval {$doc_no} rejected",
                'message' => "{$event->info['type']} Approval {$doc_no} has been rejected by approver lvl {$event->approver->idx} ({$event->approver->employee->firstname} {$event->approver->employee->lastname}). {$event->info['message']}",
                'status_approver' => $event->info['status_approver'],
            ];
            //event activity submission log
            $logMessage = $detailspropose['message'];
            $subjectLog = $event->submission;
            $properties = ['key' => 'status', 'value' => $valueLog];
            event(new OnLoggingActivity($event->logName, $logMessage, $subjectLog, $properties));
        }
        $event->submission->save();


        // set attendance record to default if revised or rejected overtime
        if ($event->info['type'] == 'Overtime') {
            $status_approvers = ['revisi', 'reject'];
            $dovertime = $event->submission->dovertime;
            $current = 1;
            if ($dovertime->id_overtime_type === $current && in_array($event->info['status_approver'], $status_approvers)) {
                Artisan::call('attendance:record', [
                    '--id-employee' => $dovertime->members,
                    '--date' => $dovertime->date_range[0],
                    '--only-update-attendance' => true,
                ]);
            }
        }
        $detailspropose['submission_id'] = $event->submission->id;
        $detailspropose['submission_type'] = $event->info['type'];

        // notif ke user propose
        Mail::to($event->submission->proposeemployee->email)->send(new \App\Mail\NotifUserProposeMail($detailspropose));
        // notif app
        $proposeUser = $event->submission->proposeemployee->user;
        $proposeUser->notify(new ApprovalNotification($detailspropose, $event->info['url_notify_propose']));

        // notif to expo app
        $userPushTokens = $proposeUser->pushTokens;
        if ($userPushTokens->count() > 0) {
            $expoMessage = (new ExpoMessage([
                'title' =>  "New Submission {$event->info['type']} {$doc_no}",
                'body' => $detailspropose['message'],
            ]))
                ->setData($detailspropose)
                ->setChannelId('default')
                ->setBadge(0)
                ->playSound();
            (new Expo(null, ['verify' => false]))->send($expoMessage)->to($userPushTokens->pluck('token')->toArray())->push();
        }
    }

    private function actionUpdateLeaveQuota($submission)
    {
        // currentDate berdasarkan dleave from
        $currentDate = Carbon::parse($submission->dleave->from);
        $dEmployeeLeaveQuota = DEmployeeLeaveQuota::getLeaveQuotaByIdEmployee($submission->id_employee, $currentDate)->oldest()->first();
        // return jika bukan special leave atau tidak ada leave quota di tanggal tersebut
        if (!$dEmployeeLeaveQuota->is_special || !$dEmployeeLeaveQuota) return;
        // hapus d_employee_leavel_quota
        $dEmployeeLeaveQuota->delete();
        // membuat annual leave di tahun tersebut
        Artisan::call('attendance:create-emp-leave-quota', [
            'employee'      => $dEmployeeLeaveQuota->id_employee,
            '--date'        => Carbon::parse($dEmployeeLeaveQuota->start_date)->subDay()->toDateString(),
            '--alternate'   => true
        ]);
        $newDEmployeeLeaveQuota = DEmployeeLeaveQuota::getLeaveQuotaByIdEmployee($submission->id_employee, $currentDate)->oldest()->first();
        if ($newDEmployeeLeaveQuota) {
            // ubah deduct_mass_leave, dleave & dpermit dengan id_d_employee_leave_quota dari aktif sebelumnya menjadi id_d_employee_leave_quota yang sedang aktif sekarang.
            DDeductMassLeave::where('id_d_emp_leave_quota', $dEmployeeLeaveQuota->id)->update(['id_d_emp_leave_quota' => $newDEmployeeLeaveQuota->id]);
            DLeave::where('id_d_emp_leave_quota', $dEmployeeLeaveQuota->id)->update(['id_d_emp_leave_quota' => $newDEmployeeLeaveQuota->id]);
            DPermit::where('id_d_emp_leave_quota', $dEmployeeLeaveQuota->id)->update(['id_d_emp_leave_quota' => $newDEmployeeLeaveQuota->id]);
        }
    }
}
