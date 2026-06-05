<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Http\Controllers\Controller;
use App\Models\EmployeeExperience;
use Illuminate\Http\Request;

class EmployeeExperienceController extends Controller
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
        // $this->authorize('viewAny', [EmployeeDepedent::class, $id_employee]);
        return $this->get($id_employee);
    }

    public function serviceProfileGet()
    {
        // authorization untuk user profile
        // $this->authorize('profileViewAny', EmployeeDepedent::class);
        return $this->get(auth()->user()->id_employee);
    }

    public function serviceStore(Request $request, $id_employee)
    {
        // authorize disini
        $this->authorize('create', [EmployeeExperience::class, $id_employee]);
        return $this->store($request, $id_employee);
    }

    public function serviceProfileStore(Request $request)
    {
        // authorize disini
        $this->authorize('create', [EmployeeExperience::class, auth()->user()->id_employee]);
        return $this->store($request, auth()->user()->id_employee);
    }

    public function serviceUpdate(Request $request, EmployeeExperience $employeeExperience)
    {
        // authorize disini
        $this->authorize('update', $employeeExperience);

        $request->validate($this->_validate());

        $employeeExperience->update([
            'position'         => $request->input('position'),
            'company_name'         => $request->input('company_name'),
            'period'         => $request->input('period'),
            'desc'          => $request->input('desc')
        ]);

        //event activity log
        $logMessage = "work experience updated";
        $subjectLog = $employeeExperience->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull update experience."
        ]);
    }

    public function serviceDestroy(EmployeeExperience $employeeExperience)
    {
        $this->authorize('delete', $employeeExperience);

        $employeeExperience->delete();

        //event activity log
        $logMessage = "work experience deleted";
        $subjectLog = $employeeExperience->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull delete experience."
        ]);
    }

    protected function get($id_employee)
    {
        return EmployeeExperience::where('id_employee', $id_employee)->get()->map(
            function ($dataExperience) {
                $can = [
                    'update' => auth()->user()->can('update', $dataExperience),
                    'delete' => auth()->user()->can('delete', $dataExperience),
                ];
                $dataExperience['can'] = $can;
                return $dataExperience;
            }
        );
    }

    protected function store(Request $request, $id_employee)
    {
        $request->validate($this->_validate());
        $experience = EmployeeExperience::create([
            'position'         => $request->input('position'),
            'company_name'         => $request->input('company_name'),
            'period'         => $request->input('period'),
            'desc'          => $request->input('desc'),
            'id_employee'   => $id_employee
        ]);

        //event activity log
        $logMessage = "new work experience added";
        $subjectLog = $experience->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull insert experience.",
            'id' => $experience->id,
        ]);
    }

    protected function _validate()
    {
        return [
            'position'         => 'required|max:255',
            'company_name'         => 'required|max:100',
            'period'         => 'required|max:50',
            'desc'          => 'required',
        ];
    }
}
