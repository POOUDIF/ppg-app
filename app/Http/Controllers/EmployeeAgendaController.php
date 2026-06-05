<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Events\OnSubAgendaCompleted;
use App\Models\Branch;
use App\Models\DEmployeeAgenda;
use App\Models\DEmpSubAgenda;
use App\Models\DSubAgendaComment;
use App\Models\Employee;
use App\Models\PositionLevel;
use App\Models\Ref_Position;
use App\Models\UserConfig;
use App\User;
use Carbon\Carbon;
use ExpoSDK\Expo;
use ExpoSDK\ExpoMessage;
use GuzzleHttp\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Services\SubAgenda\AHOSubAgendaService;
use App\Services\SubAgenda\SubAgendaService;
use Inertia\Inertia;

class EmployeeAgendaController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', DEmployeeAgenda::class);
        $id_employee = auth()->user()->id_employee;
        $agendas = DEmployeeAgenda::getAgendas($request, $id_employee)->paginate(10);
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-employee.json' : 'lang/en-employee.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));
        return Inertia::render('Employee/agenda', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Employee",
                    'active'  => true
                ],
                [
                    'title'   => "Agenda",
                    'active'  => true
                ],
            ),
            'employeeAgendas' => $agendas,
            'perPage' => 10,
            'filters' => $request->all(),
            'type' => 'owner',
            'translations_agenda' => $translationsJson->original,
            '__agenda' => 'employee.agenda.index',
            '__detail' => 'agenda.sub-agenda.detail'
        ]);
    }

    public function indexAgendaReport(Request $request)
    {
        // dd(auth()->user()->employee->position_now->branch_scope);
        $id_employee = auth()->user()->id_employee;
        $agendas = DEmpSubAgenda::getAgendasReport($request, $id_employee)->paginate(10);
        $descendants = PositionLevel::where('id_position', auth()->user()->employee->position_now->position->id)->with(['descendants' => function ($query) {
            $query->with(['position']);
        }])->get();

        // Map to only include id_position and position_name
        $mappedDescendantsPosition = $descendants->flatMap(function ($positionLevel) {
            return $positionLevel->descendants->map(function ($descendant) {
                return [
                    'id' => $descendant->id_position,
                    'position_name' => $descendant->position->position_name,
                ];
            });
        });

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $id_positon = auth()->user()->employee->position_now->position->id;
        switch ($id_positon) {
            case 2:
                $dataBranches = Branch::where('branch_name', '<>', 'NULL')->get();
                break;
            case 96:
                $dataBranches = Branch::whereIn('id', auth()->user()->employee->position_now->branch_scope)->get();
                break;
            default:
                $dataBranches = Branch::where('id', auth()->user()->employee->position_now->id_branch)->get();
                break;
        }
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-employee.json' : 'lang/en-employee.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));
        // Count sub-agendas with failed HOPES sync
        $hopesFailedCount = DEmpSubAgenda::where('hopes_sync_status', 'failed')->count();

        return Inertia::render('User/Agenda/report', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Employee",
                    'active'  => true
                ],
                [
                    'title'   => "Agenda",
                    'active'  => true
                ],
            ),
            'employeeAgendas' => $agendas,
            'perPage' => 10,
            'filters' => $request->all(),
            'translations_agenda' => $translationsJson->original,
            'dataPosition' => $mappedDescendantsPosition,
            'dataBranches' => $dataBranches,
            'hopesFailedCount' => $hopesFailedCount,
            "__detail" => "agenda.sub-agenda.detail"
        ]);
    }

    public function indexAgendaList(Request $request)
    {
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        if (auth()->user()->roles != 'user') {
            $branchScope = auth()->user()->id_branch;
            $dataBranches = $branchScope ? Branch::where('id', $branchScope)->get() : Branch::where('branch_name', '<>', 'NULL')->get();
        } else {
            $branchScope = auth()->user()->employee->position_now->branch_scope;
            if ($branchScope) {
                $dataBranches = Branch::whereIn('id', $branchScope)->get();
            } else {
                $dataBranches = Branch::where('branch_name', '<>', 'NULL')->get();
            }
        }

        $agendas = DEmpSubAgenda::getAgendasList($request, $branchScope)->paginate(10);
        $dataPositions = Ref_Position::whereIn('id_department',[17,18,19,20,21,22,27,31,34,35,38,39])->get();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-employee.json' : 'lang/en-employee.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));
        // Count sub-agendas with failed HOPES sync (global scope for admin list)
        $hopesFailedCount = DEmpSubAgenda::where('hopes_sync_status', 'failed')->count();

        return Inertia::render('Employee/agendaList', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Employee",
                    'active'  => true
                ],
                [
                    'title'   => "Agenda List",
                    'active'  => true
                ],
            ),
            'employeeAgendas' => $agendas,
            'perPage' => 10,
            'filters' => $request->all(),
            'translations_agenda' => $translationsJson->original,
            'dataBranches' => $dataBranches,
            'dataPositions' => $dataPositions,
            'hopesFailedCount' => $hopesFailedCount,
            "__detail" => "agenda.sub-agenda.detail"
        ]);
    }

    public function indexApi(Request $request, Employee $agendaEmployee)
    {
        // $this->authorize('viewAny', DEmployeeAgenda::class);
        $this->authorize('show', [DEmployeeAgenda::class, $agendaEmployee]);
        $agendas = DEmployeeAgenda::getAgendasApi($request, $agendaEmployee->id);
        return response()->json([
            'dataAgendas' => $agendas->simplePaginate(4),
        ]);
    }

    public function indexSelectedDateApi(Employee $agendaEmployee, $date)
    {
        $this->authorize('show', [DEmployeeAgenda::class, $agendaEmployee]);
        // $this->authorize('viewAny', DEmployeeAgenda::class);
        // $id_employee = auth('api_mobile')->user()->id_employee;
        $agendas = DEmployeeAgenda::getAgendaSelectedDate($date, $agendaEmployee->id);
        return response()->json([
            'dataSelectedAgendas' => $agendas,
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
    public function store(Request $request, $id)
    {

        $this->authorize('create', DEmployeeAgenda::class);

        $request->validate([
            'agenda_date' => 'required|date',
        ]);

        $DEmployeeAgenda = DEmployeeAgenda::where('id_employee', $id)->where('agenda_date', $request->input('agenda_date'))->first();
        if ($DEmployeeAgenda != null) {
            if ($request->accepts('application/json')) {
                return response()->json([
                    'status' => 200,
                    'message' => "agenda can only be created once a day."
                ]);
            } else {
                return Redirect::route('agenda.index')->with('success', "agenda can only be created once a day.");
            }
        }
        $agenda = DEmployeeAgenda::create([
            'id_employee'   => $id,
            'agenda_date'   => $request->input('agenda_date'),
        ]);

        $employee = Employee::find($id);

        //event activity log
        $logMessage = "new agenda ({$agenda->agenda_date}) created by {$employee->fullname}";
        $subjectLog = $employee;
        event(new OnLoggingActivity('emp_agenda', $logMessage, $subjectLog));

        if ($request->accepts('application/json')) {
            return response()->json([
                'status' => 200,
                'message' => "Successfull add new agenda.",
                'agenda' => $agenda,
            ]);
        }
        return Redirect::route('agenda.index')->with('success', "Successfull add new agenda.");
    }

    public function storeSubAgenda(Request $request, DEmployeeAgenda $DEmployeeAgenda)
    {
        $this->authorize('create', [DEmpSubAgenda::class, $DEmployeeAgenda]);

        $DEmployeeAgenda->load('employee.position_now.position');
        $idPosition = $DEmployeeAgenda->employee->position_now->position->id;
        $service    = in_array($idPosition, config('hopes.positions', []))
            ? new AHOSubAgendaService()
            : new SubAgendaService();

        $subAgenda = $service->store($request, $DEmployeeAgenda);

        $employee   = Employee::find($DEmployeeAgenda->id_employee);
        $logMessage = "new task from agenda ({$DEmployeeAgenda->agenda_date}) - {$subAgenda->title} created by {$employee->fullname}";
        event(new OnLoggingActivity('emp_agenda', $logMessage, $employee));

        if ($request->accepts('application/json')) {
            return response()->json([
                'status'    => 200,
                'message'   => "Successfull add new task.",
                'subAgenda' => $subAgenda,
            ]);
        }
        return Redirect::route('agenda.index')->with('success', "Successfull add new task.");
    }

    public function checkIn(Request $request, $idSubAgenda)
    {
        // $this->authorize('checkInOut', DEmployeeAgenda::class);
        $request->validate([
            'lat' => 'required',
            'lng' => 'required',
            'img' => 'nullable'
        ]);
        $fileIn = null;

        $DEmpSubAgenda = DEmpSubAgenda::where('id', $idSubAgenda)->first();
        $this->authorize('checkInOut', [DEmpSubAgenda::class, $DEmpSubAgenda]);

        if ($request->input('img')) {
            $base64_image = $request->input('img');
            $fileIn = $this->handleUploadAgenda($base64_image, $DEmpSubAgenda->id_emp_agenda);
        }

        $now = Carbon::now();

        DEmpSubAgenda::where('id', $idSubAgenda)->update([
            'lat_in'                    => $request->input('lat'),
            'lng_in'                    => $request->input('lng'),
            'file_in'                   => $fileIn,
            'time_in'                   => $now,
        ]);

        return response()->json([
            'status' => 200,
            'success' => "Successfull Check In."
        ], 200);
    }

    public function checkOut(Request $request, DEmpSubAgenda $DEmpSubAgenda)
    {
        $this->authorize('checkInOut', [DEmpSubAgenda::class, $DEmpSubAgenda]);

        // Check-out photo is required when PPK is set (URL is sent to HOPES as file_name).
        $imgRule = !empty($DEmpSubAgenda->ppk) ? 'required' : 'nullable';

        $request->validate([
            'description' => 'required',
            'lat'         => 'required',
            'lng'         => 'required',
            'img'         => $imgRule,
        ]);

        // Validate HOPES business rules from DB (not request) before uploading the photo.
        if (!empty($DEmpSubAgenda->ppk)) {
            if (empty($DEmpSubAgenda->sub_cd)) {
                return response()->json([
                    'status'  => 422,
                    'message' => 'Activity sub-code is not filled. Please edit the agenda and fill in the Sub Code before checking out.',
                ], 422);
            }

            if ($DEmpSubAgenda->sub_cd === '100' && empty($DEmpSubAgenda->prom_dt)) {
                return response()->json([
                    'status'  => 422,
                    'message' => 'Promise date is required for activity code 100 (Janji Bayar). Please edit the agenda first.',
                ], 422);
            }
        }

        $fileOut = null;
        if ($request->input('img')) {

            $base64_image = $request->input('img');
            $fileOut = $this->handleUploadAgenda($base64_image, $DEmpSubAgenda->id_emp_agenda);
        }

        $now = Carbon::now();

        // //exclude president director to get notif
        // if ($request->accepts('application/json')) {
        //     $positionEmp = auth('api_mobile')->user()->employee->position_now->position->id;
        // } else {
        $positionEmp = auth()->user()->employee->position_now->position->id;
        // }
        //position id of BM,AM,HC
        $positionsID = [44, 94, 96];
        $exists = in_array($positionEmp, $positionsID);

        if ($exists) {
            $excludeEmployee = Employee::select('firstname', 'lastname', 'id', 'nik', 'email')->with(['emp_history' => function ($emp_history) {
                return $emp_history
                    ->where(function ($q) {
                        $q->where(function ($query) {
                            $query->where('year_started', '<', Carbon::now())
                                ->where('year_finished', '>', Carbon::now());
                        })
                            ->orWhere(function ($query) {
                                $query->where('year_started', '<', Carbon::now())
                                    ->where('year_finished', null);
                            });
                    });
            }])->whereHas('emp_history', function (Builder $query) {
                $query->whereIn('id_position', [1]);
            })->get('email')->pluck('email');
        } else {
            $excludeEmployee = Employee::select('firstname', 'lastname', 'id', 'nik', 'email')->with(['emp_history' => function ($emp_history) {
                return $emp_history
                    ->where(function ($q) {
                        $q->where(function ($query) {
                            $query->where('year_started', '<', Carbon::now())
                                ->where('year_finished', '>', Carbon::now());
                        })
                            ->orWhere(function ($query) {
                                $query->where('year_started', '<', Carbon::now())
                                    ->where('year_finished', null);
                            });
                    });
            }])->whereHas('emp_history', function (Builder $query) {
                $query->whereIn('id_position', [1, 2]);
            })->get('email')->pluck('email');
        }

        // dd($excludeEmployee);

        DEmpSubAgenda::where('id', $DEmpSubAgenda->id)->update(
            [
                'description'      => $request->input('description'),
                'time_out'         => $now,
                'lat_out'          => $request->input('lat'),
                'file_out'         => $fileOut,
                'lng_out'          => $request->input('lng'),
            ]
        );
        $subAgenda = DEmpSubAgenda::where('id', $DEmpSubAgenda->id)->first();

        // Mark as pending before dispatch to prevent duplicate jobs on update.
        if (!empty($subAgenda->ppk) && !empty($subAgenda->cix_no)) {
            DEmpSubAgenda::where('id', $subAgenda->id)->update(['hopes_sync_status' => 'pending']);
            $subAgenda->hopes_sync_status = 'pending';
        }

        event(new OnSubAgendaCompleted($subAgenda));

        $DEmployeeAgenda =  DEmployeeAgenda::where('id', $DEmpSubAgenda->id_emp_agenda)->with('employee')->first();

        $positionLevel = PositionLevel::getAncestorsDescendantsByIdEmployee($DEmployeeAgenda->id_employee);
        $getEmployeeHistory = PositionLevel::getEmployeeHistory($DEmployeeAgenda->id_employee);
        if ($positionLevel) {
            $position_name = $DEmployeeAgenda->employee->position_now->position->position_name;
            $branch_name = $DEmployeeAgenda->employee->position_now->branch->branch_name;
            $content = [
                'subject' => "{$DEmployeeAgenda->employee->fullname}'s Agenda ($DEmployeeAgenda->agenda_date) has been finished",
                'msg' => "{$DEmployeeAgenda->employee->fullname}'s Agenda ($subAgenda->title - $DEmployeeAgenda->agenda_date) has been finished. For detail information about agenda, you can click the link bellow.",
                'details' => $subAgenda,
                'employee' => "{$DEmployeeAgenda->employee->fullname} - $position_name ($branch_name)",
                'url' => route('employee.agenda.index', $DEmployeeAgenda->id_employee)
            ];

            $ancestors = $positionLevel->ancestors->pluck('position.positions_now.*')->collapse();
            $ancestors = $ancestors->filter(fn($ancestor) => $ancestor->branch_scope ? in_array($getEmployeeHistory['employee_branch']->id, $ancestor->branch_scope) : true);
            $supervisors = $ancestors->pluck('employee')->filter();
            $emailSupervisors = $supervisors->pluck('email')->filter()->toArray();
            // $mailSpv = Arr::except($supervisors, array_search($excludeEmployee, $supervisors));
            // Use array_diff to exclude the specified values
            $mailSpv = array_diff($emailSupervisors, $excludeEmployee->toArray());

            // Re-index the array (optional, if you need sequential numeric keys)
            $mailSpv = array_values($mailSpv);

            if (count($mailSpv) > 0) {
                Mail::send('emails.notifUserFinishedAgenda', $content, function ($message) use ($mailSpv, $content) {
                    $message->to($mailSpv)
                        ->subject($content["subject"]);
                });
            }

            // // notif ke expo
            // $userSupervisors = User::whereIn('id_employee', $supervisors->pluck('id'))->get();
            // $userSupervisorPushTokens = $userSupervisors->pluck('pushTokens')->collapse()->filter();

            // if ($userSupervisorPushTokens->count() > 0) {
            //     $expoMessage = (new ExpoMessage([
            //         'title' => $content['subject'],
            //         'body' => $content['msg'],
            //     ]))
            //         ->setChannelId('default')
            //         ->setBadge(0)
            //         ->playSound();

            //     (new Expo(null, ['verify' => false]))->send($expoMessage)->to($userSupervisorPushTokens->pluck('token')->toArray())->push();
            // }
        }

        return response()->json([
            'status' => 200,
            'success' => "Successfull Check Out."
        ], 200);
    }

    private function handleUploadAgenda($base64_image = null, $idAgenda = null)
    {
        $extension = explode('/', explode(':', substr($base64_image, 0, strpos($base64_image, ';')))[1])[1];
        $fileName = null;
        if (preg_match('/^data:image\/(\w+);base64,/', $base64_image)) {
            $fileName = now()->format('Y-m-d') . '-' . \Str::random(15) . '.' . $extension;
            $file = substr($base64_image, strpos($base64_image, ',') + 1);
            $image = str_replace(' ', '+', $file);
            Storage::disk('sftp')->put('public/uploads/employee/agendas/' . $idAgenda . '/' . $fileName, base64_decode($image, true));
        }
        return $fileName;
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, Employee $employee)
    {
        $this->authorize('show', [DEmployeeAgenda::class, $employee]);
        $agendas = DEmployeeAgenda::getAgendas($request, $employee->id)->paginate(10);
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-employee.json' : 'lang/en-employee.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Employee/agenda', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Employee",
                    'active'  => true
                ],
                [
                    'title'   => "Agenda",
                    'active'  => true
                ],
            ),
            'employeeAgendas' => $agendas,
            'perPage' => 10,
            'filters' => $request->all(),
            'type' => 'reviewer',
            'translations_agenda' => $translationsJson->original,
            '__agenda' => 'employee.agenda.index',
            '__detail' => 'employee.agenda.detail'
        ]);
    }

    public function detailSubAgenda(Request $request, $id_sub_agenda)
    {
        $dataSubAgenda = DEmpSubAgenda::where('id', $id_sub_agenda)->with(['agenda' => function ($query) {
            $query->with(['employee' => function ($query) {
                $query->with(['position_now' => function ($position_now) {
                    $position_now->with(['position' => function ($position) {
                        $position->with('department');
                    }])->with('branch');
                }]);
            }]);
        }])->first();

        $agenda = DEmployeeAgenda::where('id', $dataSubAgenda->id_emp_agenda)->with('employee')->first();
        $this->authorize('show', [DEmployeeAgenda::class, $agenda->employee]);

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-employee.json' : 'lang/en-employee.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('User/Agenda/subAgenda', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Agenda",
                    'active'  => true
                ],
                [
                    'title'   => "Sub Task Agenda",
                    'active'  => true
                ],
            ),
            'subAgenda' => $dataSubAgenda,
            'type' => 'reviewer',
            'translations_agenda' => $translationsJson->original,
            '__agenda' => 'employee.agenda.index',
        ]);
    }

    public function detailSubAgendaApi(Request $request, $id_sub_agenda)
    {
        $dataSubAgenda = DEmpSubAgenda::where('id', $id_sub_agenda)->with(['agenda' => function ($query) {
            $query->with(['employee' => function ($query) {
                $query->with(['position_now' => function ($position_now) {
                    $position_now->with(['position' => function ($position) {
                        $position->with('department');
                    }])->with('branch');
                }]);
            }]);
        }])->with('latestComment')->first();

        $agenda = DEmployeeAgenda::where('id', $dataSubAgenda->id_emp_agenda)->with('employee')->first();
        $this->authorize('show', [DEmployeeAgenda::class, $agenda->employee]);

        return response()->json([
            'subAgenda' => $dataSubAgenda,
        ]);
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
    public function updateSubAgenda(Request $request, DEmpSubAgenda $DEmpSubAgenda)
    {
        $this->authorize('update', $DEmpSubAgenda);

        $agenda     = DEmployeeAgenda::with('employee.position_now.position')
                        ->find($DEmpSubAgenda->id_emp_agenda);
        $idPosition = $agenda->employee->position_now->position->id;
        $service    = in_array($idPosition, config('hopes.positions', []))
            ? new AHOSubAgendaService()
            : new SubAgendaService();

        $DEmpSubAgenda = $service->update($request, $DEmpSubAgenda);

        $DEmployeeAgenda = DEmployeeAgenda::where('id', $DEmpSubAgenda->id_emp_agenda)
                            ->with('employee')->with('subAgenda')->first();

        $logMessage = "Agenda ({$DEmpSubAgenda->title} {$DEmployeeAgenda->agenda_date}) updated by {$DEmployeeAgenda->employee->fullname}";
        event(new OnLoggingActivity('emp_agenda', $logMessage, $DEmployeeAgenda->employee));

        if ($request->accepts('application/json')) {
            return response()->json([
                'status'    => 200,
                'message'   => "Successfull update a task.",
                'subAgenda' => $DEmployeeAgenda->subAgenda,
            ]);
        }
        return Redirect::route('agenda.index')->with('success', "Successfull update a task.");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroySubAgenda(Request $request, DEmpSubAgenda $DEmpSubAgenda)
    {
        $employeeAgenda = DEmployeeAgenda::where('id', $DEmpSubAgenda->id_emp_agenda)->with('employee')->first();
        $this->authorize('delete', [DEmpSubAgenda::class, $employeeAgenda]);

        // Prevent deletion of sub-agendas already synced to HOPES; corrections must be made in HOPES directly.
        if ($DEmpSubAgenda->hopes_sync_status === 'success') {
            if ($request->accepts('application/json')) {
                return response()->json([
                    'status'  => 422,
                    'message' => 'This agenda cannot be deleted because it has already been synced to HOPES. Please make corrections directly in HOPES.',
                ], 422);
            }
            return Redirect::back()->with('error', 'This agenda cannot be deleted because it has already been synced to HOPES.');
        }

        $DEmpSubAgenda->delete();

        //event activity log
        $logMessage = "Agenda ({$employeeAgenda->title} {$employeeAgenda->agenda_date}) deleted by {$employeeAgenda->employee->fullname}";
        $subjectLog = $employeeAgenda->employee;
        event(new OnLoggingActivity('emp_agenda', $logMessage, $subjectLog));

        if ($request->accepts('application/json')) {
            return response()->json([
                'status' => 200,
                'message' => "Successfull deleted a task.",
            ]);
        }
        return Redirect::route('agenda.index')->with('success', "Successfull deleted a task.");
    }

    public function getImageApi($idAgenda, $filename)
    {
        // Path to the image on your SFTP disk
        $path = "public/uploads/employee/agendas/{$idAgenda}/{$filename}";

        // Check if the file exists on the SFTP storage
        if (Storage::disk('sftp')->exists($path)) {
            // Return the image as a response
            return Storage::disk('sftp')->download($path, $filename, [
                'Content-Disposition' => 'inline'
            ]);
        } else {
            // Return 404 if the image does not exist
            return response()->json(['error' => 'Image not found'], 404);
        }
    }

    /** Serve agenda photo publicly (used as OPIS file_name in HOPES API). No auth required. */
    public function getPublicImageAgenda($idAgenda, $filename)
    {
        $path = "public/uploads/employee/agendas/{$idAgenda}/{$filename}";

        if (Storage::disk('sftp')->exists($path)) {
            return Storage::disk('sftp')->download($path, $filename, [
                'Content-Disposition' => 'inline'
            ]);
        }

        return response()->json(['error' => 'Image not found'], 404);
    }

    public function hopesResync(Request $request, DEmpSubAgenda $DEmpSubAgenda)
    {
        $this->authorize('resync', $DEmpSubAgenda);

        if (empty($DEmpSubAgenda->ppk) || empty($DEmpSubAgenda->cix_no)) {
            return response()->json([
                'status'  => 422,
                'message' => 'Cannot re-sync: PPK and Customer Number must be filled.',
            ], 422);
        }

        if (empty($DEmpSubAgenda->main_cd) || empty($DEmpSubAgenda->sub_cd)) {
            return response()->json([
                'status'  => 422,
                'message' => 'Cannot re-sync: Visit Status and Sub Status must be filled.',
            ], 422);
        }

        if ($DEmpSubAgenda->time_out === null) {
            return response()->json([
                'status'  => 422,
                'message' => 'Cannot re-sync: sub-agenda has not been checked out.',
            ], 422);
        }

        if ($DEmpSubAgenda->hopes_sync_status === 'pending') {
            return response()->json([
                'status'            => 409,
                'message'           => 'Sync is already queued, please wait for it to complete.',
                'hopes_sync_status' => 'pending',
            ], 409);
        }

        $DEmpSubAgenda->update(['hopes_sync_status' => 'pending']);
        event(new OnSubAgendaCompleted($DEmpSubAgenda->fresh()));

        return response()->json([
            'status'            => 200,
            'message'           => 'Re-sync to HOPES has been scheduled.',
            'hopes_sync_status' => 'pending',
        ]);
    }

    /**
     * Proxy to HOPES selectCust API.
     * Validates PPK and returns customer info (cix_no, cust_nm).
     */
    public function hopesSelectCust(Request $request)
    {
        $request->validate([
            'ppk' => 'required|string',
        ]);

        $baseUrl = config('hopes.base_url');
        $encryptionKey = config('hopes.encryption_key');
        $screenId = config('hopes.screen_id', 'OPIS');
        $timeout = config('hopes.timeout', 30);

        $now = Carbon::now();
        $registDt = $now->format('Y-m-d');
        $registTm = $now->format('H:i:s');
        $ppk = $request->input('ppk');

        $employee = auth()->user()->employee ?? auth('api_mobile')->user()->employee;
        $opNo = $employee->nik;

        $signatureRaw = $ppk . $registDt . $registTm . $opNo . $encryptionKey;
        $signature = strtoupper(sha1($signatureRaw));

        $payload = [
            'ppk'       => $ppk,
            'scrn_Id'   => $screenId,
            'regist_dt' => $registDt,
            'regist_tm' => $registTm,
            'op_no'     => $opNo,
            'signature' => $signature,
        ];

        try {
            $client = new Client([
                'timeout' => $timeout,
                'verify'  => false,
            ]);

            $response = $client->post("{$baseUrl}/selectCust", [
                'json' => $payload,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);
            $responseCode = $body['response_code'] ?? 'unknown';

            if ($responseCode === '00') {
                return response()->json([
                    'status'  => 200,
                    'success' => true,
                    'data'    => [
                        'cix_no'  => $body['cix_no'] ?? '',
                        'cust_nm' => $body['cust_nm'] ?? '',
                        'ppk'     => $body['ppk'] ?? $ppk,
                    ],
                ]);
            }

            return response()->json([
                'status'  => 200,
                'success' => false,
                'message' => $body['response_desc'] ?? 'PPK not found',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 500,
                'success' => false,
                'message' => 'Failed to connect to HOPES API: ' . $e->getMessage(),
            ], 500);
        }
    }
}
