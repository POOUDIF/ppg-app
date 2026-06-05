<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Http\Controllers\Controller;
use App\Models\EmployeeEducation;
use Illuminate\Http\Request;

class EmployeeEducationController extends Controller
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
        $this->authorize('viewAny', [EmployeeEducation::class, $id_employee]);
        return $this->get($id_employee);
    }

    public function serviceProfileGet()
    {
        // authorization untuk user profile
        $this->authorize('profileViewAny', EmployeeEducation::class);
        return $this->get(auth()->user()->id_employee);
    }

    public function serviceStore(Request $request, $id_employee)
    {
        // authorize disini
        $this->authorize('create', [EmployeeEducation::class, $id_employee]);
        return $this->store($request, $id_employee);
    }

    public function serviceProfileStore(Request $request)
    {
        // authorize disini
        $this->authorize('create', [EmployeeEducation::class, auth()->user()->id_employee]);
        return $this->store($request, auth()->user()->id_employee);
    }

    public function serviceUpdate(Request $request, EmployeeEducation $employeeEducation)
    {
        // authorize disini
        $this->authorize('update', $employeeEducation);

        $request->validate([
            'title'         => 'required',
            'desc'          => 'required',
            'period'          => 'required',
            'score'          => 'required',
        ]);

        $employeeEducation->update([
            'title'         => $request->input('title'),
            'desc'          => $request->input('desc'),
            'period'          => $request->input('period'),
            'score'          => $request->input('score'),
        ]);

        //event activity log
        $logMessage = "education updated";
        $subjectLog = $employeeEducation->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull update education."
        ]);
    }

    public function serviceDestroy(EmployeeEducation $employeeEducation)
    {
        $this->authorize('delete', $employeeEducation);
        // dd($employeeEducation);
        $employeeEducation->delete();

        //event activity log
        $logMessage = "education deleted";
        $subjectLog = $employeeEducation->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull delete education."
        ]);
    }

    protected function get($id_employee)
    {
        return EmployeeEducation::where('id_employee', $id_employee)->get()->map(
            function ($dataEducation) {
                $can = [
                    'update' => auth()->user()->can('update', $dataEducation),
                    'delete' => auth()->user()->can('delete', $dataEducation),
                ];
                $dataEducation['can'] = $can;
                return $dataEducation;
            }
        );
    }

    protected function store(Request $request, $id_employee)
    {
        $request->validate([
            'title'         => 'required',
            'desc'          => 'required',
            'period'          => 'required',
            'score'          => 'required',
        ]);
        $education = EmployeeEducation::create([
            'title'         => $request->input('title'),
            'desc'          => $request->input('desc'),
            'period'          => $request->input('period'),
            'score'          => $request->input('score'),
            'id_employee'   => $id_employee
        ]);

        //event activity log
        $logMessage = "new education added";
        $subjectLog = $education->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull insert education.",
            'id' => $education->id,
        ]);
    }
}
