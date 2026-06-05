<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Exports\EmployeeAttendanceExport;
use App\Exports\MonthlyAttendanceExport;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DDeductMassLeave;
use App\Models\DEmployeeAttendance;
use App\Models\Employee;
use App\Models\PositionLevel;
use App\Models\Ref_Submission_Type;
use App\Models\RefHoliday;
use App\Models\RefWorkingHour;
use App\Models\ReqUpdateAttendance;
use App\Models\TEmployeeSubmission;
use App\Models\UserConfig;
use App\Notifications\ApprovalNotification;
use App\Notifications\FileReadyDownloadNotification;
use App\User;
use Carbon\Carbon;
use ExpoSDK\Expo;
use ExpoSDK\ExpoMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\Process\Process;

class EmployeeAttendanceController extends Controller
{
    public function indexProfile(Request $request)
    {
        // authorization untuk user profile
        $this->authorize('profileViewAny', DEmployeeAttendance::class);

        $startDate = Carbon::now()->startOfMonth()->subMonth(1);
        $endDate = Carbon::now();
        // $employee = Employee::where('id', $id)->with('title')->with('branch')->first();
        $attendance = DEmployeeAttendance::where('id_employee', auth()->user()->id_employee)->whereBetween('attendance_date', [$startDate, $endDate])->with('workingHour')->with('reqUpdateAttendance')->orderBy('attendance_date', 'DESC')->get();
        $activities = Activity::with(['causer', 'subject'])->where('log_name', 'employee_attendance_log')->where('subject_id', auth()->user()->id_employee)->orderBy('created_at', 'DESC')->limit(10)->get();

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-attendance.json' : 'lang/en-attendance.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Attendance', [
            'dataAttendances' => $attendance,
            'dataActivities' => $activities,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Attendance",
                    'active'  => true
                ],
                [
                    'title'   => "My Attendance",
                    'active'  => true
                ],
            ),
            'translations_attendance' => $translationsJson->original,
            // '__create'  => 'employee.create',
            // '__edit'    => 'employee.edit',
            // '__show'    => 'employee.show',
            // '__attendance' => 'employee.attendance',
            // '__destroy' => 'employee.destroy',
            // '__index'   => 'employee.index',
            // '__importexcel' => 'employee.importexcel'
        ]);
    }

    public function index(Request $request, $id_employee)
    {
        // authorization untuk admin dan supervisor
        $this->authorize('viewAny', DEmployeeAttendance::class);

        $employee = Employee::where('id', $id_employee)->with('title')->with('branch')->first();
        $title = "Employee";
        $preview_leave = "employee.attendance.submissionleave";
        $preview_permit = "employee.attendance.submissionpermit";

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-attendance.json' : 'lang/en-attendance.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        $startDate = Carbon::now()->firstOfMonth();
        $endDate = Carbon::now()->lastOfMonth();

        if ($request->input('search') && $request->selected == 'date') {
            $startDate = Carbon::parse($request->search[0]);
            $endDate = Carbon::parse($request->search[1]);
        }

        if ($request->input('search') && $request->selected == 'month') {
            $startDate = Carbon::parse($request->search);
            $endDate = Carbon::parse($request->search)->lastOfMonth();
        }

        if (auth()->user()->roles == 'user') {
            $title = "Subordinate";
            $preview_leave = "approval.leave.detail";
            $preview_permit = "approval.permit.detail";
            $limitMonth = Carbon::now()->firstOfMonth()->subMonths(2);
            if ($startDate->lessThan($limitMonth)) {
                $startDate = Carbon::parse('1900-01-01');
                $endDate = Carbon::parse('1900-01-01');
            }
        }

        $attendance = DEmployeeAttendance::where('id_employee', $id_employee)->whereBetween('attendance_date', [$startDate->toDateString(), $endDate->toDateString()])->with('submission')->with('workingHour')->with('reqUpdateAttendance')->orderBy('attendance_date', 'ASC')->get();
        $activities = Activity::with(['causer', 'subject'])->where('subject_id', $id_employee)->where('log_name', 'employee_attendance_log')->orderBy('created_at', 'DESC')->limit(10)->get();

        return Inertia::render('Employee/attendance', [
            'dataAttendances' => $attendance,
            'dataActivities' => $activities,
            'employee' => $employee,
            'filters' => $request->all(),
            'translations_attendance' => $translationsJson->original,
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => $title,
                    'href'  => "employee.index"
                ],
                [
                    'title'   => $employee->nik . ' - Attendance',
                    'active'  => true
                ]
            ),
            '__index'   => 'employee.attendance.index',
            "__preview_leave" => $preview_leave,
            "__preview_permit" => $preview_permit,
        ]);
    }

    public function previewSubmissionPermitDetail(Request $request, $id, $id_tEmployeeSubmission)
    {
        $employee = Employee::where('id', $id)->with('title')->with('branch')->first();
        $submission = TEmployeeSubmission::getPermitPreview($id_tEmployeeSubmission);
        $proposeEmployee = Employee::getWithPositionNowById($submission);
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-permit.json' : 'lang/en-permit.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));
        $activities = Activity::with(['causer', 'subject'])->where('log_name', 'employee_permit_log')->where('subject_id', $id_tEmployeeSubmission)->orderBy('created_at', 'DESC')->get();

        return Inertia::render('User/Permit/preview', [
            'dataPermit' => $submission,
            'dataActivities' => $activities,
            'translations_permit' => $translationsJson->original,
            'proposeEmployee' => $proposeEmployee,
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Employee",
                    'href'  => "employee.index"
                ],
                [
                    'title'   => $employee->nik . ' - Submission-permit',
                    'active'  => true
                ]
            ),
        ]);
    }

    public function previewSubmissionLeaveDetail(Request $request, $id, $id_tEmployeeSubmission)
    {
        $employee = Employee::where('id', $id)->with('title')->with('branch')->first();
        $submission = TEmployeeSubmission::getLeavePreview($id_tEmployeeSubmission);
        $proposeEmployee = Employee::getWithPositionNowById($submission);
        return Inertia::render('User/Leave/preview', [
            'dataLeave' => $submission,
            'proposeEmployee' => $proposeEmployee,
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Employee",
                    'href'  => "employee.index"
                ],
                [
                    'title'   => $employee->nik . ' - Submission-leave',
                    'active'  => true
                ]
            ),
        ]);
    }

    public function checkIn(Request $request)
    {
        $this->authorize('checkInOut', DEmployeeAttendance::class);
        $request->validate([
            'attendance_date' => 'required|date_equals:today',
            'id_ref_branch_location' => 'nullable',
            'lat' => 'required',
            'lng' => 'required',
            'img' => 'nullable'
            // 'fingerprint' => [
            //     'required',
            //     'string',
            //     function ($attribute, $value, $fail) {
            //         if ($value === 'foo') {
            //             $fail($attribute . ' is invalid.');
            //         }
            //     },
            // ],
        ]);
        $fileIn = null;
        if ($request->input('img')) {

            $base64_image = $request->input('img');
            $fileIn = $this->handleUploadAttendance($base64_image);
        }

        $now = Carbon::now();

        DEmployeeAttendance::updateOrCreate(
            ['id_employee' => auth()->user()->id_employee, 'attendance_date' => Carbon::today()->toDateString()],
            [
                'id_employee'               => auth()->user()->id_employee,
                'id_ref_working_hour'       => $request->input('working_hour'),
                'id_type'                   => $this->getIdTypeBycheckOvertime(3),
                'id_ref_branch_location'    => $request->input('id_ref_branch_location'),
                'lat_in'                    => $request->input('lat'),
                'lng_in'                    => $request->input('lng'),
                'file_in'                   => $fileIn,
                'attendance_date'           => $request->input('attendance_date'),
                'check_in'                  => $now->format('H:i:s'),
                'check_in_datetime'         => $now,
            ]
        );

        if ($request->type_attendance == 17) {
            $holiday = RefHoliday::where('date', $request->input('attendance_date'))->first();
            $getEmployeeLeaveQuotas = getEmployeeLeaveQuotas(auth()->user()->id_employee);
            if ($getEmployeeLeaveQuotas['empLeaveQuota']->id != null) {
                $deductMassLeave = DDeductMassLeave::where('id_d_emp_leave_quota', $getEmployeeLeaveQuotas['empLeaveQuota']->id)->where('id_ref_holiday', $holiday->id)->first();
                $deductMassLeave->delete();
            }
        }
        return response()->json([
            'status' => 200,
            'success' => "Successfull Check In."
        ], 200);
    }

    public function checkOut(Request $request)
    {
        $this->authorize('checkInOut', DEmployeeAttendance::class);

        $request->validate([
            'attendance_date' => 'required|date_equals:today',
            'id_ref_branch_location' => 'nullable',
            'lat' => 'required',
            'lng' => 'required',
            'img' => 'nullable'
        ]);
        // $this->authorize('create', RefWorkingHour::class);
        $fileOut = null;
        if ($request->input('img')) {

            $base64_image = $request->input('img');
            $fileOut = $this->handleUploadAttendance($base64_image);
        }

        $now = Carbon::now();
        $attendanceNow = DEmployeeAttendance::where('id_employee', auth()->user()->id_employee)->where('attendance_date', Carbon::today()->toDateString())->first();
        if (!$attendanceNow) {
            //yesterday
            $attendanceNow = DEmployeeAttendance::where('id_employee', auth()->user()->id_employee)->where('attendance_date', Carbon::now()->subDay()->toDateString())->first();
        }

        $attendanceNow->update(
            [
                'check_out'                  => $now->format('H:i:s'),
                'check_out_datetime'         => $now,
                'id_type'                    => $this->getIdTypeBycheckOvertime(9),
                'id_ref_branch_location'    => $request->input('id_ref_branch_location'),
                'lat_out'                    => $request->input('lat'),
                'file_out'                   => $fileOut,
                'lng_out'                    => $request->input('lng'),
            ]
        );

        return response()->json([
            'status' => 200,
            'success' => "Successfull Check Out."
        ], 200);
    }

    public function requestUpdateAttendance(Request $request, DEmployeeAttendance $dEmployeeAttendance)
    {
        $this->authorize('requestUpdate', $dEmployeeAttendance);

        $request->validate([
            'attendance_date' => 'required',
            'check_in' => 'required',
            'check_out' => 'required',
            'description' => 'required',
        ]);
        $check_in = Carbon::parse($request->input('check_in'));
        $check_out = Carbon::parse($request->input('check_out'));
        $late_in = null;
        $early_out = null;
        $overtime = null;
        $working_hour = RefWorkingHour::where('id', $request->id_ref_working_hour)->first();

        //come in late
        if ($working_hour) {

            $currentAttendanceDate = new Carbon($request->input('attendance_date'));
            $time_in = $working_hour->time_in->setDateFrom($currentAttendanceDate);
            $lateDiff = $time_in->DiffInMinutes($check_in, false);
            if ($lateDiff <= 0) {
                $late_in = null;
            } else {
                $late_in =  $lateDiff;
            }

            //early out
            $time_out = $working_hour->time_out->setDateFrom($currentAttendanceDate);
            $earlyDiff = $check_out->DiffInMinutes($time_out, false);
            if ($earlyDiff <= 0) {
                $early_out = null;
            } else {
                $early_out =  $earlyDiff;
            }

            //overtime
            $lateDiff = $time_out->DiffInMinutes($check_out, false);
            if ($lateDiff <= 0) {
                $overtime = null;
            } else {
                $overtime = $lateDiff;
            }
        }

        $reqUpdateAttendance = ReqUpdateAttendance::updateOrCreate(
            ['id_employee_attendance' => $dEmployeeAttendance->id, 'attendance_date' => $request->input('attendance_date')],
            [
                'id_employee_attendance' => $request->input('id_employee_attendance'),
                'attendance_date' => $request->input('attendance_date'),
                'check_in' => Carbon::parse($request->input('check_in'))->toTimeString(),
                'check_out' => Carbon::parse($request->input('check_out'))->toTimeString(),
                'check_in_datetime' => Carbon::parse($request->input('check_in')),
                'check_out_datetime' => Carbon::parse($request->input('check_out')),
                'description' => $request->input('description'),
                'status'    => 'submit',
                'late_in' => $late_in,
                'early_out' => $early_out,
                'overtime' => $overtime,
            ]
        );

        if ($file = $request->file('attachment')) {
            $fileHash = str_replace('.' . $file->extension(), '', $file->hashName());
            $fileName = $fileHash . '.' . $file->getClientOriginalExtension();
            if (Storage::disk('sftp')->putFileAs('public/uploads/employee/attendance/attach', $file, $fileName)) {
                $reqUpdateAttendance->attachment = $fileName;
                $reqUpdateAttendance->save();
            }
        }

        // notif app
        $detailapprovers = [
            'doc_no'   => "Request Update Attendance {$dEmployeeAttendance->attendance_date}",
            'type'     => "warning",
            'submission_type' => "Attendance Approval",
            'subject' => "New submission update attendance {$dEmployeeAttendance->attendance_date}. Click here for approve"
        ];


        // $supervisor = EmployeeLevel::where('id_employee', auth()->user()->id_employee)->first()->parent;

        // $positionLevel = PositionLevel::getParent(auth()->user()->id_employee);
        // $getEmployeeHistory = PositionLevel::getEmployeeHistory(auth()->user()->id_employee);
        // $parents = $positionLevel->parent->position->positions_now;
        // $parents = $parents->filter(fn ($parent) => $parent->branch_scope ? in_array($getEmployeeHistory['employee_branch']->id, $parent->branch_scope) : true);
        // $userSupervisor = User::whereIn('id_employee', $parents->pluck('id_employee'))->first();

        $employeeLevel = PositionLevel::getAncestors(auth()->user()->id_employee);
        $getEmployeeHistory = PositionLevel::getEmployeeHistory(auth()->user()->id_employee);
        $parentLevel = $employeeLevel->ancestors->first(function ($ancestor, $key) {
            return count($ancestor->position->positions_now) > 0;
        });
        // return new PositionLevelSupervisorServiceResource(
        //     $parentLevel
        // );
        // kalau ada atasan
        if ($parentLevel) {
            $parents = collect($parentLevel->position->positions_now)->filter(fn($parent) => $parent->branch_scope ? in_array($getEmployeeHistory['employee_branch']->id, $parent->branch_scope) : true)
                ->map(function ($parent) use ($parentLevel) {
                    $parent->is_direct = $parentLevel->depth >= -1;
                    return $parent;
                });

            $parents = $parents->filter(fn($parent) => $parent->branch_scope ? in_array($getEmployeeHistory['employee_branch']->id, $parent->branch_scope) : true);
            $userSupervisor = User::whereIn('id_employee', $parents->pluck('id_employee'))->first();
        }

        $attendanceDate = date('d/m/Y', strtotime($dEmployeeAttendance->attendance_date));
        $details = [
            'subject' => "Update Attendance {$attendanceDate}",
            'url'     => route('approval.attendance-update.index'),
            'info_submission' => $reqUpdateAttendance,
            'proposeEmp' => auth()->user()->employee->fullname,
            'submission_type' => 'UpdateAttendance',
        ];

        //event activity log
        $logMessage = "Request update attendance {$attendanceDate} has been proposed";
        $subjectLog = auth()->user()->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity('employee_attendance_log', $logMessage, $subjectLog, $properties));

        $mailApprover = $userSupervisor->employee->email;
        Mail::to($mailApprover)->send(new \App\Mail\ApprovalSubmissionMail($details));
        $userSupervisor->notify(new ApprovalNotification($detailapprovers, route('approval.attendance-update.index')));
        // notif to expo app
        $userSupervisorPushTokens = $userSupervisor->pushTokens;

        if ($userSupervisorPushTokens->count() > 0) {
            $expoMessage = (new ExpoMessage([
                'title' => "Approval {$detailapprovers['doc_no']} {$details['proposeEmp']}",
                'body' => $detailapprovers['subject'],
            ]))
                ->setData($detailapprovers)
                ->setChannelId('default')
                ->setBadge(0)
                ->playSound();
            (new Expo(null, ['verify' => false]))->send($expoMessage)->to($userSupervisorPushTokens->pluck('token')->toArray())->push();
        }

        return response()->json([
            'status' => 200,
            'success' => "Successfull Update Attendance."
        ], 200);
    }

    public function export(Request $request)
    {
        $this->authorize('export', DEmployeeAttendance::class);
        $branch_name = Branch::where('id', $request->selectedBranch)->first()->branch_name;

        $fileName = $branch_name . ' - ' . Carbon::parse($request->selectedMonth)->englishMonth . ' ' . Carbon::parse($request->selectedMonth)->year . ' Attendance.xlsx';
        $startDate =  Carbon::parse($request->selectedMonth)->toDateString();
        $endDate = Carbon::parse($request->selectedMonth)->lastOfMonth()->toDateString();

        return (new EmployeeAttendanceExport($startDate, $endDate, $request->selectedBranch))->download($fileName);
    }

    public function exportMonthlyAttendance(Request $request)
    {
        $startDate = $request->query('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', Carbon::now()->endOfMonth()->toDateString());
        $idUser = $request->id_user;
        $user = User::find($idUser);
        $fileName = 'Monthly_Attendance_' . now()->format('Y_m_d_H_i_s') . '.xlsx';

        // Simpan status proses di cache
        $cacheKey = "export_attendance_status_{$idUser}";
        Cache::put($cacheKey, ['status' => 'processing'], now()->addMinutes(30));

        // Queue the export
        Excel::queue(new MonthlyAttendanceExport($startDate, $endDate), $fileName, 'public')
            ->chain([
                function () use ($fileName, $user, $cacheKey) {
                    $fileUrl = Storage::url($fileName);
                    $detailNotif = [
                        'doc_no'   => "Export Monthly Attendance Data {$fileName}",
                        'type'     => "info",
                        'submission_type' => "Export Attendance",
                        'subject' => "Export Attendance Data finished. Click here to download file export."
                    ];
                    // Update status proses di cache
                    Cache::put($cacheKey, ['status' => 'completed', 'file_url' => $fileUrl], now()->addMinutes(30));
                    $user->notify(new FileReadyDownloadNotification($fileUrl, $detailNotif));
                },
            ]);

        return response()->json([
            'message' => 'Export started. You will be notified when the file is ready.',
            'cache_key' => $cacheKey,
        ]);
    }

    public function getExportStatus(Request $request)
    {
        $cacheKey = $request->query('cache_key');
        $status = Cache::get($cacheKey);

        if (!$status) {
            return response()->json(['status' => 'not_found'], 404);
        }

        return response()->json($status);
    }

    public function attendanceSummaryApi(Request $request)
    {

        $startDate = Carbon::now();
        $endDate = Carbon::now()->subDays(30);
        $attendance = DEmployeeAttendance::where('id_employee', auth()->user()->id_employee)->whereBetween('attendance_date', [$endDate->toDateString(), $startDate->toDateString()])->with('submission')->with('workingHour')->with('reqUpdateAttendance')->orderBy('attendance_date', 'DESC')->get();

        return response()->json($attendance);
    }

    public function showAttendanceById($id_attendance)
    {
        $attendance = DEmployeeAttendance::where('id_employee', auth()->user()->id_employee)->where('id', $id_attendance)->with('submission')->with('workingHour')->with('reqUpdateAttendance')->first();
        return response()->json($attendance);
    }

    public function usedDate()
    {
        $employee = Employee::find(auth()->user()->id_employee);
        $id_ref_submission_leave = Ref_Submission_Type::where('alias', 'LSM')->first()->id;
        $id_ref_submission_permit = Ref_Submission_Type::where('alias', 'PSM')->first()->id;
        return response()->json([
            'dataLeaveDate' => TEmployeeSubmission::getSubmissionDate($id_ref_submission_leave, 'd_leaves', $employee->id_employee)->get(),
            'dataPermitDate' => TEmployeeSubmission::getSubmissionDate($id_ref_submission_permit, 'd_permits', $employee->id_employee)->get(),
        ]);
    }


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
        //
    }

    public function report(Request $request)
    {
        $this->authorize('viewReport', DEmployeeAttendance::class);
        $dataBranches = Branch::where('branch_name', '<>', 'NULL')->get();

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-ref.json' : 'lang/en-ref.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        $file_locale_attendance = ($user_config->locale == 'id') ? 'lang/id-attendance.json' : 'lang/en-attendance.json';
        $translations_attendance = File::get(resource_path($file_locale_attendance));
        $translationsJsonAttendance = new JsonResponse(json_decode($translations_attendance, true));

        return Inertia::render('Admin/Report/attendanceReport', [
            'perPage' => 10,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Attendance Report",
                    'href'    => "attendance.report"
                ],
            ),
            'dataBranches' => $dataBranches,
            // 'dataExport' => $dataExport,
            // 'dataLeaveReports' => $leave_report,
            'translations_ref' => $translationsJson->original,
            'translations_attendance' => $translationsJsonAttendance->original,
            '__api_report'   => 'attendance.api-report',
            'can' => [
                'filterByBranch' => true,
                // 'filterByDepartment' => auth()->user()->can('filterByDepartment', DLeave::class),
            ]
        ]);
    }

    public function apiReport(Request $request, $date)
    {
        $this->authorize('viewReport', DEmployeeAttendance::class);
        $id_branch = $request->input('branch') ?? null;
        $date = $date ?? Carbon::now();

        $employees = Employee::getEmployees(param: $request, status: "active", id_branch: $id_branch);
        $attendance = DEmployeeAttendance::where('attendance_date', $date)
            ->joinSub($employees, 'b', function ($join) {
                $join->on('b.id', '=', 'id_employee');
            })->select(DB::raw('d_employee_attendances.*, b.firstname'))
            ->with(['submission', 'reqUpdateAttendance', 'employee'])->orderBy('firstname')->get();

        return response()->json($attendance);
    }

    private function handleUploadAttendance($base64_image = null)
    {
        $extension = explode('/', explode(':', substr($base64_image, 0, strpos($base64_image, ';')))[1])[1];
        $fileName = null;
        if (preg_match('/^data:image\/(\w+);base64,/', $base64_image)) {
            $fileName = now()->format('Y-m-d') . '-' . \Str::random(15) . '.' . $extension;
            $file = substr($base64_image, strpos($base64_image, ',') + 1);
            $image = str_replace(' ', '+', $file);
            Storage::disk('sftp')->put('public/uploads/employee/attendances/' . auth()->user()->id_employee . '/' . $fileName, base64_decode($image, true));
        }
        return $fileName;
    }

    private function getIdTypeBycheckOvertime($defaultIdOvertime = 3): int
    {
        $overtime = 16;
        $employee = Employee::find(auth()->user()->id_employee);
        $is_overtime = TEmployeeSubmission::getActiveSubmissionOvertimeByEmployee($employee)->exists();

        return $is_overtime ? $overtime : $defaultIdOvertime;
    }
}
