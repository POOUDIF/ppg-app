<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeAchievement;
use Illuminate\Http\Request;

class EmployeeAchievementController extends Controller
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
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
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
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    // protected function getIdEmployee($id_employee)
    // {
    //     if (!$id_employee && auth()->user()->roles == 'user')
    //         return $id_employee = auth()->user()->id_employee;
    // }

    // SERVICE
    public function serviceGet($id_employee)
    {
        // authorization untuk admin dan supervisor
        $this->authorize('viewAny', [EmployeeAchievement::class, $id_employee]);
        return $this->get($id_employee);
    }

    public function serviceProfileGet()
    {
        // authorization untuk user profile
        $this->authorize('profileViewAny', EmployeeAchievement::class);
        return $this->get(auth()->user()->id_employee);
    }

    public function serviceStore(Request $request, $id_employee)
    {
        // authorize disini
        $this->authorize('create', [EmployeeAchievement::class, $id_employee]);
        return $this->store($request, $id_employee);
    }

    public function serviceProfileStore(Request $request)
    {
        // authorize disini
        $this->authorize('create', [EmployeeAchievement::class, auth()->user()->id_employee]);
        return $this->store($request, auth()->user()->id_employee);
    }

    public function serviceUpdate(Request $request, EmployeeAchievement $employeeAchievement)
    {
        // authorize disini
        $this->authorize('update', $employeeAchievement);

        $request->validate([
            'title'         => 'required|max:255',
            'desc'          => 'required',
        ]);

        $employeeAchievement->update([
            'title'         => $request->input('title'),
            'desc'          => $request->input('desc'),
        ]);

        //event activity log
        $logMessage = "achievement {$employeeAchievement->title} updated";
        $subjectLog = $employeeAchievement->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull update achievement."
        ]);
    }

    public function serviceDestroy(EmployeeAchievement $employeeAchievement)
    {
        $this->authorize('delete', $employeeAchievement);

        $employeeAchievement->delete();

        //event activity log
        $logMessage = "achievement {$employeeAchievement->title} deleted";
        $subjectLog = $employeeAchievement->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull delete achievement."
        ]);
    }

    protected function get($id_employee)
    {
        return EmployeeAchievement::where('id_employee', $id_employee)->get()->map(
            function ($employeeAchievement) {
                $can = [
                    'update' => auth()->user()->can('update', $employeeAchievement),
                    'delete' => auth()->user()->can('delete', $employeeAchievement),
                ];
                $employeeAchievement['can'] = $can;
                return $employeeAchievement;
            }
        );
    }

    protected function store(Request $request, $id_employee)
    {
        $request->validate([
            'title'         => 'required|max:255',
            'desc'          => 'required',
        ]);
        $achievement = EmployeeAchievement::create([
            'title'         => $request->input('title'),
            'desc'          => $request->input('desc'),
            'id_employee'   => $id_employee
        ]);

        //event activity log
        $logMessage = "new achievement {$achievement->title} added";
        $subjectLog = $achievement->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull insert achievement.",
            'id' => $achievement->id,
        ]);
    }
}
