<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DEmployeeAttendance;
use App\Models\DEmployeeWarningLetter;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Employee_History;
use App\Models\EmployeeAchievement;
use App\Models\EmployeeAttachment;
use App\Models\EmployeeDepedent;
use App\Models\EmployeeDevice;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEmergencyCt;
use App\Models\EmployeeExperience;
use App\Models\EmployeeLevel;
use App\Models\EmployeeTraining;
use App\Models\Maintenance;
use App\Models\Ref_Submission_Type;
use App\Models\RefWorkingHour;
use App\Models\TEmployeeSubmission;
use App\Models\UserConfig;
use App\Providers\RouteServiceProvider;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-dashboard.json' : 'lang/en-dashboard.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        // default roles user
        if (in_array(auth()->user()->roles, ['admin', 'super'])) {
            $view = 'Admin/Dashboard';
            $id_branch = auth()->user()->id_branch;
            $employeesBranch = null;
            if ($id_branch) {
                $employeesBranch = Employee::with(['position_now' => function ($query) {
                    $query->with('position');
                }])->whereHas('position_now', fn($q) => $q->where('id_branch', $id_branch))->whereNull('terminated_at')->where('non_employee', false)->get();
            }
            $dataBranch = ($id_branch) ? Branch::where('branch_name', '!=', 'NULL')->where('id', $id_branch)->count() : Branch::where('branch_name', '!=', 'NULL')->count();
            $dataDepartment = ($employeesBranch) ? Department::whereIn('id', $employeesBranch->pluck('position_now')->pluck('position')->pluck('id_department')->unique())->count() : Department::getDepartments($request)->count();
            $dataEmployee = ($employeesBranch) ? $employeesBranch->count() : Employee::whereNull('terminated_at')->where('non_employee', false)->count();
            // get data chart bar employee
            $year = $request->query('year');
            $year = ($year) ? (int) $year : Carbon::now()->year;
            $employeeTerminated = Employee::whereNotNull('terminated_at')->where('non_employee', false)->get('id')->pluck('id');

            $data = [
                'branches' => $dataBranch,
                'departments' => $dataDepartment,
                'employees' => $dataEmployee,
                'dataAttendancesNow' => [
                    'check_in_count' => DEmployeeAttendance::getAttendanceNow($employeeTerminated, $employeesBranch, 'check_in'),
                    'check_in' => DEmployeeAttendance::getAttendanceNow($employeeTerminated, $employeesBranch, null, true),
                    'check_out_count' => DEmployeeAttendance::getAttendanceNow($employeeTerminated, $employeesBranch, 'check_out'),
                    'total' => DEmployeeAttendance::getAttendanceNow($employeeTerminated, $employeesBranch),
                ],
                'translations_dashboard' => $translationsJson->original,
                'year' => $year,
                '__index' => 'dashboard'
            ];
            return Inertia::render($view, $data);
        }

        $employeesBOD = Employee::getEmployeesBOD();
        $employeesBOD = $employeesBOD->pluck('id');
        // $attendanceNow = DEmployeeAttendance::where('attendance_date', Carbon::today()->toDateString())->get();
        $attendanceNow = DEmployeeAttendance::where('attendance_date', Carbon::today()->toDateString())->exists();
        $dataRandomAttendances = null;
        // dd($attendanceNow);
        if ($attendanceNow && $employeesBOD->contains(auth()->user()->id_employee)) {
            $maxId = DEmployeeAttendance::where('attendance_date', Carbon::today()->toDateString())->max('id');
            $minId = DEmployeeAttendance::where('attendance_date', Carbon::today()->toDateString())->min('id');
            $randomId = mt_rand($minId, $maxId);
            $dataRandomAttendances = DEmployeeAttendance::where('attendance_date', Carbon::today()->toDateString())->where('id', ">=", $randomId)->whereNotIn('id_employee', $employeesBOD)->with('employee')->limit(1)->get();
            // dd($minId, $maxId, $dataRandomAttendances);
            // $dataRandomAttendances = DEmployeeAttendance::where('attendance_date', Carbon::today()->toDateString())->whereNotIn('id_employee', $employeesBOD)->with('employee')->get()->random(1);
        }

        $view = 'User/Dashboard';
        $startDate = Carbon::now()->startOfMonth()->subMonth(1);
        $endDate = Carbon::now();
        $employee = Employee::find(auth()->user()->id_employee);
        $overtimeSubmissionType = Ref_Submission_Type::select('id')->where('alias', 'OSM')->first();
        // $allowedOvertimeStatus = ['approve', 'submit'];
        $is_overtime = TEmployeeSubmission::getActiveSubmissionOvertimeByEmployee($employee)->exists();
        $data = [
            'dataAttendances' => DEmployeeAttendance::where('id_employee', auth()->user()->id_employee)->whereBetween('attendance_date', [$startDate, $endDate])->with('workingHour')->with('reqUpdateAttendance')->orderBy('attendance_date', 'desc')->limit(7)->get(),
            'dataRandomAttendances' => $dataRandomAttendances,
            'dataMaintenances' => Maintenance::getMsgMaintenanceShow(),
            'dataWorkingHours'      => RefWorkingHour::where('active', true)->get(),
            'is_overtime'           => $is_overtime,
            'presentToday'          => DEmployeeAttendance::where('attendance_date', Carbon::today()->toDateString())->where('id_employee', auth()->user()->id_employee)->first() ?? DEmployeeAttendance::where('id_employee', auth()->user()->id_employee)->latest()->first(),
            'can' => [
                'view_list_random' => auth()->user()->can('viewListRandom', DEmployeeAttendance::class),
            ],
            'devices' => EmployeeDevice::where('id_employee', auth()->user()->id_employee)->get(),
            'translations_dashboard' => $translationsJson->original,
            'active_warning_letter' => DEmployeeWarningLetter::getActiveEmployeeWarningLetterByIdEmployee(auth()->user()->id_employee),
        ];

        return Inertia::render($view, $data);
    }

    public function indexApi()
    {
        $employee = Employee::find(auth()->user()->id_employee);
        return response()->json([
            'is_overtime'           => TEmployeeSubmission::getActiveSubmissionOvertimeByEmployee($employee)->exists(),
            'is_offday'             => getOffday(auth()->user()->id_employee),
            'presentToday'          => DEmployeeAttendance::where('attendance_date', Carbon::today()->toDateString())->where('id_employee', auth()->user()->id_employee)->first() ?? DEmployeeAttendance::where('id_employee', auth()->user()->id_employee)->latest()->first(),
        ]);
    }

    public function getMessageMaintenanceApi()
    {
        return response()->json(Maintenance::getMsgMaintenanceShow());
    }

    public function welcome()
    {

        if (auth()->user()->config && auth()->user()->config->limit_edit)
            return redirect()->route(RouteServiceProvider::HOME);

        $employee = auth()->user()->employee;

        return Inertia::render('User/Welcome', [
            '_token' => csrf_token(),
            'can' => [
                'create_achievement' => auth()->user()->can('create', [EmployeeAchievement::class, auth()->user()->id_employee]),
                'action_achievement' => auth()->user()->can('action', [EmployeeAchievement::class, auth()->user()->id_employee]),
                'create_depedent' => auth()->user()->can('create', [EmployeeDepedent::class, auth()->user()->id_employee]),
                'action_depedent' => auth()->user()->can('action', [EmployeeDepedent::class, auth()->user()->id_employee]),
                'create_education' => auth()->user()->can('create', [EmployeeEducation::class, auth()->user()->id_employee]),
                'action_education' => auth()->user()->can('action', [EmployeeEducation::class, auth()->user()->id_employee]),
                'create_emergency' => auth()->user()->can('create', [EmployeeEmergencyCt::class, auth()->user()->id_employee]),
                'action_emergency' => auth()->user()->can('action', [EmployeeEmergencyCt::class, auth()->user()->id_employee]),
                'create_experience' => auth()->user()->can('create', [EmployeeExperience::class, auth()->user()->id_employee]),
                'action_experience' => auth()->user()->can('action', [EmployeeExperience::class, auth()->user()->id_employee]),
                'create_history' => auth()->user()->can('create', [Employee_History::class, auth()->user()->id_employee]),
                'action_history' => auth()->user()->can('action', [Employee_History::class, auth()->user()->id_employee]),
                'action_attachment' => auth()->user()->can('action', [EmployeeAttachment::class, auth()->user()->id_employee]),
                'action_upload' => auth()->user()->can('update', $employee),
                'update_level' => auth()->user()->can('update', [EmployeeLevel::class, auth()->user()->id_employee]),
                'create_training' => auth()->user()->can('create', [EmployeeTraining::class, auth()->user()->id_employee]),
                'action_training' => auth()->user()->can('action', [EmployeeTraining::class, auth()->user()->id_employee]),
            ],
        ]);
    }

    protected function chartBarEmployee($year)
    {
        $id_branch = auth()->user()->id_branch;
        $employeesBranch = null;
        if ($id_branch) {
            $employeesBranch = Employee::with(['position_now' => function ($query) {
                $query->with('position');
            }])->whereHas('position_now', fn($q) => $q->where('id_branch', $id_branch))->whereNull('terminated_at')->where('non_employee', false)->get();
        }
        $dataYear = ($year) ? (int) $year : Carbon::now()->year;
        $dataChartBarEmployee = Employee::getEmployeeChart($dataYear, $employeesBranch);
        return $dataChartBarEmployee;
    }

    protected function employeeByDepartment($year)
    {
        $id_branch = auth()->user()->id_branch;
        $dataYear = ($year) ? (int) $year : Carbon::now()->year;
        $dataEmployeeByDepartment = Employee::getEmployeeByDepartment($dataYear, $id_branch);
        return $dataEmployeeByDepartment;
    }

    protected function workingLocation($year)
    {
        $id_branch = auth()->user()->id_branch;
        $employeesBranch = null;
        if ($id_branch) {
            $employeesBranch = Employee::with(['position_now' => function ($query) {
                $query->with('position');
            }])->whereHas('position_now', fn($q) => $q->where('id_branch', $id_branch))->where('non_employee', false)->whereNull('terminated_at')->get();
        }
        $employeeTerminated = Employee::whereNotNull('terminated_at')->where('non_employee', false)->get('id')->pluck('id');
        $dataYear = ($year) ? (int) $year : Carbon::now()->year;
        return [
            'office' => DEmployeeAttendance::countAttendanceByWorkingLocate('office', $employeeTerminated, $employeesBranch, $dataYear),
            'out_office' => DEmployeeAttendance::countAttendanceByWorkingLocate('out_office', $employeeTerminated, $employeesBranch, $dataYear)
        ];
    }

    protected function attendanceStatistic($year)
    {
        $id_branch = auth()->user()->id_branch;
        $employeesBranch = null;
        if ($id_branch) {
            $employeesBranch = Employee::with(['position_now' => function ($query) {
                $query->with('position');
            }])->whereHas('position_now', fn($q) => $q->where('id_branch', $id_branch))->whereNull('terminated_at')->where('non_employee', false)->get();
        }
        $employeeTerminated = Employee::whereNotNull('terminated_at')->where('non_employee', false)->get('id')->pluck('id');
        $dataYear = ($year) ? (int) $year : Carbon::now()->year;
        $attendanceStatistic = DEmployeeAttendance::getAttendanceStatistic($employeeTerminated, $dataYear, $employeesBranch);
        return $attendanceStatistic;
    }
}
