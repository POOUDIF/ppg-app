<?php

namespace App\Http\Middleware;

use App\AppConfig;
use App\Models\DEmployeeAttendance;
use App\Models\RefHoliday;
use App\Models\DLeave;
use App\Models\Employee;
use App\Models\EmployeeLevel;
use App\Models\PositionLevel;
use App\Models\Ref_Submission_Type;
use App\Models\RefBranchLocation;
use App\Models\TEmployeeSubmission;
use App\Models\UserConfig;
use App\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;

class Authenticate extends Middleware
{

    public function handle($request, Closure $next, ...$guards)
    {
        $this->authenticate($request, $guards);

        // cek authorize apps user for hris
        abort_if(!in_array(2, auth()->user()->id_ref_apps), 403, 'Unauthorized.');

        // share holiday
        Inertia::share('holidays', RefHoliday::all());
        Inertia::share('appconfig', AppConfig::first());
        $user_config = UserConfig::where('id_user', auth()->id())->first();

        if (!$user_config) {
            $user_config = UserConfig::updateOrCreate(
                ['id_user' => auth()->id()],
                ['locale' => 'en']
            );
        }

        if (auth()->user()->roles == 'user') {
            $user = User::getUsersEmployeeInfo();
            Inertia::share('userinfo', $user);
            $position = $user->employee->position_now;
            Inertia::share('locations', RefBranchLocation::where('id_branch', $position->id_branch)->get());
            Inertia::share('is_offday', getOffday(auth()->user()->id_employee));

            // Share whether the employee's position is HOPES-eligible (controls frontend form fields).
            $idPosition = optional(optional(optional(optional($user)->employee)->position_now)->position)->id;
            Inertia::share('is_hopes_user', in_array($idPosition, config('hopes.positions', [])));
        }
        if (in_array(auth()->user()->roles, ['admin', 'super'])) {
            $user = User::where('id', auth()->id())->with('config')->first();
            Inertia::share('userinfo', $user);
            Inertia::share('is_hopes_user', false);
        }
        $file_locale = ($user_config->locale == 'id') ? 'lang/id.json' : 'lang/en.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));
        Inertia::share('translations', $translationsJson->original);

        // share notif
        Inertia::share('notif', function () {
            $user = User::find(auth()->user()->id);
            $refSubmisionLeave = Ref_Submission_Type::where('alias', 'LSM')->first();
            $refSubmisionPermit = Ref_Submission_Type::where('alias', 'PSM')->first();
            $refSubmisionOvertime = Ref_Submission_Type::where('alias', 'OSM')->first();
            $refSubmisionBusinessTrip = Ref_Submission_Type::where('alias', 'BT')->first();
            $children = [];
            // $employeeLevel =  EmployeeLevel::where('id_employee', auth()->user()->id_employee)->has('children')->first();
            // if ($employeeLevel) $children = $employeeLevel->children->pluck('id_employee');
            $positionLevel =  PositionLevel::getChildrens(auth()->user()->id_employee);
            if ($positionLevel) {
                $arrayFiltered = filterFirstDescendantPositions($positionLevel->descendants->toArray(), 1);
                if ($arrayFiltered) $children = $arrayFiltered->pluck('id_employee');
            }
            $id_branch = auth()->user()->id_branch;
            $employeesBranch = null;
            if ($id_branch) {
                $employeesBranch = Employee::with(['position_now' => function ($query) {
                    $query->with('position');
                }])->whereHas('position_now', fn($q) => $q->where('id_branch', $id_branch))->whereNull('terminated_at')->where('non_employee', false)->get();
            }

            // dd(DLeave::getLeaveHandover(auth()->user()->id_employee)->count());
            return [
                'leave_handover' => DLeave::getLeaveHandover(auth()->user()->id_employee)->count(),
                'approval_leave' => TEmployeeSubmission::getLeaveWithLastApprover($refSubmisionLeave->id, auth()->user()->id_employee, 'submit')->count(),
                'approval_permit' => TEmployeeSubmission::getPermitWithLastApprover($refSubmisionPermit->id, auth()->user()->id_employee, 'submit')->count(),
                'approval_block_leave' => TEmployeeSubmission::getBlockLeavePermitWithLastApprover($refSubmisionPermit->id, auth()->user()->id_employee, 'submit')->count(),
                'approval_overtime' => TEmployeeSubmission::getOvertimeWithLastApprover($refSubmisionOvertime->id, auth()->user()->id_employee, 'submit')->count(),
                'approval_attendance_update' => DEmployeeAttendance::getEmployeeAttendanceUpdate(false, null, $children, null, 'submit')->count(),
                'approval_admin_attendance_update' => DEmployeeAttendance::getEmployeeAttendanceUpdate(true, null, $children, null, 'approve', $employeesBranch)->count(),
                'approval_business_trip' => $refSubmisionBusinessTrip ? TEmployeeSubmission::getBusinessTripWithLastApprover($refSubmisionBusinessTrip->id, auth()->user()->id_employee, 'submit')->count() : 0,
                'validate_permit' => TEmployeeSubmission::getPermitListCount($refSubmisionPermit->id)->count(),
                'notification' => $user->unreadNotifications->take(5),
                'unreadNotification' => $user->unreadNotifications->count(),
            ];
        });
        return $next($request);
    }

    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        if (!$request->expectsJson()) {
            return route('login');
        }
    }
}
