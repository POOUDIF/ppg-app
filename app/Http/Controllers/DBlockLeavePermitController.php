<?php

namespace App\Http\Controllers;

use App\Models\DBlockLeavePermit;
use App\Models\DSubmissionApproval;
use App\Models\Ref_Submission_Type;
use App\Models\TEmployeeSubmission;
use Illuminate\Http\Request;
use App\Notifications\ApprovalNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use App\Events\OnActionSubmission;
use App\Events\OnLoggingActivity;
use App\Models\UserConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;

class DBlockLeavePermitController extends Controller
{
    private $refSubmission, $logName;

    public function __construct()
    {
        $this->refSubmission = Ref_Submission_Type::where('alias', 'BLSM')->first();
        $this->logName = 'employee_unlockbl_leave_log';
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function indexApproval(Request $request)
    {
        $this->authorize('viewAny', DBlockLeavePermit::class);
        $tab = 'submit';
        if ($request->has('tab')) {
            $tab = $request->input('tab');
        }

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-leave.json' : 'lang/en-leave.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        $block_leave_permits = TEmployeeSubmission::getBlockLeavePermitWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, $tab, $request)->paginate(10);
        return Inertia::render('User/Approval/BlockLeave', [
            'dataBlockLeavePermits' => $block_leave_permits,
            'translations_leave' => $translationsJson->original,
            'perPage' => 10,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon' => "fa-home",
                    'title' => "Dashboard",
                    'href' => "dashboard",
                ],
                [
                    'title' => "Approval Block Leave",
                    'active' => true
                ],
            ),
            'tab' => ['submit', 'approve', 'reject'],
            'counttab' => [
                'submit' => TEmployeeSubmission::getBlockLeavePermitWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'submit')->count(),
                'approve' => TEmployeeSubmission::getBlockLeavePermitWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'approve')->count(),
                'reject' => TEmployeeSubmission::getBlockLeavePermitWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'reject')->count(),
            ],
            '__approving' => 'approval.block-leave.approving',
            '__index' => 'approval.block-leave.index'
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->authorize('create', DBlockLeavePermit::class);
        $request->validate([
            'id_d_emp_leave_quota'  => 'required|exists:App\Models\DEmployeeLeaveQuota,id',
            'reason'                => 'required',
            'amount'                => 'required|numeric|min:1|max:'. $request->remainsBlockLeave,
        ]);

        $tEmployeeSubmission = TEmployeeSubmission::create([
            'id_employee'           => auth()->user()->id_employee,
            'id_submission_type'    => $this->refSubmission->id,
            'status'                => 'submit',
        ]);

        DBlockLeavePermit::create([
            'id_submission'         => $tEmployeeSubmission->id,
            'id_d_emp_leave_quota'  => $request->id_d_emp_leave_quota,
            'reason'                => $request->reason,
            'amount'                => $request->amount,
        ]);

        return $this->propose($tEmployeeSubmission->id);
    }

    public function propose($idTEmployeeSubmission)
    {
        $submission = TEmployeeSubmission::where('id', $idTEmployeeSubmission)->with('proposeemployee')->with('dblockleavepermit')->first();
        $this->authorize('propose', [DBlockLeavePermit::class, $submission]);

        DSubmissionApproval::where('id_submission', $idTEmployeeSubmission)->update(['status' => 'submit']);
        $firstApprover = DSubmissionApproval::where('id_submission', $idTEmployeeSubmission)->where('status', 'submit')->with('employee')->orderBy('idx', 'asc')->first();
        $mailApprover = $firstApprover->employee->email;
        $details = [
            'subject' => "Unlock Block Leave Approval {$submission->dblockleavepermit->title}",
            'url'     => route('approval.block-leave.index'),
            'info_submission' => $submission->dblockleavepermit,
            'proposeEmp' => $submission->proposeemployee->fullname,
            'submission_type' => 'BLSM',
        ];

        $detailapprovers = [
            'doc_no'   => $submission->dblockleavepermit->title,
            'type'     => "warning",
            'subject' => "New submission unlock block leave permit {$submission->dblockleavepermit->title}. Click here for approve"
        ];

        //event activity log
        $logMessage = "request unlock block leave quota has been proposed to supervisor";
        $subjectLog = $submission;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        Mail::to($mailApprover)->send(new \App\Mail\ApprovalSubmissionMail($details));
        $firstApprover->employee->user->notify(new ApprovalNotification($detailapprovers, route('approval.block-leave.index')));
        return Redirect::route('leave.draft.index')->with('success', "Successfull submit to approver");
    }

    public function approving(Request $request, $id)
    {
        $approver = DSubmissionApproval::where('id', $id)->first();
        $this->authorize('approving', [DBlockLeavePermit::class, $approver]);

        $status_approver = $request->input('variant');
        $msg = ($request->input('message')) ? $request->input('message') : null;
        $message = ($msg ? "with message ($msg)" : "");
        $submission = TEmployeeSubmission::where('id', $approver->id_submission)->with('proposeemployee')->with('dblockleavepermit')->first();
        $approver->status = $status_approver;
        $approver->msg = $msg;
        $approver->save();

        // $submission->status = $status_approver;
        // $submission->save();

        $info = [
            'url_mail_approver' => route('approval.block-leave.index'),
            'url_notify_propose' => route('leave.draft.index'),
            'type' => 'Unlock Block Leave',
            'detail' => $submission->dblockleavepermit,
            'status_approver' => $status_approver,
            'message' => $message
        ];

        event(new OnActionSubmission($info, $submission, $approver, $this->logName));

        return Redirect::route('approval.block-leave.index')->with('success', "Successfull " . $request->input('variant'));
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $tEmployeeSubmission = TEmployeeSubmission::find($id);
        $this->authorize('delete', [DBlockLeavePermit::class, $tEmployeeSubmission]);

        $tEmployeeSubmission->delete();

        //event activity log
        $logMessage = "request unlock block leave has been deleted";
        $subjectLog = $tEmployeeSubmission;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return Redirect::back()->with('success', "Submission sucessfull deleted.");
    }
}
