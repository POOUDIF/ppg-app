<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Ref_Position;
use App\Models\UserConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class PositionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Ref_Position::class);
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-position.json' : 'lang/en-position.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Admin/Position/index', [
            'dataPosition' => Ref_Position::getPositions($request)->paginate(10),
            'translationsPosition' => $translationsJson->original,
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
                    'title'   => "Settings",
                    'active'  => true
                ],
                [
                    'title'   => 'Positions',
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
        $this->authorize('create', Ref_Position::class);
        $request->validate($this->_validate());
        Ref_Position::create($request->all());
        return Redirect::back()->with('success', "Successfull Create new Position");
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
    public function edit(Ref_Position $position)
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
    public function update(Request $request, Ref_Position $position)
    {
        $this->authorize('update', Ref_Position::class);
        $request->validate($this->_validate());
        $position->update($request->all());
        return Redirect::back()->with('success', "Successfull updated");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Ref_Position $position)
    {
        $this->authorize('delete', Ref_Position::class);
        $position->delete();
        if (!$position->delete()) {
            $message = session('error') ?? 'Failed to delete the position.';
            return Redirect::back()->with('error', $message);
        }
        return Redirect::back()->with('success', "Position deleted.");
    }


    protected function _validate()
    {
        return [
            'position_name'   => 'required|max:50',
            'id_department' => 'required'
        ];
    }
}
