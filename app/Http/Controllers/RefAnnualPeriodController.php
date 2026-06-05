<?php

namespace App\Http\Controllers;

use App\AppConfig;
use App\Models\RefAnnualPeriod;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;
use Carbon\Carbon;

class RefAnnualPeriodController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        //
        $this->authorize('viewAny', RefAnnualPeriod::class);
        $dataYears = RefAnnualPeriod::select('year')->groupBy('year')->get();
        return Inertia::render('Admin/Attendance/Leave', [
            'dataRefAnnualPeriod' => RefAnnualPeriod::getRef_Annual_Period($request)->paginate(10),
            'dataYears' => $dataYears,
            'currentSort' => ($request->sort) ? $request->sort : '',
            'currentSortDir' => ($request->sortdir) ? $request->sortdir : '',
            'perPage' => 10,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Reference Annual Leave Period",
                    'active'  => true
                ]
            ),
        ]);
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
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
        $this->authorize('create', RefAnnualPeriod::class);

        $request->validate([
            'name'              => 'required',
            'year'              => 'required',
            'quota'             => 'required|numeric|min:0',
            'bl_quota'          => 'nullable|numeric',
            'leave_deduction'   => 'required',
        ]);

        $default_bl_quota = AppConfig::select('default_bl_quota')->first()->default_bl_quota;

        RefAnnualPeriod::create([
            'name'              => $request->input('name'),
            'year'              => $request->input('year'),
            'quota'             => $request->input('quota'),
            'bl_quota'          => $request->input('bl_quota') ?? $default_bl_quota,
            'leave_deduction'   => $request->input('leave_deduction'),
        ]);
        return Redirect::route('attendance.leave.index')->with('success', "Successfull Create new Reference Annual Leave Period");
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
        $this->authorize('update', RefAnnualPeriod::class);
        $request->validate([
            'name'              => 'required',
            'year'              => 'required',
            'quota'             => 'required|numeric|min:0',
            'bl_quota'          => 'nullable|numeric',
            'start_date'        => 'required',
            'expired_date'      => 'required',
            'leave_deduction'   => 'required',
        ]);

        $default_bl_quota = AppConfig::select('default_bl_quota')->first()->default_bl_quota;

        RefAnnualPeriod::where('id', $id)->update([
            'name'              => $request->input('name'),
            'year'              => $request->input('year'),
            'quota'             => $request->input('quota'),
            'bl_quota'          => $request->input('bl_quota') ?? $default_bl_quota,
            'start_date'        => $request->input('start_date'),
            'expired_date'      => $request->input('expired_date'),
            'leave_deduction'   => $request->input('leave_deduction'),
        ]);
        return Redirect::route('attendance.leave.index')->with('success', "Successfull updated");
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
        $this->authorize('delete', RefAnnualPeriod::class);

        $leave_type = RefAnnualPeriod::where('id', $id)->first();
        $leave_type->delete();
        return Redirect::route('attendance.leave.index')->with('success', "Annual Leave Period deleted.");
    }
}
