<?php

namespace App\Http\Controllers;

use App\AppConfig;
use App\Events\OnAcceptHandoverLeave;
use App\Events\OnActionSubmission;
use App\Events\OnDLeaveStored;
use App\Events\OnDLeaveUpdated;
use App\Events\OnLoggingActivity;
use App\Events\OnRejectHandoverLeave;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DEmployeeAttendance;
use App\Models\Department;
use App\Models\DEmployeeLeaveQuota;
use App\Models\DLeave;
use App\Models\DPermit;
use App\Models\DSubmissionApproval;
use App\Models\TEmployeeSubmission;
use App\Models\Ref_Submission_Type;
use App\Models\DSubmissionAttachment;
use App\Models\Employee;
use App\Models\RefAnnualPeriod;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use App\Models\RefHoliday;
use App\Models\RefLeaveType;
use App\Models\UserConfig;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use Spatie\Activitylog\Models\Activity;

class EmployeeLeaveController extends Controller
{
    private $refSubmission, $appConfig, $logName;

    public function __construct()
    {
        $this->refSubmission = Ref_Submission_Type::where('alias', 'LSM')->first();
        $this->appConfig = AppConfig::first();
        $this->logName = 'employee_leave_log';
    }

    public function index(Request $request)
    {
        $this->authorize('viewAnyList', TEmployeeSubmission::class);
        $startDate = null;
        $endDate = null;
        if ($request->input('selectedMonth')) {
            $startDate = Carbon::parse($request->input('selectedMonth'));
            $endDate = Carbon::parse($request->input('selectedMonth'))->lastOfMonth();
        }

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-leave.json' : 'lang/en-leave.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        $dataLeaves = TEmployeeSubmission::getLeaveList($this->refSubmission->id, $request, 'approve', $startDate, $endDate)->paginate(10);
        $dataBranch = Branch::where('branch_name', '<>', 'NULL')->get();
        $used_mass_leave = RefHoliday::getUsedMassLeave();
        return Inertia::render('Admin/Attendance/Leave/list', [
            'perPage' => 10,
            'filters' => $request->all(),
            'dataLeaves' => $dataLeaves,
            // 'dataLeaveTypes' => RefLeaveType::get(),
            'dataBranch' => $dataBranch,
            'translations_leave' => $translationsJson->original,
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
                    'title'   => "Leave List",
                    'active'  => true
                ],
            ),
            'create_leave_bod' => auth()->user()->can('createLeaveBOD', TEmployeeSubmission::class),
            'used_mass_leave' => $used_mass_leave,
            '__preview' => 'leave-list.preview'
        ]);
    }

    public function indexLeaveProfile(Request $request)
    {
        $this->authorize('viewAny', DLeave::class);
        $status = 'edit';
        $getEmployeeLeaveQuotas = getEmployeeLeaveQuotas(auth()->user()->id_employee);
        $id_ref_submission_permit = Ref_Submission_Type::where('alias', 'PSM')->first()->id;
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-leave.json' : 'lang/en-leave.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Leave', [
            'dataLeaves' => TEmployeeSubmission::getSubmissionDetail($this->refSubmission->id, $request, $status, auth()->user()->id_employee)->paginate(10),
            'dataLeaveDate' => TEmployeeSubmission::getSubmissionDate($this->refSubmission->id, 'd_leaves', auth()->user()->id_employee)->get(),
            'dataPermitDate' => TEmployeeSubmission::getSubmissionDate($id_ref_submission_permit, 'd_permits', auth()->user()->id_employee)->get(),
            'dataUnlockBlockLeaves' => TEmployeeSubmission::getSubmissionUnlockBlockLeave(Ref_Submission_Type::where('alias', 'BLSM')->first()->id, auth()->user()->id_employee, $getEmployeeLeaveQuotas['empLeaveQuota']),
            'empLeaveQuota' => $getEmployeeLeaveQuotas['empLeaveQuota'],
            'currentLeaveOutsideDependent' => $getEmployeeLeaveQuotas['currentLeaveOutsideDependent'],
            // 'used_cut_leave_annual_attendance' => $getEmployeeLeaveQuotas['used_cut_leave_annual_attendance'],
            // 'used_cut_leave_annual_in_row_attendance' => $getEmployeeLeaveQuotas['used_cut_leave_annual_in_row_attendance'],
            'used_cut_leave_annual_permit' => $getEmployeeLeaveQuotas['used_cut_leave_annual_permit_profile'],
            'unpaid_leave_permit' => $getEmployeeLeaveQuotas['unpaid_leave_permit'],
            'unpaid_leave_attendance' => $getEmployeeLeaveQuotas['unpaid_leave_attendance'],
            'unpaid_leave_in_row_attendance' => $getEmployeeLeaveQuotas['unpaid_leave_in_row_attendance'],
            'used_annual_leave_now' => $getEmployeeLeaveQuotas['used_annual_leave_now'],
            'used_block_leave' => $getEmployeeLeaveQuotas['used_block_leave'],
            'used_unlock_block_leave_approved' => $getEmployeeLeaveQuotas['used_unlock_block_leave_approved'],
            'used_unlock_block_leave_progress' => $getEmployeeLeaveQuotas['used_unlock_block_leave_progress'],
            'used_maternity_leave_now' => $getEmployeeLeaveQuotas['used_maternity_leave_now'],
            'used_mass_leave' => $getEmployeeLeaveQuotas['used_mass_leave'],
            'remainAnnualQuotas' => $getEmployeeLeaveQuotas['remainAnnualQuotasProfile'],
            'remainsBlockLeave' => $getEmployeeLeaveQuotas['remainBlockLeave'],
            'create_leave_bod' => auth()->user()->can('createLeaveBOD', [TEmployeeSubmission::class, auth()->user()->id_employee]),
            'currentSort' => ($request->sort) ? $request->sort : '',
            'currentSortDir' => ($request->sortdir) ? $request->sortdir : '',
            'perPage' => 10,
            'filters' => $request->all(),
            'translations_leave' => $translationsJson->original,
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
                    'title'   => "Leave Draft",
                    'active'  => true
                ],
            ),
        ]);
    }

    public function indexStatusLeaveProfile(Request $request)
    {
        $this->authorize('viewAny', DLeave::class);
        $tab = 'submit';
        if ($request->has('tab')) {
            $tab = $request->input('tab');
        }

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-leave.json' : 'lang/en-leave.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Leave/status', [
            'dataLeaves' => TEmployeeSubmission::getSubmissionDetail($this->refSubmission->id, $request, $tab, auth()->user()->id_employee)->paginate(10),
            'perPage' => 10,
            'filters' => $request->all(),
            'currentSort' => ($request->sort) ? $request->sort : '',
            'currentSortDir' => ($request->sortdir) ? $request->sortdir : '',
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
                    'title'   => "Leave Status",
                    'active'  => true
                ],
            ),
            'tab' => ['submit', 'approve', 'reject', 'revisi'],
            'counttab' => [
                'submit' => TEmployeeSubmission::getSubmissionDetail($this->refSubmission->id, $request, 'submit', auth()->user()->id_employee)->count(),
                'approve' => TEmployeeSubmission::getSubmissionDetail($this->refSubmission->id, $request, 'approve', auth()->user()->id_employee)->count(),
                'reject' => TEmployeeSubmission::getSubmissionDetail($this->refSubmission->id, $request, 'reject', auth()->user()->id_employee)->count(),
                'revisi' => TEmployeeSubmission::getSubmissionDetail($this->refSubmission->id, $request, 'revisi', auth()->user()->id_employee)->count(),
            ],
            'translations_leave' => $translationsJson->original,
            '__index'   => 'leave.status.index',
            '__senddraft' => 'leave.status.senddraft',
            '__preview' => 'leave.status.preview'
        ]);
    }

    public function senddraft(Request $request, TEmployeeSubmission $tEmployeeSubmission)
    {
        $this->authorize('sendDraft', [DLeave::class, $tEmployeeSubmission]);

        $tEmployeeSubmission->update([
            'status'    => 'edit'
        ]);

        DSubmissionApproval::where('id_submission', $tEmployeeSubmission->id)->update([
            'status'   => 'edit'
        ]);

        //event activity log
        $logMessage = 'leave has been sent to draft';
        $subjectLog = $tEmployeeSubmission;
        $properties = ['key' => 'status', 'value' => 'info'];

        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        DLeave::where('id_submission', $tEmployeeSubmission->id)->update(['approve_handover' => false]);
        return Redirect::route('leave.draft.index')->with('success', "leave form has sent to draft.");
    }

    public function indexApproval(Request $request)
    {
        $this->authorize('viewAny', DLeave::class);
        $tab = 'submit';
        if ($request->has('tab')) {
            $tab = $request->input('tab');
        }

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-leave.json' : 'lang/en-leave.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        $leaves = TEmployeeSubmission::getLeaveWithLastApprover($this->refSubmission->id, auth()->user()->id_employee,  $tab,  $request)->paginate(10);
        return Inertia::render('User/Approval/Leave', [
            'dataLeaves' => $leaves,
            'translations_leave' => $translationsJson->original,
            'perPage' => 10,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Approval Leave",
                    'active'  => true
                ],
            ),
            'tab' => ['submit', 'approve', 'reject', 'revisi'],
            'counttab' => [
                'submit' => TEmployeeSubmission::getLeaveWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'submit')->count(),
                'approve' => TEmployeeSubmission::getLeaveWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'approve')->count(),
                'reject' => TEmployeeSubmission::getLeaveWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'reject')->count(),
                'revisi' => TEmployeeSubmission::getLeaveWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'revisi')->count(),
            ],
            '__approving'  => 'approval.leave.approving',
            '__detail'    => 'approval.leave.detail',
            '__index'    => 'approval.leave.index',
        ]);
    }

    public function indexHandoverLeave(Request $request)
    {
        $this->authorize('viewAny', DLeave::class);
        $leave_handover = DLeave::getLeaveHandover(auth()->user()->id_employee)->paginate(5);
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-leave.json' : 'lang/en-leave.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Leave/handover', [
            'dataLeaves' => $leave_handover,
            'perPage' => 5,
            'filters' => $request->all(),
            'translations_leave' => $translationsJson->original,
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Leave Handover",
                    'active'  => true
                ],
            ),
            '__accepting'  => 'leave.handover.accepting',
            '__index'    => 'leave.handover.index',
        ]);
    }

    public function indexLeaveQuota(Request $request)
    {
        $this->authorize('viewAny', DEmployeeLeaveQuota::class);
        $id_branch = auth()->user()->id_branch;
        if ($id_branch) $request->replace(['checkedBranch' => $id_branch, 'adminBranch' => true]);
        $dataEmpLeaveQuotas = DEmployeeLeaveQuota::getLeaveQuotas($request, $this->appConfig->annual_leave_position);
        $dataYears = DEmployeeLeaveQuota::getYearPeriod();
        $dataDepartments = Department::where('department_name', '<>', 'NULL');
        $dataBranches = Branch::where('branch_name', '<>', 'NULL')->get();

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-leave.json' : 'lang/en-leave.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Admin/Attendance/Leave/indexLeaveQuota', [
            'dataEmpLeaveQuotas' => $dataEmpLeaveQuotas->paginate(10),
            'dataYears' => $dataYears,
            'dataBranches' => $dataBranches,
            'dataDepartments' => $dataDepartments->get(),
            'translations_leave' => $translationsJson->original,
            'currentSort' => ($request->sort) ? $request->sort : '',
            'currentSortDir' => ($request->sortdir) ? $request->sortdir : '',
            'perPage' => 10,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon' => "fa-home",
                    'title' => "Dashboard",
                    'href' => "dashboard",
                ],
                [
                    'title' => "Employee",
                    'active' => true,
                ],
                [
                    'title' => "Leave Quota",
                    'active' => true,
                ],
            ),
            'can' => [
                'filterByBranch' => auth()->user()->can('filterByBranch', DEmployeeLeaveQuota::class),
                'filterByDepartment' => auth()->user()->can('filterByDepartment', DEmployeeLeaveQuota::class),
            ]
        ]);
    }

    public function acceptingHandover(Request $request)
    {
        $dLeave = DLeave::where('id_submission', $request->id_submission)->first();
        $this->authorize('actionHandover', [DLeave::class, $dLeave]);

        if ($request->boolean('status') == true) {
            event(new OnAcceptHandoverLeave($request, $this->logName));

            return Redirect::route('leave.handover.index')->with('success', "Successfully accept handover leave form");
        } else {
            event(new OnRejectHandoverLeave($request, $this->logName));

            return Redirect::route('leave.handover.index')->with('danger', "Successfully reject handover leave form");
        }
    }

    public function detailApproval(Request $request, $id)
    {
        $submission = TEmployeeSubmission::getLeaveDetailWithCurrentApprover($id, auth()->user()->id_employee);
        $this->authorize('viewDetailApproval', [DLeave::class, $submission]);
        $activities = Activity::with(['causer', 'subject'])->where('log_name', 'employee_leave_log')->where('subject_id', $submission->id)->orderBy('id', 'DESC')->get();

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-leave.json' : 'lang/en-leave.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        $proposeEmployee = Employee::getWithPositionNowById($submission);
        return Inertia::render('User/Approval/Leave/preview', [
            'dataLeave' => $submission,
            'translations_leave' => $translationsJson->original,
            'proposeEmployee' => $proposeEmployee,
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Approval Leave",
                    'href'    => "approval.leave.index"
                ],
                [
                    'title'   => $submission->dleave->code,
                    'active'  => true
                ]
            ),
            '__approving'  => 'approval.leave.approving',
            'dataActivities' => $activities,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function propose(Request $request)
    {
        $this->authorize('propose', [DLeave::class, $request]);
        $logMessage = "leave has been proposed to approver";
        if ($request->department != 'BOD') {
            if ($request->dleave['ref_leave_type']['alias'] == 'AL' && !$request->dleave['status_bl']) {
                // $total_used_quota = $request->dleave['employee_leave_quota']['quota'] - $request->used_annual_leave_now - $request->used_mass_leave - $request->dleave['use'];
                if ($request->total_used_quota < $this->appConfig->limit_leave) return Redirect::route('leave.draft.index')->with('info', "Leave quota usage exceeds the maximum limit. This annual leave form can't be submitted.");
            } else {
                // $total_used_quota = $request->dleave['employee_leave_quota']['quota'] - $request->used_maternity_leave_now - $request->dleave['use'];
                if ($request->total_used_quota > $this->appConfig->limit_leave_maternity)  return Redirect::route('leave.draft.index')->with('info', "Leave quota usage exceeds the maximum limit. This maternity leave form can't be submitted.");
            }

            TEmployeeSubmission::where('id', $request->id)->update(['status' => 'submit']);
            $submission = TEmployeeSubmission::where('id', $request->id)->with(['dleave' => function ($leave) {
                return $leave->with(['handoverEmp' => function ($handover) {
                    return $handover->select('id', 'email');
                }]);
            }])->first();

            $details = [
                'subject' => "Leave Handover Approval {$submission->dleave->code}",
                'url'     => route('leave.handover.index'),
                'info_submission' => $submission->dleave,
                'proposeEmp' => $submission->proposeemployee->fullname,
                'submission_type' => 'Leave',
            ];

            $logMessage = "leave has been proposed to handover";

            Mail::to($submission->dleave->handoverEmp->email)->send(new \App\Mail\ApprovalSubmissionMail($details));
        } else {
            $submission = TEmployeeSubmission::where('id', $request->id)->update(['status' => 'approve']);
            DLeave::where('id_submission', $request->id)->update(['approve_handover' => true]);
            return Redirect::route('leave.status.index')->with('success', "Successfull submit leave");
        }

        //event activity log
        $subjectLog = $submission;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return Redirect::route('leave.status.index')->with('success', "Successfull submit to handover");
    }

    public function preview($id_tEmployeeSubmission)
    {
        $this->authorize('view', DLeave::class);
        $submission = TEmployeeSubmission::getLeavePreview($id_tEmployeeSubmission);
        $proposeEmployee = Employee::getWithPositionNowById($submission);
        $activities = Activity::with(['causer', 'subject'])->where('log_name', 'employee_leave_log')->where('subject_id', $id_tEmployeeSubmission)->orderBy('id', 'DESC')->get();
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-leave.json' : 'lang/en-leave.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        if (auth()->user()->roles == 'user') {
            return Inertia::render('User/Leave/preview', [
                'breadcrumbItems' => array(
                    [
                        'icon'    => "fa-home",
                        'title'   => "Dashboard",
                        'href'    => "dashboard"
                    ],
                    [
                        'title'   => "Leave Status",
                        'href'    => "leave.status.index"
                    ],
                    [
                        'title'   => $submission->dleave->code,
                        'active'  => true
                    ]
                ),
                'dataActivities' => $activities,
                'dataLeave' => $submission,
                'proposeEmployee' => $proposeEmployee,
                'translations_leave' => $translationsJson->original,
            ]);
        } else {
            return Inertia::render('User/Leave/preview', [
                'breadcrumbItems' => array(
                    [
                        'icon'    => "fa-home",
                        'title'   => "Dashboard",
                        'href'    => "dashboard"
                    ],
                    [
                        'title'   => "Leave List",
                        'href'    => "leave-list.index"
                    ],
                    [
                        'title'   => $submission->dleave->code,
                        'active'  => true
                    ]
                ),
                'dataActivities' => $activities,
                'dataLeave' => $submission,
                'proposeEmployee' => $proposeEmployee,
                'translations_leave' => $translationsJson->original,
            ]);
        }
    }

    public function approving(Request $request, $id)
    {
        $approver = DSubmissionApproval::where('id', $id)->first();
        $this->authorize('approving', [DLeave::class, $approver]);

        $status_approver = $request->input('variant');
        $msg = ($request->input('message')) ? $request->input('message') : null;
        $message = ($msg ? "with message ($msg)" : "");
        $submission = TEmployeeSubmission::where('id', $approver->id_submission)->with('proposeemployee')->with('dleave')->first();
        $approver->status = $status_approver;
        $approver->msg = $msg;
        $approver->save();


        $info = [
            'url_mail_approver' => route('approval.leave.detail', $submission->id),
            'url_notify_propose' => route('leave.status.preview', $submission->id),
            'type' => 'Leave',
            'detail' => $submission->dleave,
            'status_approver' => $status_approver,
            'message' => $message
        ];

        event(new OnActionSubmission($info, $submission, $approver, $this->logName));

        return Redirect::route('approval.leave.index')->with('success', "Successfull " . $request->input('variant'));
    }

    public function serviceProfileStore(Request $request)
    {
        if (in_array(auth()->user()->roles, ['admin', 'super'])) {
            return $this->storeByAdmin($request, $request->employee);
        } else {
            return $this->store($request, auth()->user()->id_employee);
        }
    }

    public function serviceProfileUpdate(Request $request, $id_leave)
    {
        return $this->update($request, $id_leave);
    }

    protected function store(Request $request, $id_employee)
    {
        $request->validate([
            'from'          => 'required',
            'until'         => 'required',
            'reason'        => 'required',
            'use'           => 'required|numeric|min:1',
            'attachment'    => 'nullable|file',
            'type'          => 'required|exists:App\Models\RefLeaveType,id',
            'emp_leave_quota' => 'nullable|exists:App\Models\DEmployeeLeaveQuota,id',
        ]);

        if ($request->department != 'BOD') {
            $request->validate([
                'handover'      => 'required|exists:App\Models\Employee,id',
            ]);
        }

        $tEmployeeSubmission = TEmployeeSubmission::create([
            'id_employee'           => $id_employee,
            'id_submission_type'    => $this->refSubmission->id,
            'status'                => 'edit',
        ]);
        // event stored
        event(new OnDLeaveStored($request, $tEmployeeSubmission));
        $dataLeave = TEmployeeSubmission::where('id', $tEmployeeSubmission->id)->with(['dleave' => function ($dleave) {
            return $dleave->with('ref_leave_type')->with('emp_leave_quota');
        }])->with('attachment')->first();

        return response()->json([
            'status' => 200,
            'message' => "Successfull insert leave.",
            'tEmployeeSubmission' => $dataLeave,
        ]);
    }

    public function storeByAdmin(Request $request, $id_employee)
    {
        $request->validate([
            'from'          => 'required',
            'until'         => 'required',
            'reason'        => 'required',
            'use'           => 'required|numeric|min:1',
            'attachment'    => 'nullable|file',
            'type'          => 'required|exists:App\Models\RefLeaveType,id',
            'emp_leave_quota' => 'nullable|exists:App\Models\DEmployeeLeaveQuota,id',
        ]);

        $tEmployeeSubmission = TEmployeeSubmission::create([
            'id_employee'           => $id_employee,
            'id_submission_type'    => $this->refSubmission->id,
            'status'                => 'approve',
        ]);

        event(new OnDLeaveStored($request, $tEmployeeSubmission));
        return Redirect::route('leave-list.index')->with('success', "Successfull submit leave.");
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id_submission)
    {
        $tEmployeeSubmission = TEmployeeSubmission::where('id', $id_submission)->first();
        $this->authorize('update', [DLeave::class, $tEmployeeSubmission]);

        $request->validate([
            'from'          => 'required',
            'until'         => 'required',
            'reason'        => 'required',
            'use'           => 'required|numeric|min:1',
            'attachment'    => 'nullable|file',
            'type'          => 'required|exists:App\Models\RefLeaveType,id',
            'emp_leave_quota' => 'nullable|exists:App\Models\DEmployeeLeaveQuota,id',
        ]);

        if ($request->department != 'BOD') {
            $request->validate(['handover' => 'required|exists:App\Models\Employee,id']);
        }

        // event update
        event(new OnDLeaveUpdated($request, $tEmployeeSubmission));

        $data = TEmployeeSubmission::where('id', $request->input('id_submission'))->with(['dleave' => function ($dleave) {
            return $dleave->with('ref_leave_type')->with('emp_leave_quota');
        }])->with('attachment')->first();

        return response()->json([
            'status' => 200,
            'message' => "Successfull update leave.",
            'tEmployeeSubmission' => $data,
        ]);
    }

    public function updateLeaveQuota(Request $request, DEmployeeLeaveQuota $empLeaveQuota)
    {
        $this->authorize('update', DEmployeeLeaveQuota::class);
        $request->validate([
            'quota' => 'required|numeric',
            'bl_quota' => 'required|numeric',
            'start_date' => 'required|date',
            'expired_date' => 'required|date',
            'is_special' => 'required|boolean',
            'claim_at' => 'nullable',
        ]);

        $empLeaveQuota->update([
            'quota' => $request->quota,
            'bl_quota' => $request->bl_quota,
            'start_date' => $request->start_date,
            'expired_date' => $request->expired_date,
            'is_special' => $request->is_special,
            'claim_at' => $request->claim_at,
        ]);

        //event activity log
        $logMessage = "Annual Leave Quota has been updated";
        $subjectLog = $empLeaveQuota->employee;
        event(new OnLoggingActivity('employee_log', $logMessage, $subjectLog));

        return Redirect::back()->with('success', "Successfull updated");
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
        $this->authorize('delete', [DLeave::class, $tEmployeeSubmission]);
        $tEmployeeSubmission->delete();
        return Redirect::back()->with('success', "Submission sucessfull deleted.");
    }

    public function serviceAttachDestroy(DSubmissionAttachment $submissionAttachment)
    {
        $submissionAttachment->delete();

        return response()->json([
            'status' => 200,
            'message' => "Successfull delete attachment."
        ]);
    }

    public function getUsedLeaveEmp($id_employee)
    {
        $used_annual_leave_now = TEmployeeSubmission::getUsedLeaveNow($this->refSubmission->id, $id_employee, 'AL');
        $used_maternity_leave_now = TEmployeeSubmission::getUsedLeaveNow($this->refSubmission->id, $id_employee, 'ML');

        return response()->json([
            'status' => 200,
            'used_annual_leave_now' => $used_annual_leave_now,
            'used_maternity_leave_now' => $used_maternity_leave_now
        ]);
    }

    public function getUsedAllLeaveEmp($id_employee)
    {
        $getEmployeeLeaveQuotas = getEmployeeLeaveQuotas($id_employee);

        return response()->json([
            'status' => 200,
            'empLeaveQuota' => $getEmployeeLeaveQuotas['empLeaveQuota'],
            'remainAnnualQuotas' => $getEmployeeLeaveQuotas['remainAnnualQuotasProfile'],
            'used_maternity_leave_now' => $getEmployeeLeaveQuotas['used_maternity_leave_now'],
        ]);
    }

    public function report(Request $request)
    {
        $this->authorize('viewReport', DLeave::class);
        $id_branch = auth()->user()->id_branch;

        if ($request->selectedMonth) {
            $month = Carbon::parse($request->selectedMonth)->month;
            $year = Carbon::parse($request->selectedMonth)->year;
            $month_now = Carbon::createFromDate($year, $month, 24)->isoFormat('YYYY-MM-DD');
            $last_month = Carbon::createFromDate($year, $month, 25)->subMonth()->isoFormat('YYYY-MM-DD');
        } else {
            $month_now = null;
            $last_month = null;
            // $month_now = Carbon::createFromDate(null, null, 24)->isoFormat('YYYY-MM-DD');
            // $last_month = Carbon::createFromDate(null, null, 25)->subMonth()->isoFormat('YYYY-MM-DD');
        }
        if ($id_branch) $request->replace(['checkedBranch' => $id_branch, 'adminBranch' => true]);

        // $year_period = $request->selectedYear ?? RefAnnualPeriod::where('start_date', '<', Carbon::now()->isoFormat('YYYY-MM-DD'))->where('expired_date', '>', Carbon::now()->isoFormat('YYYY-MM-DD'))->first()->year;
        $leave_report = TEmployeeSubmission::getLeaveReport($request, $last_month, $month_now, $this->appConfig->annual_leave_position)->paginate(10);
        $dataExport = TEmployeeSubmission::getLeaveReport($request, $last_month, $month_now, $this->appConfig->annual_leave_position)->get();
        $dataYears = DEmployeeLeaveQuota::getYearPeriod();
        // $used_mass_leave = RefHoliday::getUsedMassLeaveReport($year_period);
        $dataDepartments = Department::where('department_name', '<>', 'NULL')->get();
        $dataBranches = Branch::where('branch_name', '<>', 'NULL')->get();

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-ref.json' : 'lang/en-ref.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Admin/Report/leaveReport', [
            'perPage' => 10,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Leave Report",
                    'href'    => "leave.report"
                ],
            ),
            'dataBranches' => $dataBranches,
            'dataDepartments' => $dataDepartments,
            'dataExport' => $dataExport,
            'dataLeaveReports' => $leave_report,
            'dataYears' => $dataYears,
            'translations_ref' => $translationsJson->original,
            // 'used_mass_leave' => $used_mass_leave,
            // 'yearPeriod' => $year_period,
            'can' => [
                'filterByBranch' => auth()->user()->can('filterByBranch', DLeave::class),
                'filterByDepartment' => auth()->user()->can('filterByDepartment', DLeave::class),
            ]
        ]);
    }
}
