<?php

namespace App\Http\Controllers;

use App\AppConfig;
use App\Events\OnLoggingActivity;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeDevice;
use App\Models\UserConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Illuminate\Support\Str;

class EmployeeDeviceController extends Controller
{

    private $logName;

    public function __construct()
    {
        $this->logName = 'employee_log';
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index($id_employee)
    {
        $this->authorize('viewAny', EmployeeDevice::class);
        $limit_device = AppConfig::select('limit_device as max')->first();

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-ref.json' : 'lang/en-ref.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Employee/device', [
            'dataEmpDevices' => EmployeeDevice::where('id_employee', $id_employee)->get(),
            'limit_device' => $limit_device,
            'employee' => Employee::where('id', $id_employee)->with('title')->with('branch')->first(),
            'translations_ref' => $translationsJson->original,
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Employee",
                    'href'    => "employee.index"
                ],
                [
                    'title'   => 'Employee Device',
                    'active'  => true
                ]
            ),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->authorize('action', EmployeeDevice::class);
        $request->validate([
            'fingerprint_id' => 'nullable',
            'device_name' => 'nullable',
            'is_used' => 'required'
        ]);

        $empDevice = EmployeeDevice::create([
            'token'         => Str::random(12),
            'fingerprint_id' => $request->fingerprint_id,
            'device_name' => $request->device_name,
            'id_employee' => $request->id_employee,
            'is_used' => $request->is_used,
        ]);

        //event activity log
        $logMessage = "new device code added";
        $subjectLog = $empDevice->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return Redirect::route('employee.device.index', $request->id_employee)->with('success', "Successfull create new device.");
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, EmployeeDevice $employeeDevice)
    {
        $this->authorize('action', EmployeeDevice::class);
        $request->validate([
            'fingerprint_id' => 'nullable',
            'device_name' => 'nullable',
            'is_used' => 'required'
        ]);

        $employeeDevice->update([
            'fingerprint_id' => $request->fingerprint_id,
            'device_name' => $request->device_name,
            'is_used' => $request->is_used
        ]);

        //event activity log
        $logMessage = "device code updated";
        $subjectLog = $employeeDevice->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return Redirect::route('employee.device.index', $request->id_employee)->with('success', "Successfull updated");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id, $id_employee)
    {
        $this->authorize('action', EmployeeDevice::class);
        $employee_device = EmployeeDevice::where('id', $id)->first();
        $employee_device->delete();

        //event activity log
        $logMessage = "device code deleted";
        $subjectLog = $employee_device->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return Redirect::route('employee.device.index', $id_employee)->with('success', "Successfull deleted");
    }

    public function fingerprintUpdate($token, Request $request)
    {
        $userAgent = $request->input('userAgent');
        $device = EmployeeDevice::where('token', $token)->update([
            'fingerprint_id' => $request->input('visitorId'),
            'device_name' => $userAgent,
            'is_used' => true,
            'updated_at' => Carbon::now()
        ]);

        return response()->json([
            'status' => 200,
            // 'devices' => EmployeeDevice::where('id_employee', auth()->user()->id_employee)->get(),
        ]);
    }

    public function getUserDevicesApi()
    {
        $this->authorize('viewUserApi', EmployeeDevice::class);
        return response()->json(EmployeeDevice::where('id_employee', auth()->user()->id_employee)->get());
    }
}
