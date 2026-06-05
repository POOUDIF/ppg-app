<?php

namespace App\Http\Controllers;

use App\Models\WarningLetterCategory;
use App\Models\UserConfig;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class WarningLetterCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // $this->authorize('viewAny', WarningLetterCategory::class);
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-ref.json' : 'lang/en-ref.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Admin/Attendance/WarningLetterCategory/index', [
            'dataWLCategories' => WarningLetterCategory::getWLCategoty($request)->paginate(10),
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
                    'title'   => 'Warning Letter Category',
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
        $this->authorize('create', WarningLetterCategory::class);
        $request->validate($this->_validate());
        WarningLetterCategory::create($request->all());
        return Redirect::back()->with('success', "Successfull Create new Warning Letter Category");
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\WarningLetterCategory  $warningLetterCategory
     * @return \Illuminate\Http\Response
     */
    public function show(WarningLetterCategory $warningLetterCategory)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\WarningLetterCategory  $warningLetterCategory
     * @return \Illuminate\Http\Response
     */
    public function edit(WarningLetterCategory $warningLetterCategory)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\WarningLetterCategory  $warningLetterCategory
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, WarningLetterCategory $warningLetterCategory)
    {
        $this->authorize('update', WarningLetterCategory::class);
        $request->validate($this->_validate());
        $warningLetterCategory->update($request->all());
        return Redirect::back()->with('success', "Successfull updated");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\WarningLetterCategory  $warningLetterCategory
     * @return \Illuminate\Http\Response
     */
    public function destroy(WarningLetterCategory $warningLetterCategory)
    {
        $this->authorize('delete', WarningLetterCategory::class);
        $warningLetterCategory->delete();
        return Redirect::back()->with('success', "Warning Letter Category deleted.");
    }

    protected function _validate()
    {
        return [
            'name'          => 'required',
            'active_month'  => 'required',
            'id_parent'     => 'nullable',
        ];
    }


    public function getWLCategortyApi()
    {
        return response()->json(WarningLetterCategory::all());
    }
}
