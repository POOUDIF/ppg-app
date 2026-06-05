<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeLevelSubordinateServiceResource;
use App\Http\Resources\EmployeeLevelSupervisorServiceResource;
use App\Models\Employee;
use App\Models\EmployeeLevel;
use App\Models\PositionLevel;
use App\Models\Ref_Position;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class EmployeeLevelController extends Controller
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
    public function serviceGetSupervisor($id_employee)
    {
        $this->authorize('viewAny', [EmployeeLevel::class, $id_employee]);
        return new EmployeeLevelSupervisorServiceResource($this->get($id_employee)->with('employeeSupervisor')->first());
    }

    public function serviceGetSubordinates($id_employee)
    {
        // $this->authorize('viewAny', [EmployeeLevel::class, $id_employee]);
        return EmployeeLevelSubordinateServiceResource::collection($this->get($id_employee, 'id_supervisor')->get());
    }

    public function serviceProfileGetSupervisor()
    {
        // $this->authorize('profileViewAny', EmployeeLevel::class);
        return new EmployeeLevelSupervisorServiceResource($this->get(auth()->user()->id_employee)->with('employeeSupervisor')->first());
    }

    public function serviceProfileGetSubordinates()
    {
        // $this->authorize('profileViewAny', EmployeeLevel::class);
        return EmployeeLevelSubordinateServiceResource::collection($this->get(auth()->user()->id_employee, 'id_supervisor')->get());
    }

    public function serviceGetAncestors()
    {
        // $this->authorize('viewAny', EmployeeLevel::class);
        $positionLevel = PositionLevel::getChildrens(212);
        // $descendantsLevel = $positionLevel->descendants->reduce(function ($pre, $current) {
        //     dd($pre, $current);
        //     // return count($descendant->position->positions_now) > 0;
        // }, collect([
        //     'positionLevel' => [],
        //     'depth' => 0
        // ]));
        $arrayFiltered = filterFirstDescendantPositions($positionLevel->descendants->toArray(), 1);
        // return response()->json($arrayFiltered);
        if ($arrayFiltered) {
            $childrens = $arrayFiltered->pluck('id_employee');
            dd($childrens->contains(fn ($id_employee) => $id_employee === 33));
        }
    }

    protected function getIds(): callable
    {
        return function ($item, $key) {
            if (is_object($item)) {
                $supervisor = $item->rootSupervisor;
                return [$item->id, $supervisor->rootSupervisor];
                // dd($item->rootSupervisor);
            }
        };
    }

    public function serviceStore(Request $request, $id_employee)
    {
        $this->authorize('create', EmployeeLevel::class);
        return $this->store($request, $id_employee);
    }

    public function serviceProfileStore(Request $request)
    {
        $this->authorize('create', EmployeeLevel::class);
        return $this->store($request, auth()->user()->id_employee);
    }

    public function store(Request $request, $id_employee)
    {
        $request->validate([
            'id'       => 'required',
        ]);

        $id_supervisor = $request->input('id');

        EmployeeLevel::updateOrCreate(
            ['id_employee' => $id_employee],
            ['id_supervisor' => $id_supervisor]
        );
        if (!EmployeeLevel::where('id_employee', $id_supervisor)->exists() && $id_supervisor != 0) {
            EmployeeLevel::create(
                [
                    'id_employee' => $id_supervisor,
                    'id_supervisor' => 0
                ]
            );
        }
        $employeeLevel = EmployeeLevel::where('id_employee', $id_employee)->first();
        $subjectLog = $employeeLevel->employee;

        $logMessage = ($employeeLevel->employeeSupervisor) ? "set supervisor to {$employeeLevel->employeeSupervisor->nik} | {$employeeLevel->employeeSupervisor->firstname} {$employeeLevel->employeeSupervisor->lastname}" : "set supervisor to default (employee doesn't have a supervisor)";

        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog));
        return response()->json([
            'status' => 200,
            'message' => "Successfull update level."
        ]);
    }

    public function serviceDestroy(EmployeeLevel $employeeLevel)
    {
        $this->authorize('delete', $employeeLevel);

        $employeeLevel->delete();

        $logMessage = "set supervisor to default (employee doesn't have a supervisor)";
        $subjectLog = $employeeLevel->employee;
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog));

        return response()->json([
            'status' => 200,
            'message' => "Successfull delete level."
        ]);
    }

    protected function get($id_employee, $key = 'id_employee')
    {
        return EmployeeLevel::where($key, $id_employee);
    }
}
