<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Models\EmployeeTraining;
use Illuminate\Http\Request;

class EmployeeTrainingController extends Controller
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
        $this->authorize('viewAny', [EmployeeTraining::class, $id_employee]);
        return $this->get($id_employee);
    }

    public function serviceProfileGet()
    {
        // authorization untuk user profile
        $this->authorize('profileViewAny', EmployeeTraining::class);
        return $this->get(auth()->user()->id_employee);
    }

    public function serviceStore(Request $request, $id_employee)
    {
        // authorize disini
        $this->authorize('create', [EmployeeTraining::class, $id_employee]);
        return $this->store($request, $id_employee);
    }

    public function serviceProfileStore(Request $request)
    {
        // authorize disini
        $this->authorize('create', [EmployeeTraining::class, auth()->user()->id_employee]);
        return $this->store($request, auth()->user()->id_employee);
    }

    public function serviceUpdate(Request $request, EmployeeTraining $employeeTraining)
    {
        // authorize disini
        $this->authorize('update', $employeeTraining);

        $request->validate([
            'name'         => 'required|max:100',
            'topic'         => 'required|max:255',
            'date'         => 'required',
            'amount'          => 'required',
        ]);

        $employeeTraining->update([
            'name'         => $request->input('name'),
            'topic'         => $request->input('topic'),
            'date'         => $request->input('date'),
            'amount'          => $request->input('amount'),
        ]);

        $logMessage = "training {$employeeTraining->name} updated";
        $subjectLog = $employeeTraining->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        //event activity log
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull update training."
        ]);
    }

    public function serviceDestroy(EmployeeTraining $employeeTraining)
    {
        $this->authorize('delete', $employeeTraining);

        $employeeTraining->delete();

        //event activity log
        $logMessage = "training {$employeeTraining->name} deleted";
        $subjectLog = $employeeTraining->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull delete training."
        ]);
    }

    protected function get($id_employee)
    {
        return EmployeeTraining::where('id_employee', $id_employee)->get()->map(
            function ($employeeTraining) {
                $can = [
                    'update' => auth()->user()->can('update', $employeeTraining),
                    'delete' => auth()->user()->can('delete', $employeeTraining),
                ];
                $employeeTraining['can'] = $can;
                return $employeeTraining;
            }
        );
    }

    protected function store(Request $request, $id_employee)
    {
        $request->validate([
            'name'         => 'required|max:100',
            'topic'         => 'required|max:255',
            'date'         => 'required',
            'amount'          => 'required',
        ]);
        $training = EmployeeTraining::create([
            'name'         => $request->input('name'),
            'topic'         => $request->input('topic'),
            'date'         => $request->input('date'),
            'amount'          => $request->input('amount'),
            'id_employee'   => $id_employee
        ]);

        $logMessage = "new training {$training->name} added";
        $subjectLog = $training->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull insert training.",
            'id' => $training->id,
        ]);
    }
}
