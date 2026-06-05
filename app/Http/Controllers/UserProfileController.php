<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeLevel;
use App\Models\UserConfig;
use App\Models\Employee_History;
use App\Models\EmployeeAchievement;
use App\Models\EmployeeDepedent;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEmergencyCt;
use App\Models\EmployeeExperience;
use App\Models\EmployeeAttachment;
use App\Models\Branch;
use App\Models\DEmployee;
use App\Models\DEmployeeContract;
use App\Models\EmployeeTraining;
use App\Models\Ref_Position;
use App\Models\Ref_Title;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;

class UserProfileController extends Controller
{

    public function uploadPhotoProfile(Request $request)
    {
        $path = Storage::putFile('public/profile', $request->file('profile'));
        $url = Storage::url($path);
        $userConfig = UserConfig::where('id_user', auth()->user()->id)->first();
        if ($userConfig) {
            Storage::delete($userConfig->photo);
        }

        UserConfig::updateOrCreate(
            ['id_user' => auth()->user()->id],
            ['photo' => $path]
        );

        //event activity log
        $logMessage = "uploaded profile photo";
        $subjectLog = auth()->user()->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity('employee_log', $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'url'       => $url,
            'message' => "Successfull upload image."
        ]);
    }

    public function removePhotoProfile(Request $request)
    {
        $userConfig = UserConfig::where('id_user', auth()->user()->id)->first();
        if ($userConfig) {
            Storage::delete($userConfig->photo);
        }

        UserConfig::updateOrCreate(
            ['id_user' => auth()->user()->id],
            ['photo' => null]
        );

        //event activity log
        $logMessage = "removed profile photo";
        $subjectLog = auth()->user()->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity('employee_log', $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Photo profile removed."
        ]);
    }

    public function updateLevel(Request $request)
    {
        $empLevel = EmployeeLevel::updateOrCreate(
            ['id_employee' => auth()->user()->id_employee],
            ['id_supervisor' => $request->input('id')]
        );

        $subjectLog = auth()->user()->employee;
        //event activity log
        if ($empLevel->employeeSupervisor) {
            $logMessage = "set supervisor to {$empLevel->employeeSupervisor->nik} | {$empLevel->employeeSupervisor->firstname} {$empLevel->employeeSupervisor->lastname}";
            $properties = ['key' => 'status', 'value' => 'info'];
            event(new OnLoggingActivity('employee_log', $logMessage, $subjectLog, $properties));
        } else {
            $logMessage = "set supervisor to default (employee doesn't have a supervisor)";
            $properties = ['key' => 'status', 'value' => 'warning'];
            event(new OnLoggingActivity('employee_log', $logMessage, $subjectLog, $properties));
        }

        return response()->json([
            'status' => 200,
            'message' => "Successfull update supervisor."
        ]);
    }

    public function userProfile()
    {
        // $this->authorize('profileView', Employee::class);
        $employee = Employee::where('id', auth()->user()->id_employee)->with('detail')->with('title')->with('branch')->first();
        $activities = Activity::with(['causer', 'subject'])->where('log_name', 'employee_log')->where('subject_id', auth()->user()->id_employee)->orderBy('created_at', 'DESC')->limit(10)->get();

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-employee.json' : 'lang/en-employee.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Profile', [
            'employee_detail' => Employee_History::where('id_employee', auth()->user()->id_employee)->with('position')->with('branch')->get(),
            'translations_emp' => $translationsJson->original,
            'can' => [
                'edit_employee' => auth()->user()->can('update', $employee),
                'create_achievement' => auth()->user()->can('create', [EmployeeAchievement::class, auth()->user()->id_employee]),
                'action_achievement' => auth()->user()->can('action', [EmployeeAchievement::class, auth()->user()->id_employee]),
                'create_depedent' => auth()->user()->can('create', [EmployeeDepedent::class, auth()->user()->id_employee]),
                'action_depedent' => auth()->user()->can('action', [EmployeeDepedent::class, auth()->user()->id_employee]),
                'create_education' => auth()->user()->can('create', [EmployeeEducation::class, auth()->user()->id_employee]),
                'create_contract' => auth()->user()->can('create', [DEmployeeContract::class, auth()->user()->id_employee]),
                'action_contract' => auth()->user()->can('action', [DEmployeeContract::class, auth()->user()->id_employee]),
                'action_education' => auth()->user()->can('action', [EmployeeEducation::class, auth()->user()->id_employee]),
                'create_emergency' => auth()->user()->can('create', [EmployeeEmergencyCt::class, auth()->user()->id_employee]),
                'action_emergency' => auth()->user()->can('action', [EmployeeEmergencyCt::class, auth()->user()->id_employee]),
                'create_experience' => auth()->user()->can('create', [EmployeeExperience::class, auth()->user()->id_employee]),
                'action_experience' => auth()->user()->can('action', [EmployeeExperience::class, auth()->user()->id_employee]),
                'create_history' => auth()->user()->can('create', [Employee_History::class, auth()->user()->id_employee]),
                'action_history' => auth()->user()->can('action', [Employee_History::class, auth()->user()->id_employee]),
                'action_attachment' => auth()->user()->can('action', [EmployeeAttachment::class, auth()->user()->id_employee]),
                'update_level' => auth()->user()->can('update', [EmployeeLevel::class, auth()->user()->id_employee]),
                'create_training' => auth()->user()->can('create', [EmployeeTraining::class, auth()->user()->id_employee]),
                'action_training' => auth()->user()->can('action', [EmployeeTraining::class, auth()->user()->id_employee]),
            ],
            '_token' => csrf_token(),
            'employee' => $employee,
            'dataActivities' => $activities,
            'dataBranch' => Branch::get(),
            'dataPosition' => Ref_Position::get(),
            '__edit'  => 'profile.edit_profile',
            '__destroy_history' => 'employee.history.destroy'
        ]);
    }

    public function userProfileApi()
    {
        // $this->authorize('profileView', Employee::class);
        $employee = Employee::where('id', auth()->user()->id_employee)->with('detail')->with('title')->with(['position_now' => function ($position_now) {
            $position_now->with('position')->with('branch');
        }])->first();
        return response()->json($employee);
    }

    public function editProfile()
    {
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-employee.json' : 'lang/en-employee.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Profile/edit', [
            'employee_detail' => Employee_History::where('id_employee', auth()->user()->id_employee)->with('position')->with('branch')->get(),
            'dataTitle' => Ref_Title::select('id', 'title_name')->get(),
            'dataBranch' => Branch::get(),
            'dataPosition' => Ref_Position::get(),
            'detailEmployee' => DEmployee::where('id_employee', auth()->user()->id_employee)->first(),
            '_token' => csrf_token(),
            '__update'  => 'employee.update',
            'translations_emp' => $translationsJson->original,
        ]);
    }

    public function finishSetup()
    {
        UserConfig::updateOrCreate(
            ['id_user' => auth()->user()->id],
            ['limit_edit' => Carbon::now()->addMonths(1)]
        );
        $employee = auth()->user()->employee;
        return Redirect::route('dashboard')->with('info', "Hi " . auth()->user()->employee->firstname . " " . auth()->user()->employee->lastname . ", welcome to HRIS");
    }

    public function updateLocale(Request $request, $idUser)
    {
        UserConfig::where('id_user', $idUser)->update([
            'locale' => $request->locale
        ]);
        $locale = ($request->locale == 'id') ? "Indonesian" : "English";
        return response()->json([
            'status' => 200,
            'message' =>  "Language switch to " . $locale
        ]);
    }
}
