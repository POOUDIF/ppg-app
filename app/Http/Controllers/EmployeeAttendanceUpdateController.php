<?php

namespace App\Http\Controllers;

use App\AppConfig;
use App\Events\OnLoggingActivity;
use App\Models\DEmployeeAttendance;
use App\Models\Employee;
use App\Models\PositionLevel;
use App\Models\ReqUpdateAttendance;
use App\Models\UserConfig;
use App\Notifications\ApprovalNotification;
use ExpoSDK\Expo;
use ExpoSDK\ExpoMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use phpDocumentor\Reflection\Types\Boolean;

class EmployeeAttendanceUpdateController extends Controller
{
    private $logName;

    public function __construct()
    {
        $this->logName = 'employee_attendance_log';
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function indexApproval(Request $request)
    {
        $this->authorize('viewApprovalAny', DEmployeeAttendance::class);
        $tab = 'submit';
        $is_active = null;
        if ($request->has('tab')) {
            $tab = $request->input('tab');
        }

        $children = [];
        $positionLevel = PositionLevel::getChildrens(auth()->user()->id_employee);
        if ($positionLevel) {
            $arrayFiltered = filterFirstDescendantPositions($positionLevel->descendants->toArray(), 1);
            if ($arrayFiltered) $children = $arrayFiltered->pluck('id_employee');
        }

        $attendance = DEmployeeAttendance::getEmployeeAttendanceUpdate($admin = false, $request, $children, $is_active = null, $tab);

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-attendance.json' : 'lang/en-attendance.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Approval/AttendanceUpdate', [
            'dataAttendances' => $attendance->paginate(10),
            'perPage' => 10,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon' => "fa-home",
                    'title' => "Dashboard",
                    'href' => "dashboard",
                ],
                [
                    'title' => "Approval Attendance Update",
                    'active' => true
                ],
            ),
            'tab' => ['submit', 'approve', 'reject'],
            'translations_attendance' => $translationsJson->original,
            'counttab' => [
                'submit' => DEmployeeAttendance::getEmployeeAttendanceUpdate($admin = false, $request, $children, $is_active = null, 'submit')->count(),
                'approve' => DEmployeeAttendance::getEmployeeAttendanceUpdate($admin = false, $request, $children, $is_active = null, 'approve')->count(),
                'reject' => DEmployeeAttendance::getEmployeeAttendanceUpdate($admin = false, $request, $children, $is_active = null, 'reject')->count(),
            ],
            '__approving' => 'approval.attendance-update.approving',
            '__index' => 'approval.attendance-update.index'
        ]);
    }

    public function indexApprovalApi(Request $request)
    {
        $this->authorize('viewApprovalAny', DEmployeeAttendance::class);
        $is_active = null;
        $children = [];
        $positionLevel = PositionLevel::getChildrens(auth('api_mobile')->user()->id_employee);
        if ($positionLevel) {
            $arrayFiltered = filterFirstDescendantPositions($positionLevel->descendants->toArray(), 1);
            if ($arrayFiltered) $children = $arrayFiltered->pluck('id_employee');
        }
        $attendance = DEmployeeAttendance::getEmployeeAttendanceUpdate($admin = false, $request, $children, $is_active = null, "submit")->simplePaginate(4);
        $countSubmitReqAttendance = DEmployeeAttendance::getEmployeeAttendanceUpdate($admin = false, $request, $children, $is_active = null, 'submit')->count();
        // return response()->json($attendance, $countSubmitReqAttendance);
        return response()->json([
            'dataApprovalAttendance' => $attendance,
            'countSubmitReqAttendance' => $countSubmitReqAttendance,
        ]);
    }

    public function indexAdminList(Request $request)
    {
        $this->authorize('adminViewAny', DEmployeeAttendance::class);
        $tab = null;
        if ($request->has('tab')) {
            $tab = $request->input('tab') == 'active' ? true : false;
        }
        $id_branch = auth()->user()->id_branch;
        $employeesBranch = null;
        if ($id_branch) {
            $employeesBranch = Employee::with(['position_now' => function ($query) {
                $query->with('position');
            }])->whereHas('position_now', fn ($q) => $q->where('id_branch', $id_branch))->whereNull('terminated_at')->get();
        }

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-attendance.json' : 'lang/en-attendance.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        $onProcessStatuses = ['submit', 'approve'];
        $attendance = DEmployeeAttendance::getEmployeeAttendanceUpdate($admin = true, $request, $children = [], $tab, $tab === null ? $onProcessStatuses : 'approve', $employeesBranch);
        return Inertia::render('Admin/Attendance/AttendanceUpdate', [
            'dataAttendances' => $attendance->paginate(10),
            'translations_attendance' => $translationsJson->original,
            'perPage' => 10,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon' => "fa-home",
                    'title' => "Dashboard",
                    'href' => "dashboard",
                ],
                [
                    'title' => "Approval Attendance Update",
                    'active' => true
                ],
            ),
            'tab' => [null, 'active', 'inactive'],
            'counttab' => [
                'submit' => DEmployeeAttendance::getEmployeeAttendanceUpdate($admin = true, $request, $children = [], null, $onProcessStatuses, $employeesBranch)->count(),
                'approve' => DEmployeeAttendance::getEmployeeAttendanceUpdate($admin = true, $request, $children = [], true, 'approve', $employeesBranch)->count(),
                'reject' => DEmployeeAttendance::getEmployeeAttendanceUpdate($admin = true, $request, $children = [], false, 'approve', $employeesBranch)->count(),
            ],
            '__approving' => 'approval.attendance-update.activation',
            '__approvingall' => 'approval.attendance-update.activationall',
            '__index' => 'attendance-update-list'
        ]);
    }

    public function approving(Request $request, DEmployeeAttendance $dEmployeeAttendance)
    {
        $this->authorize('approval', $dEmployeeAttendance);
        $request->validate([
            'variant'         => 'required',
        ]);
        $this->actionAttendanceUpdate($request, $dEmployeeAttendance);

        $responseMsg = "Successfull " . $request->input('variant');
        if ($request->accepts('application/json')) {
            return response()->json([
                'status' => 200,
                'message' => $responseMsg,
            ]);
        }
        return Redirect::route('approval.attendance-update.index')->with('success', "Successfull " . $request->input('variant'));
    }

    public function activation(Request $request, DEmployeeAttendance $dEmployeeAttendance)
    {
        $this->authorize('activation', DEmployeeAttendance::class);
        $this->actionAttendanceUpdate($request, $dEmployeeAttendance, $activation = true);
        return Redirect::route('attendance-update-list')->with('success', "Successfull " . $request->input('variant'));
    }

    public function activationAll(Request $request)
    {
        $this->authorize('activation', DEmployeeAttendance::class);
        $id_branch = $request->id;
        if ($id_branch) {
            $employeesBranch = Employee::with(['position_now' => function ($query) {
                $query->with('position');
            }])->whereHas('position_now', fn ($q) => $q->where('id_branch', $id_branch))->whereNull('terminated_at')->get();

            $attendance = DEmployeeAttendance::with(['employee' => function ($employee) use ($id_branch) {
                $employee->with(['position_now' => function ($query) {
                    $query->with('position');
                }])->whereHas('position_now', fn ($q) => $q->where('id_branch', $id_branch))->whereNull('terminated_at');
            }])->with('reqUpdateAttendance')->whereHas('reqUpdateAttendance', function ($query) {
                $query->whereIn('status', ['submit', 'approve'])->whereNull('is_active');
            })->whereIn('id_employee', $employeesBranch->pluck('id'))->select('id')->get();
            ReqUpdateAttendance::whereIn('id_employee_attendance', $attendance->pluck('id'))->update(['is_active' => true, 'status' => 'approve']);
        } else {
            ReqUpdateAttendance::whereIn('status', ['submit', 'approve'])->whereNull('is_active')->update(['is_active' => true, 'status' => 'approve']);
        }

        //event activity log
        $subjectLog = auth()->user()->employee;
        $logMessage = "Approving all request attendance update";
        event(new OnLoggingActivity('employee_log', $logMessage, $subjectLog));

        return Redirect::route('attendance-update-list')->with('success', "Successfull " . $request->input('variant'));
    }

    private function actionAttendanceUpdate(Request $request, DEmployeeAttendance $dEmployeeAttendance, $activation = false)
    {
        $status_msg = 'approved';
        $approver = 'Supervisor';
        if ($request->input('variant') == 'reject') $status_msg = 'rejected';

        if ($activation) {
            $approver = 'Admin';
            $dEmployeeAttendance->reqUpdateAttendance->is_active = ($request->input('variant') == 'reject') ? false : true;
            // If still in 'submit' state, treat admin approval as bypassing supervisor step
            if ($dEmployeeAttendance->reqUpdateAttendance->status === 'submit') {
                $dEmployeeAttendance->reqUpdateAttendance->status = $request->input('variant') === 'reject' ? 'reject' : 'approve';
            }
            // Retrieve and decode the current message
            $currentMessage = $dEmployeeAttendance->reqUpdateAttendance->message ? json_decode($dEmployeeAttendance->reqUpdateAttendance->message, true) : [];

            // Update or insert the hrd_msg
            if ($request->input('message')) {
                $currentMessage['hrd_msg'] = $request->input('message');
            }

            // Encode and save the updated message
            $dEmployeeAttendance->reqUpdateAttendance->message = json_encode($currentMessage);
        } else {
            $dEmployeeAttendance->reqUpdateAttendance->status = $request->input('variant');
            // Retrieve and decode the current message
            $currentMessage = $dEmployeeAttendance->reqUpdateAttendance->message ? json_decode($dEmployeeAttendance->reqUpdateAttendance->message, true) : [];

            // Update or insert the approver_msg
            if ($request->input('message')) {
                $currentMessage['approver_msg'] = $request->input('message');
            }

            // Encode and save the updated message
            $dEmployeeAttendance->reqUpdateAttendance->message = json_encode($currentMessage);
        }

        $dEmployeeAttendance->push();

        $detailspropose = [
            'doc_no'  => $dEmployeeAttendance->attendance_date,
            'attendance_id'  => $dEmployeeAttendance->id,
            'submission_type' => "Attendance Update",
            'subject' => "Attendance Update Approval {$dEmployeeAttendance->attendance_date} {$status_msg}",
            'message' => "Attendance Update Approval {$dEmployeeAttendance->attendance_date} has {$status_msg} by {$approver}",
            'type'    => 'info',
            'status_approver' => $request->input('variant'),
        ];

        $attendanceDate = date('d/m/Y', strtotime($dEmployeeAttendance->attendance_date));

        if ($request->input('variant') == 'approve') {
            $appConfig = AppConfig::first();
            $details = [
                'info_submission' => $dEmployeeAttendance->reqUpdateAttendance,
                'proposeEmp' =>  "{$dEmployeeAttendance->employee->firstname} {$dEmployeeAttendance->employee->lastname}",
                'submission_type' => "UpdateAttendance",
                'subject' => "{$dEmployeeAttendance->employee->firstname} {$dEmployeeAttendance->employee->lastname}'s Update Attendance request has been approved by {$approver}"
            ];

            // dd($appConfig->email_cc);
            if ($appConfig->email_cc != null) {
                $emailCC = explode(",", $appConfig->email_cc);
                // notif to HR Mail if submission is approve
                Mail::send('emails.notifEmailAllActivityHRIS', $details, function ($message) use ($emailCC, $details) {
                    $message->to($emailCC)
                        ->subject($details["subject"]);
                });
            }
        }

        //event activity log
        $logMessage = "Attendance Update Approval {$attendanceDate} has been {$status_msg}";
        $subjectLog = $dEmployeeAttendance->employee;
        $properties = ['key' => 'status', 'value' => $request->input('variant') == 'reject' ? 'danger' : 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));
        Mail::to($dEmployeeAttendance->employee->email)->send(new \App\Mail\NotifUserProposeMail($detailspropose));

        $dEmployeeAttendance->employee->user->notify(new ApprovalNotification($detailspropose, route('employee.attendance.index', $dEmployeeAttendance->id_employee)));
        // notif to expo app
        $userSupervisorPushTokens = $dEmployeeAttendance->employee->user->pushTokens;
        if ($userSupervisorPushTokens->count() > 0) {
            $expoMessage = (new ExpoMessage([
                'title' => $detailspropose['subject'],
                'body' => $detailspropose['message'],
            ]))
                ->setData($detailspropose)
                ->setChannelId('default')
                ->setBadge(0)
                ->playSound();

            (new Expo(null, ['verify' => false]))->send($expoMessage)->to($userSupervisorPushTokens->pluck('token')->toArray())->push();
        }
    }
}
