<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Http\Resources\PositionLevelSupervisorServiceResource;
use App\Models\PositionLevel;
use App\Models\Ref_Position;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;

class EmployeePositionHierarchyController extends Controller
{
    private $logName;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function __construct()
    {
        $this->logName = "employee_position_hierarchy_log";
    }

    public function index(Request $request)
    {
        //
        $this->authorize('view', PositionLevel::class);
        // $dataYears = RefAnnualPeriod::select('year')->groupBy('year')->get();
        $activities = Activity::with(['causer', 'subject'])->where('log_name', $this->logName)->orderBy('created_at', 'DESC')->limit(10)->get();

        return Inertia::render('Admin/Hierarchy/index', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Position Hierarchy",
                    'active'  => true
                ]
            ),
            'tree' => PositionLevel::getTree(),
            'dataActivities' => $activities,
        ]);
    }

    public function serviceStore(Request $request)
    {
        $this->authorize('create', PositionLevel::class);

        $request->validate([
            'id_position'   => 'required'
        ]);
        $positionlevel = PositionLevel::create([
            'id_position'   => $request->input('id_position'),
            'id_supervisor'     => null,
        ]);
        $refPosition = Ref_Position::find($request->input('id_position'));
        //event activity log
        $logMessage = "Successfull insert $refPosition->position_name into position hierarchy";
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, null, $properties));

        return response()->json([
            'status' => 200,
            'message' => $logMessage,
            'position_level' => $positionlevel->load('position'),
        ]);
    }

    public function serviceUpdate(Request $request, PositionLevel $positionLevel)
    {
        // authorize disini
        $this->authorize('update', $positionLevel);

        $request->validate([
            'id_supervisor'     => 'nullable',
        ]);

        $positionLevel->fill($request->all())->save();

        $refPosition = Ref_Position::find($positionLevel->id_position);
        $parentPosition = Ref_Position::find($request->input('id_supervisor'));
        //event activity log
        $logMessage = "Successfull $refPosition->position_name updated, under $parentPosition->position_name";
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, null, $properties));

        return response()->json([
            'status' => 200,
            'message' => $logMessage,
            'position_level' => $positionLevel->load('position')
        ]);
    }

    // public function serviceDestroy(Request $request, PositionLevel $positionlevel)
    // {

    //     $positionlevel->delete();

    //     return response()->json([
    //         'status' => 200,
    //         'message' => "Successfull delete position level."
    //     ]);
    // }

    public function destroy(PositionLevel $positionLevel)
    {
        // authorize disini
        $this->authorize('delete', $positionLevel);

        $positionLevel->delete();
        //event activity log
        $refPosition = Ref_Position::find($positionLevel->id_position);
        $logMessage = "Successfull remove $refPosition->position_name from position hierarchy";
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, null, $properties));

        return Redirect::back()->with('success', $logMessage);
    }


    // SERVICE
    public function serviceGetSupervisor($id_employee)
    {
        $this->authorize('viewAny', [PositionLevel::class, $id_employee]);
        return $this->getSupervisor($id_employee);
    }

    public function serviceProfileGetSupervisor()
    {
        $this->authorize('profileViewAny', PositionLevel::class);
        return $this->getSupervisor(auth()->user()->id_employee);
    }

    private function getSupervisor($id_employee)
    {

        $employeeLevel = PositionLevel::getAncestors($id_employee);
        $getEmployeeHistory = PositionLevel::getEmployeeHistory($id_employee);
        $parentLevel = $employeeLevel->ancestors->first(function ($ancestor, $key) {
            return count($ancestor->position->positions_now) > 0;
        });
        // return new PositionLevelSupervisorServiceResource(
        //     $parentLevel
        // );
        // kalau ada atasan
        if ($parentLevel) {
            $parents = collect($parentLevel->position->positions_now)->filter(fn ($parent) => $parent->branch_scope ? in_array($getEmployeeHistory['employee_branch']->id, $parent->branch_scope) : true)
                ->map(function ($parent) use ($parentLevel) {
                    $parent->is_direct = $parentLevel->depth >= -1;
                    return $parent;
                });
            return response()->json($parents->first());
        }
        return response()->json(null);
    }
}
