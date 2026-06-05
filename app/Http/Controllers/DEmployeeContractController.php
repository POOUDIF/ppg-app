<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\DEmployeeContract;
use App\Models\DLeave;
use App\Models\TEmployeeSubmission;
use phpDocumentor\Reflection\Types\Null_;

class DEmployeeContractController extends Controller
{
    private $logName;

    public function __construct()
    {
        $this->logName = 'employee_log';
    }

    // SERVICE
    public function serviceGet($id_employee)
    {
        // authorization untuk admin dan supervisor
        $this->authorize('viewAny', [DEmployeeContract::class, $id_employee]);
        return $this->get($id_employee);
    }

    public function serviceProfileGet()
    {
        // authorization untuk user profile
        $this->authorize('profileViewAny', DEmployeeContract::class);
        return $this->get(auth()->user()->id_employee);
    }

    public function serviceStore(Request $request, $id_employee)
    {
        // authorize disini
        $this->authorize('create', [DEmployeeContract::class, $id_employee]);
        return $this->store($request, $id_employee);
    }

    public function serviceProfileStore(Request $request)
    {
        // authorize disini
        $this->authorize('create', [DEmployeeContract::class, auth()->user()->id_employee]);
        return $this->store($request, auth()->user()->id_employee);
    }

    public function serviceUpdate(Request $request, DEmployeeContract $employeecontract)
    {
        // authorize disini
        $this->authorize('update', $employeecontract);

        $request->validate([
            'start_contract'   => 'required|date',
            'end_contract'     => 'required|date',
        ]);

        $employeecontract->update([
            'start_contract'   => $request->input('start_contract'),
            'end_contract'     => $request->input('end_contract'),
        ]);

        //event activity log
        $logMessage = "contract updated";
        $subjectLog = $employeecontract->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull update employee contract."
        ]);
    }

    public function serviceDestroy(DEmployeeContract $employeecontract)
    {
        $this->authorize('delete', $employeecontract);

        $employeecontract->delete();

        //event activity log
        $logMessage = "contract deleted";
        $subjectLog = $employeecontract->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull delete employee contract."
        ]);
    }

    protected function get($id_employee)
    {
        return DEmployeeContract::where('id_employee', $id_employee)->get()->map(
            function ($dEmployeeContract) {
                $can = [
                    'update' => auth()->user()->can('update', $dEmployeeContract),
                    'delete' => auth()->user()->can('delete', $dEmployeeContract),
                ];
                $dEmployeeContract['can'] = $can;
                return $dEmployeeContract;
            }
        );
    }

    protected function store(Request $request, $id_employee)
    {
        $request->validate([
            'start_contract'   => 'required|date',
            'end_contract'     => 'required|date',
        ]);
        $employee_contract = DEmployeeContract::create([
            'start_contract'   => $request->input('start_contract'),
            'end_contract'     => $request->input('end_contract'),
            'id_employee'      => $id_employee
        ]);

        //event activity log
        $logMessage = "new contract added";
        $subjectLog = $employee_contract->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull insert employee contract.",
            'id' => $employee_contract->id,
        ]);
    }
}
