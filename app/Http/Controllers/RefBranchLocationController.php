<?php

namespace App\Http\Controllers;

use App\Models\RefBranchLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class RefBranchLocationController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', RefBranchLocation::class);
        return Inertia::render('Admin/Attendance/BranchLocation/index', [
            'dataBranchLocation' => RefBranchLocation::getLocation($request)->paginate(10),
            'currentSort' => ($request->sort) ? $request->sort : '',
            'currentSortDir' => ($request->sortdir) ? $request->sortdir : '',
            'perPage' => 10,
            'filters' => $request->all(),
            'title'   => 'Reference Branch Location',
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => 'Reference Branch Location',
                    'active'  => true
                ]
            ),
            'can' => [],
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
        $this->authorize('create', RefBranchLocation::class);
        $request->validate($this->_validate());
        RefBranchLocation::create($request->all());
        return Redirect::back()->with('success', "Successfull Create new Branch Location");
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\RefBranchLocation  $refBranchLocation
     * @return \Illuminate\Http\Response
     */
    public function show(RefBranchLocation $refBranchLocation)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\RefBranchLocation  $refBranchLocation
     * @return \Illuminate\Http\Response
     */
    public function edit(RefBranchLocation $refBranchLocation)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\RefBranchLocation  $refBranchLocation
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, RefBranchLocation $refBranchLocation)
    {
        $this->authorize('update', RefBranchLocation::class);
        $request->validate($this->_validate());
        $refBranchLocation->update($request->all());
        return Redirect::back()->with('success', "Successfull updated");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\RefBranchLocation  $refBranchLocation
     * @return \Illuminate\Http\Response
     */
    public function destroy(RefBranchLocation $refBranchLocation)
    {
        $this->authorize('delete', RefBranchLocation::class);
        $refBranchLocation->delete();
        return Redirect::back()->with('success', "Branch Location deleted.");
    }

    protected function _validate()
    {
        return [
            'ip'          => 'required',
            'ipv6'          => 'nullable',
            'lat'         => 'required',
            'lng'         => 'required',
            'is_active'      => 'nullable',
        ];
    }
}
