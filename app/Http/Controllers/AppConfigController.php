<?php

namespace App\Http\Controllers;

use App\AppConfig;
use App\Http\Resources\EmployeeSelectResource;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Ref_Position;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class AppConfigController extends Controller
{
    public function index(Request $request)
    {
        //
        $this->authorize('viewAny', AppConfig::class);

        return Inertia::render('Admin/AppConfig', [
            'dataAppConfig' => AppConfig::first(),
            'refPositions'   => Ref_Position::all(),
            'refBranches'   => Branch::where('branch_name', '<>', 'NULL')->get(),
            'employees'     => EmployeeSelectResource::collection(Employee::where('id', '!=', auth()->user()->id_employee)->whereNull('terminated_at')->where('non_employee', false)->get()),
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "App Config",
                    'active'  => true
                ]
            ),
        ]);
    }


    public function update(Request $request)
    {
        $this->authorize('update', AppConfig::class);

        $request->validate([
            'leave_lvl'                                 => 'required|numeric|max:5|min:0',
            'leave_limit_anually'                       => 'required',
            'outpatient_lvl'                            => 'required|numeric|max:5|min:0',
            'permit_lvl'                                => 'required|numeric|max:5|min:0',
            'limit_leave'                               => 'required|numeric',
            'attendance_location_radius'                => 'required|numeric|min:0',
            'limit_device'                              => 'required|numeric|min:0',
            'outside_dependent_leave_interlude_months'  => 'required|numeric|min:0',
            'limit_leave_maternity'                     => 'required|numeric|min:0',
            'default_bl_quota'                          => 'required|numeric|min:0',
            'default_annual_leave_quota'                => 'required|numeric|min:0',
            'wl_exclude_employee'                       => 'nullable|array',
            'attendance_foul_accumulate'                => 'required|numeric|min:0',
            'wl_max_late_tolerance'                     => 'required|numeric|min:0',
            // 'wl_auto_publish_and_send_email'            => 'nullable|boolean',
            'overtime_employee_position'                => 'nullable|array',
        ]);

        AppConfig::updateOrCreate(
            ['id' => 1],
            $request->all()
        );

        return Redirect::back()->with('success', "Successfull Update Config");
    }

    public function indexApi()
    {
        $appConfig = AppConfig::get();
        return response()->json(['data' => $appConfig]);
    }
}
