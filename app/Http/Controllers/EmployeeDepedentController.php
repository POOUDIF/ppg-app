<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Http\Controllers\Controller;
use App\Models\EmployeeDepedent;
use Illuminate\Http\Request;

class EmployeeDepedentController extends Controller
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
        $this->authorize('viewAny', [EmployeeDepedent::class, $id_employee]);
        return $this->get($id_employee);
    }

    public function serviceProfileGet()
    {
        // authorization untuk user profile
        $this->authorize('profileViewAny', EmployeeDepedent::class);
        return $this->get(auth()->user()->id_employee);
    }

    public function serviceStore(Request $request, $id_employee)
    {
        // authorize disini
        $this->authorize('create', [EmployeeDepedent::class, $id_employee]);
        return $this->store($request, $id_employee);
    }

    public function serviceProfileStore(Request $request)
    {
        // authorize disini
        $this->authorize('create', [EmployeeDepedent::class, auth()->user()->id_employee]);
        return $this->store($request, auth()->user()->id_employee);
    }

    public function serviceUpdate(Request $request, EmployeeDepedent $employeeDepedent)
    {
        // authorize disini
        $this->authorize('update', $employeeDepedent);

        $request->validate([
            'name'         => 'required|max:100',
            'rel'          => 'required',
            'date_birth'   => 'required|date',
        ]);

        $employeeDepedent->update([
            'name'         => $request->input('name'),
            'rel'          => $request->input('rel'),
            'date_birth'   => $request->input('date_birth'),
        ]);


        //event activity log
        $logMessage = "family {$employeeDepedent->rel} updated";
        $subjectLog = $employeeDepedent->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull update depedent."
        ]);
    }

    public function serviceDestroy(EmployeeDepedent $employeeDepedent)
    {
        // $this->authorize('delete', $employeeDepedent);

        $employeeDepedent->delete();

        //event activity log
        $logMessage = "depedent {$employeeDepedent->rel} deleted";
        $subjectLog = $employeeDepedent->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull delete depedent."
        ]);
    }

    protected function get($id_employee)
    {
        return EmployeeDepedent::where('id_employee', $id_employee)->get()->map(
            function ($employeeDepedent) {
                $can = [
                    'update' => auth()->user()->can('update', $employeeDepedent),
                    'delete' => auth()->user()->can('delete', $employeeDepedent),
                ];
                $employeeDepedent['can'] = $can;
                return $employeeDepedent;
            }
        );
    }

    protected function store(Request $request, $id_employee)
    {
        $request->validate([
            'name'         => 'required|max:100',
            'rel'          => 'required',
            'date_birth'   => 'required|date',
        ]);
        $depedent = EmployeeDepedent::create([
            'name'         => $request->input('name'),
            'rel'          => $request->input('rel'),
            'date_birth'    => $request->input('date_birth'),
            'id_employee'   => $id_employee
        ]);

        //event activity log
        $logMessage = "new family {$depedent->rel} added";
        $subjectLog = $depedent->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull insert depedent.",
            'id' => $depedent->id,
        ]);
    }
}
