<?php

namespace App\Http\Controllers;

use App\Models\RefHoliday;
use App\Models\UserConfig;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class RefHolidayController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', RefHoliday::class);
        $dataYears = RefHoliday::select('year')->groupBy('year')->get();
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-ref.json' : 'lang/en-ref.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Admin/Attendance/Holiday/index', [
            'dataHolidays' => RefHoliday::getHolidays($request)->paginate(10),
            'dataYears' => $dataYears,
            'currentSort' => ($request->sort) ? $request->sort : '',
            'currentSortDir' => ($request->sortdir) ? $request->sortdir : '',
            'perPage' => 10,
            'filters' => $request->all(),
            'translations_ref' => $translationsJson->original,
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => 'Reference Holiday',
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
        $this->authorize('create', RefHoliday::class);
        $request->validate($this->_validate());
        RefHoliday::create($request->all());
        return Redirect::back()->with('success', "Successfull Create new Holiday");
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\RefHoliday  $refHoliday
     * @return \Illuminate\Http\Response
     */
    public function show(RefHoliday $refHoliday)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\RefHoliday  $refHoliday
     * @return \Illuminate\Http\Response
     */
    public function edit(RefHoliday $refHoliday)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\RefHoliday  $refHoliday
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, RefHoliday $refHoliday)
    {
        $this->authorize('update', RefHoliday::class);
        $request->validate($this->_validate());
        $refHoliday->update($request->all());
        return Redirect::back()->with('success', "Successfull updated");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\RefHoliday  $refHoliday
     * @return \Illuminate\Http\Response
     */
    public function destroy(RefHoliday $refHoliday)
    {
        $this->authorize('delete', RefHoliday::class);
        $refHoliday->delete();
        return Redirect::back()->with('success', "Holiday deleted.");
    }

    protected function _validate()
    {
        return [
            'year'          => 'required',
            'date'          => 'required',
            'event'         => 'required',
            'is_leave'      => 'nullable',
        ];
    }

    public function getHolidayApi()
    {
        $year_started = Carbon::now()->startOfYear()->toDateString();
        $year_ended = Carbon::now()->endOfYear()->addYear()->toDateString();
        $holidays = RefHoliday::whereBetween('date', [$year_started, $year_ended])->orderBy('date', 'asc')->get();
        return response()->json($holidays);
    }
}
