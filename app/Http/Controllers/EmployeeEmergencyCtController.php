<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Http\Controllers\Controller;
use App\Models\EmployeeEmergencyCt;
use Illuminate\Http\Request;

class EmployeeEmergencyCtController extends Controller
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
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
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


    // SERVICE
    public function serviceGet($id_employee)
    {
        // authorization untuk admin dan supervisor
        $this->authorize('viewAny', [EmployeeEmergencyCt::class, $id_employee]);
        return $this->get($id_employee);
    }

    public function serviceProfileGet()
    {
        // authorization untuk user profile
        $this->authorize('profileViewAny', EmployeeEmergencyCt::class);
        return $this->get(auth()->user()->id_employee);
    }

    public function serviceStore(Request $request, $id_employee)
    {
        // authorize disini
        $this->authorize('create', [EmployeeEmergencyCt::class, $id_employee]);
        return $this->store($request, $id_employee);
    }

    public function serviceProfileStore(Request $request)
    {
        // authorize disini
        $this->authorize('create', [EmployeeEmergencyCt::class, auth()->user()->id_employee]);
        return $this->store($request, auth()->user()->id_employee);
    }

    public function serviceUpdate(Request $request, EmployeeEmergencyCt $employeeEmergencyCt)
    {
        // authorize disini
        $this->authorize('update', $employeeEmergencyCt);

        $request->validate([
            'name'         => 'required|max:100',
            'contact'      => 'required|numeric',
            'rel'          => 'required',
            'address'      => 'required'
        ]);

        $employeeEmergencyCt->update([
            'name'         => $request->input('name'),
            'contact'      => $request->input('contact'),
            'rel'          => $request->input('rel'),
            'address'          => $request->input('address')
        ]);

        //event activity log
        $logMessage = "emergency contact {$request->input('rel')} updated";
        $subjectLog = $employeeEmergencyCt->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull update emergency contact."
        ]);
    }

    public function ServiceDestroy(EmployeeEmergencyCt $employeeEmergencyCt)
    {
        // dd($employeeEmergencyCt);
        $this->authorize('delete', $employeeEmergencyCt);
        $employeeEmergencyCt->delete();

        //event activity log
        $logMessage = "emergency contact {$employeeEmergencyCt->rel} deleted";
        $subjectLog = $employeeEmergencyCt->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull delete emergency contact."
        ]);
    }

    protected function get($id_employee)
    {
        return EmployeeEmergencyCt::where('id_employee', $id_employee)->get()->map(
            function ($employeeEmergencyCt) {
                $can = [
                    'update' => auth()->user()->can('update', $employeeEmergencyCt),
                    'delete' => auth()->user()->can('delete', $employeeEmergencyCt),
                ];
                $employeeEmergencyCt['can'] = $can;
                return $employeeEmergencyCt;
            }
        );
    }

    protected function store(Request $request, $id_employee)
    {
        $request->validate([
            'name'         => 'required|max:100',
            'contact'      => 'required|numeric',
            'rel'          => 'required',
            'address'      => 'required'
        ]);
        $emergency = EmployeeEmergencyCt::create([
            'name'         => $request->input('name'),
            'contact'      => $request->input('contact'),
            'rel'          => $request->input('rel'),
            'address'          => $request->input('address'),
            'id_employee'  => $id_employee
        ]);

        //event activity log
        $logMessage = "new contact {$emergency->rel} added";
        $subjectLog = $emergency->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull insert emergency contact.",
            'id' => $emergency->id,
        ]);
    }
}
