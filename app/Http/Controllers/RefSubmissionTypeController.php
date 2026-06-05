<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ref_Submission_Type;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;
use Carbon\Carbon;
use Illuminate\Validation\Rule;

class RefSubmissionTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        //
        $this->authorize('viewAny', Ref_Submission_Type::class);

        return Inertia::render('Admin/Submission', [
            'dataRefSubType' => Ref_Submission_Type::getRef_Submission_Type($request)->paginate(10),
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
                    'title'   => "Reference Submission Type",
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
        $this->authorize('create', Ref_Submission_Type::class);

        $request->validate([
            'name'          => 'required',
            'alias'         => 'required|unique:App\Models\Ref_Submission_Type,alias|max:3',
            'is_payment'    => 'required',
        ]);

        Ref_Submission_Type::create([
            'name'          => $request->input('name'),
            'alias'         => $request->input('alias'),
            'is_payment'    => $request->input('is_payment'),
        ]);
        return Redirect::route('attendance.submission-type.index')->with('success', "Successfull Create new Reference Submission Type");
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
        $this->authorize('update', Ref_Submission_Type::class);

        $request->validate([
            'name'          => 'required',
            'alias'         => ['required', 'max:3', Rule::unique('ref_submission_type')->ignore($id)],
            'is_payment'    => 'required',
        ]);

        Ref_Submission_Type::find($id)->update([
            'name'          => $request->input('name'),
            'alias'         => $request->input('alias'),
            'is_payment'    => $request->input('is_payment'),
        ]);
        return Redirect::route('attendance.submission-type.index')->with('success', "Successfull updated");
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
        $this->authorize('delete', Ref_Submission_Type::class);

        $leave_type = Ref_Submission_Type::where('id', $id)->first();
        $leave_type->delete();
        return Redirect::route('attendance.submission-type.index')->with('success', "Submission Type deleted.");
    }
}
