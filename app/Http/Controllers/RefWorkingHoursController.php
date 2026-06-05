<?php

namespace App\Http\Controllers;

use App\Models\RefWorkingHour;
use App\Models\UserConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class RefWorkingHoursController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', RefWorkingHour::class);

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-ref.json' : 'lang/en-ref.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Admin/Attendance/WorkingHours/index', [
            'dataWorkingHours' => RefWorkingHour::getWorkingHours($request)->paginate(10),
            'translations_ref' => $translationsJson->original,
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
                    'title'   => 'Reference Working Hours',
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
        $this->authorize('create', RefWorkingHour::class);
        $request->validate($this->_validate());
        RefWorkingHour::create($request->all());
        return Redirect::back()->with('success', "Successfull Create new WorkingHours");
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\RefWorkingHour  $refWorkingHour
     * @return \Illuminate\Http\Response
     */
    public function show(RefWorkingHour $refWorkingHour)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\RefWorkingHour  $refWorkingHour
     * @return \Illuminate\Http\Response
     */
    public function edit(RefWorkingHour $refWorkingHour)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\RefWorkingHour  $refWorkingHour
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, RefWorkingHour $refWorkingHour)
    {
        // $this->authorize('update', RefWorkingHour::class);
        $request->validate($this->_validate());
        $refWorkingHour->update($request->all());
        return Redirect::back()->with('success', "Successfull updated");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\RefWorkingHour  $refWorkingHour
     * @return \Illuminate\Http\Response
     */
    public function destroy(RefWorkingHour $refWorkingHour)
    {
        //
        // $this->authorize('delete', RefWorkingHour::class);
        $refWorkingHour->delete();
        return Redirect::back()->with('success', "working hour deleted.");
    }

    protected function _validate()
    {
        return [
            'name'          => 'required',
            'time_in'       => 'required|date_format:H:i',
            'time_out'      => 'required|date_format:H:i|after:time_in',
            'holiday_rule'  => 'nullable',
            'working_days'  => 'required',
            'id_wh_opt'     => 'required',
            'selected_for'  => 'nullable',
            'active'  => 'required',
        ];
    }
}
