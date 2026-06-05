<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\UserConfig;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;

class ActivityLog extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function indexEmployeeLog(Request $request)
    {
        $this->authorize('viewLog', Employee::class);

        $id_branch = auth()->user()->id_branch;
        $activities = Activity::with(['causer', 'subject'])->where('log_name', 'employee_log')->orderBy('created_at', 'DESC');

        if ($request->search) {
            $employee = Employee::where('nik', 'LIKE', '%' . $request->search . '%')
                ->orWhere('firstname', 'LIKE', '%' . $request->search . '%')
                ->orWhere('lastname', 'LIKE', '%' . $request->search . '%')->get();
            $user = User::where('email', 'LIKE', '%' . $request->search . '%')->get();
            $activities->where(
                function ($query) use ($employee, $user, $request, $id_branch) {
                    $query->whereIn('subject_id', $employee->pluck('id')->unique()->toArray())
                        ->orWhere('description', 'LIKE', '%' . $request->search . '%');
                    if (!$id_branch) {
                        $query->orWhereIn('causer_id', $user->pluck('id')->unique()->toArray());
                    }
                }
            );
        }

        if ($id_branch) {
            $activities->where(
                function ($query) {
                    $query->where('causer_id', auth()->user()->id);
                }
            );
        }

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-ref.json' : 'lang/en-ref.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Admin/ActivityLog/indexEmployee', [
            'activities' => $activities->paginate(10),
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
                    'title'   => "Employee Log",
                    'active'  => true
                ]
            ),
        ]);
    }
}
