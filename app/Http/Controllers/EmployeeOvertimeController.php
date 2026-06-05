<?php

namespace App\Http\Controllers;

use App\Events\OnActionSubmission;
use App\Events\OnDOvertimeStored;
use App\Events\OnDOvertimeUpdated;
use App\Events\OnDPermitStored;
use App\Events\OnDPermitUpdated;
use App\Models\Branch;
use App\Models\DEmployeeAttendance;
use App\Models\DOvertime;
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
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;

class EmployeeOvertimeController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function __construct()
    {
        $this->refSubmission = Ref_Submission_Type::where('alias', 'OSM')->first();
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', DOvertime::class);

        $tab = 'submit';
        if ($request->has('tab')) {
            $tab = $request->input('tab');
        }

        $id_ref_submission_permit = Ref_Submission_Type::where('alias', 'PSM')->first()->id;
        $id_ref_submission_leave = Ref_Submission_Type::where('alias', 'LSM')->first()->id;
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-overtime.json' : 'lang/en-overtime.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Overtime', [
            'dataDraftOvertimes' => DOvertime::getSubmission($this->refSubmission->id, $request, auth()->user()->id_employee)->paginate(10),
            'dataOvertimes' => DOvertime::getSubmission($this->refSubmission->id, $request, auth()->user()->id_employee, $tab)->paginate(10),
            'dataLeaveDate' => TEmployeeSubmission::getSubmissionDate($id_ref_submission_leave, 'd_leaves', auth()->user()->id_employee)->get(),
            'dataPermitDate' => TEmployeeSubmission::getSubmissionDate($id_ref_submission_permit, 'd_permits', auth()->user()->id_employee)->get(),
            'currentSort' => ($request->sort) ? $request->sort : '',
            'currentSortDir' => ($request->sortdir) ? $request->sortdir : '',
            'translations_overtime' => $translationsJson->original,
            'perPage' => 10,
            'filters' => $request->all(),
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
                    'title'   => "Overtime",
                    'active'  => true
                ],
            ),
            'tab' => ['submit', 'approve', 'reject', 'revisi'],
            'counttab' => [
                'submit' => DOvertime::getSubmission($this->refSubmission->id, $request, auth()->user()->id_employee, 'submit')->count(),
                'approve' => DOvertime::getSubmission($this->refSubmission->id, $request, auth()->user()->id_employee, 'approve')->count(),
                'reject' => DOvertime::getSubmission($this->refSubmission->id, $request, auth()->user()->id_employee, 'reject')->count(),
                'revisi' => DOvertime::getSubmission($this->refSubmission->id, $request, auth()->user()->id_employee, 'revisi')->count(),
            ],
            'can' => [
                'action_add' => auth()->user()->can('action', DOvertime::class),
                'action_update' => auth()->user()->can('action', DOvertime::class),
                'action_delete' => auth()->user()->can('action', DOvertime::class),
            ],
            '__senddraft' => 'overtime.senddraft',
            '__preview' => 'overtime.preview'
        ]);
    }

    public function indexApproval(Request $request)
    {
        $this->authorize('viewAny', DOvertime::class);

        $tab = 'submit';
        if ($request->has('tab')) {
            $tab = $request->input('tab');
        }

        $overtimes = TEmployeeSubmission::getOvertimeWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, $tab, $request)->paginate(10);

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-overtime.json' : 'lang/en-overtime.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Approval/Overtime', [
            'dataOvertimes' => $overtimes,
            'translations_overtime' => $translationsJson->original,
            'perPage' => 10,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon' => "fa-home",
                    'title' => "Dashboard",
                    'href' => "dashboard",
                ],
                [
                    'title' => "Approval Overtime",
                    'active' => true
                ],
            ),
            'tab' => ['submit', 'approve', 'reject', 'revisi'],
            'counttab' => [
                'submit' => TEmployeeSubmission::getOvertimeWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'submit')->count(),
                'approve' => TEmployeeSubmission::getOvertimeWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'approve')->count(),
                'reject' => TEmployeeSubmission::getOvertimeWithLastApprover($this->refSubmission->id, auth()->user()->id_employee, 'reject')->count(),
                'revisi' => TEmployeeSubmission::getOvertimeWithLastApprover($this->refSubmission->if, auth()->user()->id_employee, 'revisi')->count(),
            ],
            '__approving' => 'approval.overtime.approving',
            '__detail' => 'approval.overtime.detail',
            '__index' => 'approval.overtime.index'
        ]);
    }

    public function indexList(Request $request)
    {
        $this->authorize('viewAnyList', TEmployeeSubmission::class);
        $dataOvertimes = TEmployeeSubmission::getOvertimeList($this->refSubmission->id, $request, 'approve')->paginate(10);
        $dataBranch = Branch::where('branch_name', '<>', 'NULL')->get();
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-overtime.json' : 'lang/en-overtime.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Admin/Attendance/Overtime/list', [
            'perPage' => 10,
            'filters' => $request->all(),
            // 'can' =>  [
            //     'action_validating' => auth()->user()->can('actionValidating', DOvertime::class),
            // ],
            'dataOvertimes' => $dataOvertimes,
            'dataBranch' => $dataBranch,
            'translations_overtime' => $translationsJson->original,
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
                    'title'  => "Overtime List",
                    'active' => true
                ],
            ),
            '__preview' => 'overtime-list.preview',
            '__employeedetail' => 'employee.show',
            // '__validating' => 'overtime-list.validating',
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
        $this->authorize('create', DOvertime::class);
        return $this->store($request, auth()->user()->id_employee);
    }

    protected function store(Request $request, $id_employee)
    {
        $request->validate([
            'purpose'       => 'required',
            'members'       => 'required|array',
            'date_range'    => 'required|array',
            'detail'        => 'nullable',
            'attachment'    => 'nullable|file',
            'type'          => 'required|exists:App\Models\RefOvertimeType,id',
        ]);

        $tEmployeeSubmission = TEmployeeSubmission::create([
            'id_employee'           => $id_employee,
            'id_submission_type'    => $this->refSubmission->id,
            'status'                => 'edit',
        ]);

        // event stored
        event(new OnDOvertimeStored($request, $tEmployeeSubmission));

        $data = DOvertime::with(['submission' => function ($submission) {
            $submission->with('attachment');
        }])
            ->with('ref_overtime_type')
            ->with(['members' => function ($members) {
                $members->select('id', 'firstname', 'lastname');
            }])
            ->where('id_submission', $tEmployeeSubmission->id)->first();

        return response()->json([
            'status' => 200,
            'message' => "Successfull insert overtime.",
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
        $this->authorize('view', DOvertime::class);
        $submission = TEmployeeSubmission::getOvertimePreview($id_tEmployeeSubmission);
        $proposeEmployee = Employee::getWithPositionNowById($submission);
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-overtime.json' : 'lang/en-overtime.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Overtime/preview', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Overtime",
                    'href'    => "overtime.index"
                ],
                [
                    'title'   => $submission->dovertime->code,
                    'active'  => true
                ]
            ),
            'dataOvertime' => $submission,
            'proposeEmployee' => $proposeEmployee,
            'translations_overtime' => $translationsJson->original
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
        $this->authorize('update', [DOvertime::class, $tEmployeeSubmission]);
        $request->validate([
            'purpose'       => 'required',
            'members'       => 'required|array',
            'date_range'    => 'required|array',
            'detail'        => 'nullable',
            'attachment'    => 'nullable|file',
            'type'          => 'required|exists:App\Models\RefOvertimeType,id',
        ]);

        // event update
        event(new OnDOvertimeUpdated($request, $tEmployeeSubmission));

        $data = DOvertime::with(['submission' => function ($submission) {
            $submission->with('attachment');
        }])
            ->with('ref_overtime_type')
            ->with(['members' => function ($members) {
                $members->select('id', 'firstname', 'lastname');
            }])
            ->where('id_submission', $tEmployeeSubmission->id)->first();


        return response()->json([
            'status' => 200,
            'message' => "Successfull update overtime.",
            'tEmployeeSubmission' => $data,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(TEmployeeSubmission $tEmployeeSubmission)
    {
        $this->authorize('delete', [DOvertime::class, $tEmployeeSubmission]);
        $tEmployeeSubmission->delete();
        return Redirect::back()->with('success', "Submission successfull deleted");
    }

    public function senddraft(Request $request, TEmployeeSubmission $tEmployeeSubmission)
    {
        $this->authorize('sendDraft', [DOvertime::class, $tEmployeeSubmission]);

        $tEmployeeSubmission->update([
            'status'   => 'edit'
        ]);

        if ($tEmployeeSubmission->dovertime['hrd_status'] != 'revisi') {
            DSubmissionApproval::where('id_submission', $tEmployeeSubmission->id)->update([
                'status'   => 'edit'
            ]);
        }

        return Redirect::route('overtime.index')->with('success', "overtime form has sent to draft.");
    }

    public function propose(Request $request, TEmployeeSubmission $tEmployeeSubmission)
    {
        $this->authorize('propose', [DOvertime::class, $tEmployeeSubmission]);
        $tEmployeeSubmission->status = 'submit';
        $tEmployeeSubmission->save();
        $tEmployeeSubmission->approvers()->update(['status' => 'submit']);
        $firstApprover = $tEmployeeSubmission->approver()->orderBy('idx', 'asc')->first();

        $currentOvertime = 1;
        // kalo tipe yang current maka auto update di attendance jadi overtime
        if ($tEmployeeSubmission->dovertime->ref_overtime_type->id === $currentOvertime) {
            $overtime =  16;
            DEmployeeAttendance::whereIn('id_employee', $tEmployeeSubmission->dovertime->members)->where('attendance_date', $tEmployeeSubmission->dovertime->date_range[0])
                ->update(['id_type' => $overtime, 'id_submission' => $tEmployeeSubmission->id]);
        }

        $mailApprover = $firstApprover->employee->email;
        $details = [
            'subject' => "Overtime Approval {$tEmployeeSubmission->dovertime->code}",
            'url'     => route('approval.overtime.detail', $tEmployeeSubmission->id),
            'info_submission' => $tEmployeeSubmission->dovertime,
            'proposeEmp' => $tEmployeeSubmission->proposeemployee->fullname,
            'submission_type' => 'Overtime',
            'overtime_type' => $tEmployeeSubmission->dovertime->ref_overtime_type->name,
            'members' => Employee::wherein('id', $tEmployeeSubmission->dovertime->members)->select('id', 'firstname', 'lastname')->get()
        ];

        $detailapprovers = [
            'doc_no'   => $tEmployeeSubmission->dovertime->code,
            'type'     => "warning",
            'subject' => "New submission overtime {$tEmployeeSubmission->dovertime->code}. Click here for approve"
        ];

        Mail::to($mailApprover)->send(new \App\Mail\ApprovalSubmissionMail($details));
        $firstApprover->employee->user->notify(new ApprovalNotification($detailapprovers, route('approval.overtime.detail', $tEmployeeSubmission->id)));
        return Redirect::route('overtime.index')->with('success', "Successfull submit to approver");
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
        $this->authorize('approving', [DOvertime::class, $approver]);

        $status_approver = $request->input('variant');
        $msg = ($request->input('message')) ? $request->input('message') : null;
        $message = ($msg ? "with message ($msg)" : "");
        $submission = TEmployeeSubmission::where('id', $approver->id_submission)->with('proposeemployee')->with('dovertime')->first();
        $approver->status = $status_approver;
        $approver->msg = $msg;
        $approver->save();

        $info = [
            'url_mail_approver' => route('approval.overtime.detail', $submission->id),
            'url_notify_propose' => route('overtime.preview', $submission->id),
            'type' => 'Overtime',
            'detail' => $submission->dovertime,
            'status_approver' => $status_approver,
            'message' => $message,
            'overtime_type' => $submission->dovertime->ref_overtime_type->name,
            'members' => Employee::wherein('id', $submission->dovertime->members)->select('id', 'firstname', 'lastname')->get()
        ];

        event(new OnActionSubmission($info, $submission, $approver));
        return Redirect::route('approval.overtime.index')->with('success', "Successfull " . $request->input('variant'));
    }

    public function detailApproval(Request $request, $id)
    {

        $submission = TEmployeeSubmission::getOvertimeDetailWithCurrentApprover($id, auth()->user()->id_employee);
        $this->authorize('viewDetailApproval', [DOvertime::class, $submission]);
        $proposeEmployee = Employee::getWithPositionNowById($submission);

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-overtime.json' : 'lang/en-overtime.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Approval/Overtime/preview', [
            'dataOvertime' => $submission,
            'translations_overtime' => $translationsJson->original,
            'proposeEmployee' => $proposeEmployee,
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Approval Overtime",
                    'href'    => "approval.overtime.index"
                ],
                [
                    'title'   => $submission->dovertime->code,
                    'active'  => true
                ]
            ),
            '__approving'  => 'approval.overtime.approving',
        ]);
    }
}
