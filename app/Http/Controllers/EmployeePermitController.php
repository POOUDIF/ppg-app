<?php

namespace App\Http\Controllers;

use App\Events\OnActionSubmission;
use App\Events\OnDPermitStored;
use App\Events\OnDPermitUpdated;
use App\Events\OnLoggingActivity;
use App\Models\Branch;
use App\Models\DPermit;
use App\Models\DSubmissionApproval;
use App\Models\DSubmissionAttachment;
use App\Models\Employee;
use App\Models\Ref_Submission_Type;
use App\Models\TEmployeeSubmission;
use App\Models\UserConfig;
use App\Notifications\ApprovalNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Carbon\Carbon;
use ExpoSDK\Expo;
use ExpoSDK\ExpoMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Models\Activity;

class EmployeePermitController extends Controller
{
    private $refSubmission, $logName;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function __construct()
    {
        $this->refSubmission = Ref_Submission_Type::where('alias', 'PSM')->first();
        $this->logName = "employee_permit_log";
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', DPermit::class);

        $tab = 'submit';
        if ($request->has('tab')) {
            $tab = $request->input('tab');
        }

        $id_ref_submission_leave = Ref_Submission_Type::where('alias', 'LSM')->first()->id;
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-permit.json' : 'lang/en-permit.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Permit', [
            'dataDraftPermits' => TEmployeeSubmission::getSubmissionPermitDetail($this->refSubmission->id, $request, 'edit', auth()->user()->id_employee)->paginate(10),
            'dataPermits' => TEmployeeSubmission::getSubmissionPermitDetail($this->refSubmission->id, $request, $tab, auth()->user()->id_employee)->paginate(10),
            'dataLeaveDate' => TEmployeeSubmission::getSubmissionDate($id_ref_submission_leave, 'd_leaves', auth()->user()->id_employee)->get(),
            'dataPermitDate' => TEmployeeSubmission::getSubmissionDate($this->refSubmission->id, 'd_permits', auth()->user()->id_employee)->get(),
            'currentSort' => ($request->sort) ? $request->sort : '',
            'currentSortDir' => ($request->sortdir) ? $request->sortdir : '',
            'perPage' => 10,
            'filters' => $request->all(),
            'translations_permit' => $translationsJson->original,
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Employee",
                    'active'  => true
                ],
                [
                    'title'   => "Permittance",
                    'active'  => true
                ],
            ),
            'tab' => ['submit', 'approve', 'reject', 'revisi'],
            'counttab' => [
                'submit' => TEmployeeSubmission::getSubmissionPermitDetail($this->refSubmission->id, $request, 'submit', auth()->user()->id_employee)->count(),
                'approve' => TEmployeeSubmission::getSubmissionPermitDetail($this->refSubmission->id, $request, 'approve', auth()->user()->id_employee)->count(),
                'reject' => TEmployeeSubmission::getSubmissionPermitDetail($this->refSubmission->id, $request, 'reject', auth()->user()->id_employee)->count(),
                'revisi' => TEmployeeSubmission::getSubmissionPermitDetail($this->refSubmission->id, $request, 'revisi', auth()->user()->id_employee)->count(),
            ],
            'can' => [
                'action_add' => auth()->user()->can('action', DPermit::class),
                'action_update' => auth()->user()->can('action', DPermit::class),
                'action_delete' => auth()->user()->can('action', DPermit::class),
            ],
            '__senddraft' => 'permit.senddraft',
            '__preview' => 'permit.preview'
        ]);
    }

    public function indexApi(Request $request)
    {
        $this->authorize('viewAny', DPermit::class);
        return response()->json([
            'dataPermits' => TEmployeeSubmission::getSubmissionPermitDetail($this->refSubmission->id, $request, ['submit', 'revisi', 'approve', 'reject'], auth('api_mobile')->user()->id_employee)->simplePaginate(4),
        ]);
    }

    public function indexApproval(Request $request)
    {
        $this->authorize('viewAny', DPermit::class);

        $tab = 'submit';
        if ($request->has('tab')) {
            $tab = $request->input('tab');
        }

        $permits = TEmployeeSubmission::getPermitWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, $tab, $request)->paginate(10);

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-permit.json' : 'lang/en-permit.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Approval/Permit', [
            'dataPermits' => $permits,
            'translations_permit' => $translationsJson->original,
            'perPage' => 10,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon' => "fa-home",
                    'title' => "Dashboard",
                    'href' => "dashboard",
                ],
                [
                    'title' => "Approval Permit",
                    'active' => true
                ],
            ),
            'tab' => ['submit', 'approve', 'reject', 'revisi'],
            'counttab' => [
                'submit' => TEmployeeSubmission::getPermitWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'submit')->count(),
                'approve' => TEmployeeSubmission::getPermitWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'approve')->count(),
                'reject' => TEmployeeSubmission::getPermitWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'reject')->count(),
                'revisi' => TEmployeeSubmission::getPermitWithLastApprover($this->refSubmission->if, auth()->user()->id_employee, 'revisi')->count(),
            ],
            '__approving' => 'approval.permit.approving',
            '__detail' => 'approval.permit.detail',
            '__index' => 'approval.permit.index'
        ]);
    }

    public function indexApprovalApi(Request $request)
    {
        $this->authorize('viewAny', DPermit::class);

        $tab = 'submit';
        if ($request->has('tab')) {
            $tab = $request->input('tab');
        }

        $permits = TEmployeeSubmission::getPermitWithLastApprover($this->refSubmission->id, auth('api_mobile')->user()->id_employee, $tab, $request)->simplePaginate(10);
        $countSubmitPermit = TEmployeeSubmission::getPermitWithLastApprover($this->refSubmission->id, auth('api_mobile')->user()->id_employee, 'submit')->count();
        return response()->json([
            'dataPermits' => $permits,
            'countSubmitPermit' => $countSubmitPermit,
        ]);
    }

    public function indexList(Request $request)
    {
        $this->authorize('viewAnyList', TEmployeeSubmission::class);
        $startDate = null;
        $endDate = null;
        if ($request->input('selectedMonth')) {
            $startDate = Carbon::parse($request->input('selectedMonth'));
            $endDate = Carbon::parse($request->input('selectedMonth'))->lastOfMonth();
        }
        $dataPermits = TEmployeeSubmission::getPermitList($this->refSubmission->id, $request, $startDate, $endDate)->paginate(10);
        $dataBranch = Branch::where('branch_name', '<>', 'NULL')->get();

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-permit.json' : 'lang/en-permit.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Admin/Attendance/Permit/list', [
            'perPage' => 10,
            'filters' => $request->all(),
            'can' =>  [
                'action_validating' => auth()->user()->can('actionValidating', DPermit::class),
            ],
            'dataPermits' => $dataPermits,
            'dataBranch' => $dataBranch,
            'translations_permit' => $translationsJson->original,
            'breadcrumbItems' => array(
                [
                    'icon'  => "fa-home",
                    'title' => "Dashboard",
                    'href'  => "dashboard"
                ],
                [
                    'title'  => "Employee",
                    'active' => true
                ],
                [
                    'title'  => "Permit List",
                    'active' => true
                ],
            ),
            '__preview' => 'permit-list.preview',
            '__employeedetail' => 'employee.show',
            '__validating' => 'permit-list.validating',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function serviceProfileStore(Request $request)
    {
        $this->authorize('create', DPermit::class);
        return $this->store($request, auth()->user()->id_employee);
    }

    protected function store(Request $request, $id_employee)
    {
        $request->validate([
            'from'          => 'required|date',
            'until'         => 'nullable|date',
            'reason'        => 'nullable',
            'attachment'    => 'nullable|file',
            'base64attachment' => 'nullable',
            'type'          => 'required|exists:App\Models\RefPermitType,id',
            'auto_propose'  => 'nullable',
        ]);

        if ($request->type == 3 || $request->type == 4) {
            $request->validate(['until' => 'required|date']);
        }
        // return response()->json([
        //     'status' => 200,
        //     'message' => "Successfull insert permit.",
        //     'tEmployeeSubmission' => $request->all(),
        // ]);

        $tEmployeeSubmission = TEmployeeSubmission::create([
            'id_employee'           => $id_employee,
            'id_submission_type'    => $this->refSubmission->id,
            'status'                => 'edit',
        ]);

        event(new OnDPermitStored($request, $tEmployeeSubmission));

        $data = TEmployeeSubmission::where('id', $tEmployeeSubmission->id)->with('dpermit')->with('attachment')->with(['permit_type' => function ($permit_type) {
            return $permit_type->select('name');
        }])->first();

        // kalau ada auto propose
        if ($request->has('auto_propose')) {
            return $this->propose($request, $tEmployeeSubmission);
        }

        return response()->json([
            'status' => 200,
            'message' => "Successfull insert permit.",
            'tEmployeeSubmission' => $data,
        ]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function preview($id_tEmployeeSubmission)
    {
        $this->authorize('view', DPermit::class);
        $submission = TEmployeeSubmission::getPermitPreview($id_tEmployeeSubmission);
        $proposeEmployee = Employee::getWithPositionNowById($submission);
        $activities = Activity::with(['causer', 'subject'])->where('log_name', 'employee_permit_log')->where('subject_id', $id_tEmployeeSubmission)->orderBy('created_at', 'DESC')->get();

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-permit.json' : 'lang/en-permit.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Permit/preview', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Permittance",
                    'href'    => "permit.index"
                ],
                [
                    'title'   => $submission->dpermit->code,
                    'active'  => true
                ]
            ),
            'dataPermit' => $submission,
            'proposeEmployee' => $proposeEmployee,
            'dataActivities' => $activities,
            'translations_permit' => $translationsJson->original,
        ]);
    }

    public function previewApi($id_tEmployeeSubmission)
    {
        $this->authorize('view', DPermit::class);
        $submission = TEmployeeSubmission::getPermitPreview($id_tEmployeeSubmission);
        $proposeEmployee = Employee::getWithPositionNowById($submission);
        $activities = Activity::with(['causer', 'subject'])->where('log_name', 'employee_permit_log')->where('subject_id', $id_tEmployeeSubmission)->orderBy('created_at', 'DESC')->get();

        return response()->json([
            'submission' => $submission,
            'proposeEmployee' => $proposeEmployee,
            'activities' => $activities,
        ]);
    }


    public function previewList($id_tEmployeeSubmission)
    {
        $this->authorize('viewList', DPermit::class);
        $submission = TEmployeeSubmission::getPermitPreview($id_tEmployeeSubmission);
        $proposeEmployee = Employee::getWithPositionNowById($submission);

        return Inertia::render('Admin/Attendance/Permit/preview', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Permit List",
                    'href'    => "permit-list.index"
                ],
                [
                    'title'   => $submission->dpermit->code,
                    'active'  => true
                ]
            ),
            'dataPermit' => $submission,
            'proposeEmployee' => $proposeEmployee,
            '__validating' => 'permit-list.validating',
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function serviceProfileUpdate(Request $request, TEmployeeSubmission $id_submission)
    {
        return $this->update($request, $id_submission);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $tEmployeeSubmission)
    {
        $this->authorize('update', [DPermit::class, $tEmployeeSubmission]);
        $request->validate([
            'from'          => 'required|date',
            'until'         => 'nullable|date',
            // 'time_in'       => 'nullable',
            // 'time_out'      => 'required_unless:time_in,null',
            'reason'        => 'nullable',
            'attachment'    => 'nullable|file',
            'type'          => 'required|exists:App\Models\RefPermitType,id',
        ]);

        if ($request->type == 3 || $request->type == 4) {
            $request->validate(['until' => 'required|date']);
        }

        // $tEmployeeSubmission = TEmployeeSubmission::where('id', $id_submission)->first();
        // event update
        event(new OnDPermitUpdated($request, $tEmployeeSubmission));

        $data = TEmployeeSubmission::where('id', $request->input('id_submission'))->with('dpermit')->with('attachment')->with(['permit_type' => function ($permit_type) {
            return $permit_type->select('name');
        }])->first();

        return response()->json([
            'status' => 200,
            'message' => "Successfull update permit.",
            'tEmployeeSubmission' => $data,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, TEmployeeSubmission $tEmployeeSubmission)
    {
        $this->authorize('delete', [DPermit::class, $tEmployeeSubmission]);
        $tEmployeeSubmission->delete();

        $responseMsg = "Submission successfull deleted";

        if ($request->accepts('application/json')) {
            return response()->json([
                'status' => 200,
                'message' => $responseMsg,
            ]);
        }

        return Redirect::back()->with('success', $responseMsg);
    }

    public function senddraft(Request $request, TEmployeeSubmission $tEmployeeSubmission)
    {
        $this->authorize('sendDraft', [DPermit::class, $tEmployeeSubmission]);

        $tEmployeeSubmission->update([
            'status'   => 'edit'
        ]);

        if ($tEmployeeSubmission->dpermit['hrd_status'] != 'revisi') {
            DSubmissionApproval::where('id_submission', $tEmployeeSubmission->id)->update([
                'status'   => 'edit'
            ]);
        }

        //event activity log
        $logMessage = "Permit has been sent to draft";
        $subjectLog = $tEmployeeSubmission;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return Redirect::route('permit.index')->with('success', "permit form has sent to draft.");
    }

    public function propose(Request $request, TEmployeeSubmission $tEmployeeSubmission)
    {
        $this->authorize('propose', [DPermit::class, $tEmployeeSubmission]);
        //event activity log
        $logMessage = "Permit has been proposed";
        $subjectLog = $tEmployeeSubmission;
        $properties = ['key' => 'status', 'value' => 'info'];

        if ($request->department == 'BOD') {
            $tEmployeeSubmission->update(['status' => 'approve']);
            DPermit::where('id_submission', $tEmployeeSubmission->id)->update(['hrd_status' => 'approve']);
            //event activity log
            $properties['value'] = 'success';
            event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));
            return Redirect::route('permit.index')->with('success', "Successfull Submit Permit");
        } else {
            $tEmployeeSubmission->update(['status' => 'submit']);
            $submission = TEmployeeSubmission::where('id', $tEmployeeSubmission->id)->with('proposeemployee')->with('dpermit')->with('permit_type')->first();
            if ($submission->dpermit['hrd_status'] != 'revisi') {
                DSubmissionApproval::where('id_submission', $tEmployeeSubmission->id)->update(['status' => 'submit']);
                $firstApprover = DSubmissionApproval::where('id_submission', $tEmployeeSubmission->id)->where('status', 'submit')->with('employee')->orderBy('idx', 'asc')->first();
                $mailApprover = $firstApprover->employee->email;
                $details = [
                    'subject' => "Permit Approval {$submission->dpermit->code}",
                    'url'     => route('approval.permit.detail', $tEmployeeSubmission->id),
                    'info_submission' => $submission->dpermit,
                    'proposeEmp' => $submission->proposeemployee->fullname,
                    'submission_type' => 'Permit',
                    'permit_type' => $submission->permit_type->name,
                ];

                $detailapprovers = [
                    'doc_no'   => $submission->dpermit->code,
                    'type'     => "warning",
                    'subject' => "New submission permit {$submission->dpermit->code}. Click here for approve",
                    'submission_type' => 'Permit',
                    'submission_id' => $submission->id,
                    'submission_id_approver' => $firstApprover->id,
                    'subject_mobile' => "New submission permit {$submission->dpermit->code} from {$submission->proposeemployee->fullname}. Tap here for action",
                ];

                //event activity log
                event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

                Mail::to($mailApprover)->send(new \App\Mail\ApprovalSubmissionMail($details));

                $user = $firstApprover->employee->user;
                $user->notify(new ApprovalNotification($detailapprovers, route('approval.permit.detail', $tEmployeeSubmission->id)));

                // notif to expo app
                $firstApproverPushTokens = $user->pushTokens;

                if ($firstApproverPushTokens->count() > 0) {
                    $expoMessage = (new ExpoMessage([
                        'title' => 'Approval Permit',
                        'body' => $detailapprovers['subject_mobile'],
                    ]))
                        ->setData($detailapprovers)
                        ->setChannelId('default')
                        ->setBadge(0)
                        ->playSound();
                    (new Expo(null, ['verify' => false]))->send($expoMessage)->to($firstApproverPushTokens->pluck('token')->toArray())->push();
                }

                $responseMsg = "Successfull submit to approver";

                if ($request->accepts('application/json')) {
                    return response()->json([
                        'status' => 200,
                        'message' => $responseMsg,
                    ]);
                }
                return Redirect::route('permit.index')->with('success', $responseMsg);
            } else {
                $submission->dpermit['hrd_status'] = 'submit';
                $submission->dpermit->save();
                $logMessage = "Permit has been proposed to HRD";
                //event activity log
                event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));
                $responseMsg = "Successfull submit to HR Admin";

                if ($request->accepts('application/json')) {
                    return response()->json([
                        'status' => 200,
                        'message' => $responseMsg,
                    ]);
                }
                return Redirect::route('permit.index')->with('success', $responseMsg);
            }
        }
    }

    public function serviceAttachDestroy(DSubmissionAttachment $submissionAttachment)
    {
        $submissionAttachment->delete();

        return response()->json([
            'status' => 200,
            'message' => "Successfull delete attachment."
        ]);
    }

    public function approving(Request $request, $id)
    {
        $approver = DSubmissionApproval::where('id', $id)->first();
        $this->authorize('approving', [DPermit::class, $approver]);

        $status_approver = $request->input('variant');
        $msg = ($request->input('message')) ? $request->input('message') : null;
        $message = ($msg ? "with message ($msg)" : "");
        $submission = TEmployeeSubmission::where('id', $approver->id_submission)->with('proposeemployee')->with('dpermit')->with('permit_type')->first();
        $approver->status = $status_approver;
        $approver->msg = $msg;
        $approver->save();

        $info = [
            'url_mail_approver' => route('approval.permit.detail', $submission->id),
            'url_notify_propose' => route('permit.preview', $submission->id),
            'type' => 'Permit',
            'detail' => $submission->dpermit,
            'status_approver' => $status_approver,
            'message' => $message,
            'permit_type' => $submission->permit_type->name,
        ];

        event(new OnActionSubmission($info, $submission, $approver, $this->logName));

        $responseMsg = "Successfull " . $request->input('variant');

        if ($request->accepts('application/json')) {
            return response()->json([
                'status' => 200,
                'message' => $responseMsg,
            ]);
        }
        return Redirect::route('approval.permit.index')->with('success', $responseMsg);
    }

    public function validating(Request $request, $id)
    {
        $this->authorize('actionValidating', DPermit::class);
        $hrd_status = $request->input('variant');
        $msg = ($request->input('message')) ? $request->input('message') : null;
        $message = ($msg ? "with message ($msg)" : "");
        $permit = DPermit::where('id', $id)->with(['submission' => function ($submission) {
            return $submission->with('proposeemployee')->with('permit_type');
        }])->first();

        $permit->hrd_status = $hrd_status;
        $permit->message = $msg;
        $permit->is_cut_leave = $request->boolean('isCutLeave');
        $permit->id_d_emp_leave_quota = $request->input('idEmpLeaveQuota');
        $permit->use_cut_leave = $request->input('cutLeave');
        $permit->use_unpaid_leave = $request->input('unpaidLeave');
        $permit->save();

        TEmployeeSubmission::where('id', $permit->id_submission)->update(['status' => $hrd_status]);

        $status = ($hrd_status == 'approve') ? 'has been validated by HR Admin' : 'has been revised by HR Admin';

        // $permit->submission['status'] = $hrd_status;
        // $permit->submission->save();

        $detailspropose = [
            'doc_no'   => $permit->code,
            'type'     => "info",
            'submission_type' => "Permit",
            'submission_id' => $permit->id_submission,
            'subject' => "Permit Approval {$permit->code} {$status}",
            'message' => "Permit Approval {$permit->code} {$status}. {$message}",
            'status_approver' => $hrd_status,
        ];

        //event activity log
        $logMessage = "Permit {$status}";
        $subjectLog = $permit->submission;
        $properties = ['key' => 'status', 'value' => $hrd_status == 'approve' ? 'success' : 'warning'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        // notif ke user propose
        Mail::to($permit->submission->proposeemployee['email'])->send(new \App\Mail\NotifUserProposeMail($detailspropose));
        $user = $permit->submission->proposeemployee->user;
        $user->notify(new ApprovalNotification($detailspropose, route('permit.preview', $permit->id_submission)));
        // notif to expo app
        $userPushTokens = $user->pushTokens;

        if ($userPushTokens->count() > 0) {
            $expoMessage = (new ExpoMessage([
                'title' => $detailspropose['subject'],
                'body' => $detailspropose['message'] . ', your permit has validated by admin.',
            ]))
                ->setData($detailspropose)
                ->setChannelId('default')
                ->setBadge(0)
                ->playSound();
            (new Expo(null, ['verify' => false]))->send($expoMessage)->to($userPushTokens->pluck('token')->toArray())->push();
        }

        return Redirect::route('permit-list.index')->with('success', "Successfull " . $request->input('variant'));
    }

    public function detailApproval(Request $request, $id)
    {

        $submission = TEmployeeSubmission::getPermitDetailWithCurrentApprover($id, auth()->user()->id_employee);
        $this->authorize('viewDetailApproval', [DPermit::class, $submission]);
        $proposeEmployee = Employee::getWithPositionNowById($submission);
        $activities = Activity::with(['causer', 'subject'])->where('log_name', 'employee_permit_log')->where('subject_id', $submission->id)->orderBy('created_at', 'DESC')->get();

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-permit.json' : 'lang/en-permit.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Approval/Permit/preview', [
            'dataPermit' => $submission,
            'translations_permit' => $translationsJson->original,
            'proposeEmployee' => $proposeEmployee,
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Approval Permit",
                    'href'    => "approval.permit.index"
                ],
                [
                    'title'   => $submission->dpermit->code,
                    'active'  => true
                ]
            ),
            '__approving'  => 'approval.permit.approving',
            'dataActivities' => $activities,
        ]);
    }
}
