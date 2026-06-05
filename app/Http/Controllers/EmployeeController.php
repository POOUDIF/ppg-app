<?php

namespace App\Http\Controllers;

use App\AppConfig;
use App\Events\OnLoggingActivity;
use App\Exports\EmployeeExport;
use App\Http\Controllers\Controller;
use App\Imports\ImportEmployee;
use App\Models\Branch;
use App\Models\DEmployee;
use App\Models\DEmployeeAgenda;
use App\Models\DEmployeeContract;
use App\Models\Employee;
use App\Models\Employee_History;
use App\Models\EmployeeAchievement;
use App\Models\EmployeeAttachment;
use App\Models\EmployeeDepedent;
use App\Models\EmployeeDevice;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEmergencyCt;
use App\Models\EmployeeExperience;
use App\Models\EmployeeLevel;
use App\Models\EmployeeTraining;
use App\Models\PositionLevel;
use App\Models\Ref_Position;
use App\User;
use App\Models\UserConfig;
use App\Policies\EmployeeAgendaPolicy;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;

class EmployeeController extends Controller
{
    private $logName;

    public function __construct()
    {
        $this->logName = 'employee_log';
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $tab = "active";
        if ($request->has('tab')) {
            $tab = $request->input('tab');
        }

        $id_branch = auth()->user()->id_branch;
        $employees = Employee::getEmployees($request, $tab, $id_branch);

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-employee.json' : 'lang/en-employee.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));
        $mappedDescendantsPosition = null;
        $title = (auth()->user()->roles == 'user') ? "Subordinate" : "Employee";
        $dataBranches = auth()->user()->roles == 'user' ? null : Branch::where('branch_name', '<>', 'NULL')->get();

        if (auth()->user()->roles == 'user') {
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
        }
        $appConfig = AppConfig::all();

        return Inertia::render('Employee', [
            'agendaBranchRule' => $appConfig[0]->agenda_branch_rule,
            'agendaPositionRule' => $appConfig[0]->agenda_position_rule,
            'dataBranches'  => $dataBranches,
            'dataPosition' => $mappedDescendantsPosition,
            'dataEmployees' => $employees->paginate(10),
            'currentSort' => ($request->sort) ? $request->sort : '',
            'currentSortDir' => ($request->sortdir) ? $request->sortdir : '',
            'perPage' => 10,
            'filters' => $request->all(),
            'title'   => $title,
            'translations_emp' => $translationsJson->original,
            'tab' => ['active', 'terminated'],
            'counttab' => [
                'active' => Employee::getEmployees(param: $request, status: 'active', id_branch: $id_branch)->count(),
                'terminated' => Employee::getEmployees(param: $request, status: 'terminated', id_branch: $id_branch)->count(),
            ],
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => $title,
                    'active'  => true
                ]
            ),
            'can' => [
                'action_employees' => auth()->user()->can('action', Employee::class),
                'view_employees' => auth()->user()->can('viewAny', Employee::class),
                'create_employee' => auth()->user()->can('create', Employee::class),
                'import_excel' => auth()->user()->can('importExcel', Employee::class),
                'export_excel' => auth()->user()->can('exportExcel', Employee::class),
                'view_empdevices' => auth()->user()->can('viewAny', EmployeeDevice::class),
            ],
            '__create'  => 'employee.create',
            '__edit'    => 'employee.edit',
            '__exportattendance' => 'download.export-attendance',
            '__show'    => 'employee.show',
            '__attendance' => 'employee.attendance.index',
            '__device' => 'employee.device.index',
            '__destroy' => 'employee.destroy',
            '__index'   => 'employee.index',
            '__importexcel' => 'employee.importexcel',
            '__export' => 'download.exportexcel',
            '__agenda' => 'employee.agenda.index',
            '__agendareport' => 'employee.agenda.report',
            '__agendalist' => 'employee.agenda.list',
            '__warning_letter' => 'employee.warning-letter.index-employee',
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $this->authorize('create', Employee::class);
        $id_branch = auth()->user()->id_branch;
        $branches = Branch::select('id', 'branch_name');
        if ($id_branch) {
            $branches->where('id', $id_branch);
        }
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-employee.json' : 'lang/en-employee.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Employee/create', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Employee",
                    'href'  => "employee.index"
                ],
                [
                    'title'   => "Create",
                    'active'  => true
                ]
            ),
            'dataBranch' => $branches->get(),
            'dataPosition' => Ref_Position::get(),
            'translations_emp' => $translationsJson->original,
            '_token' => csrf_token(),
            '__store'  => 'employee.store',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->authorize('create', Employee::class);

        $request->validate([
            'branch'         => 'required',
            'title'          => 'nullable',
            'firstname'         => 'required|max:100',
            'lastname'          => 'nullable|max:100',
            'gender'            => 'required',
            'nik'               => 'required|unique:App\Models\Employee,nik|max:10',
            'address'           => 'nullable|max:180',
            'address_two'       => 'nullable|max:180',
            'email'             => 'nullable|email|max:50',
            // 'email'             => 'required|unique:App\Models\Employee,email|max:50',
            'email2'            => 'nullable|max:50',
            'mobile'            => 'nullable|max:25',
            'phone'             => 'nullable|max:25',
            'phone_two'         => 'nullable|max:25',
            'hired_at'          => 'required|date',
            'terminated_at'     => 'nullable|date',
            'permanent_at'      => 'nullable|date',
            'date_of_birth'     => 'nullable|date',
            'id_branch'         => 'required',
            'id_position'       => 'required',
            'year_started'      => 'required|date',
            'year_finished'     => 'nullable|date',
            // 'id_supervisor'     => 'required',
            'no_ktp'               => "nullable|max:25",
            'no_npwp'              => "nullable|max:25",
            'no_bpjs'              => "nullable|max:25",
            'no_kpj'               => "nullable|max:25",
            'no_rek'               => "nullable|max:25",
            'ptkp_status'          => 'required',
        ]);
        $employee = Employee::create([
            'id_branch'         => $request->input('branch'),
            'id_title'         => $request->input('title'),
            'firstname'         => strtoupper($request->input('firstname')),
            'lastname'          => strtoupper($request->input('lastname')),
            'gender'            => $request->input('gender'),
            'nik'               => $request->input('nik'),
            'address'           => $request->input('address'),
            'address_two'       => $request->input('address_two'),
            'email'             => $request->input('email'),
            'email2'             => $request->input('email2'),
            'mobile'            => $request->input('mobile'),
            'phone'             => $request->input('phone'),
            'phone_two'         => $request->input('phone_two'),
            'hired_at'          => $request->input('hired_at'),
        ]);

        Employee_History::create(
            [
                'id_employee'   => $employee->id,
                'id_branch'     => $request->input('id_branch'),
                'id_position'   => $request->input('id_position'),
                'year_started'  => $request->input('year_started'),
                'year_finished' => $request->input('year_finished')
            ]
        );

        // EmployeeLevel::updateOrCreate(
        //     ['id_employee' => $employee->id],
        //     ['id_supervisor' => $request->input('id_supervisor')]
        // );

        DEmployee::create(
            [
                'id_employee'   => $employee->id,
                'permanent_at'  => $request->input('permanent_at'),
                'date_of_birth' => $request->input('date_of_birth'),
                'no_ktp'          => $request->input('no_ktp'),
                'no_npwp'          => $request->input('no_npwp'),
                'no_bpjs'          => $request->input('no_bpjs'),
                'no_kpj'          => $request->input('no_kpj'),
                'no_rek'          => $request->input('no_rek'),
                'ptkp_status'          => $request->input('ptkp_status'),
            ],
        );

        //event activity log
        $logMessage = 'created';
        $subjectLog = $employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return Redirect::route('employee.show', $employee->id)->with('success', "Successfull Create new Employee $employee->firstname $employee->lastname");
    }

    public function empStore(Request $request, $id)
    {
        $request->validate([
            'id_branch'         => 'required',
            'id_position'       => 'required',
            'year_started'      => 'required|date',
            'year_finished'      => 'nullable|date',
            'branch_scope'      => 'nullable',
        ]);

        $new_year_finished = ($request->filled('year_finished')) ? Carbon::parse($request->input('year_finished'))->addHours(23)->addMinutes(59)->addSeconds(59) : null;

        $employee_History = Employee_History::create([
            'id_employee'       => $id,
            'id_branch'         => $request->input('id_branch'),
            'id_position'       => $request->input('id_position'),
            'year_started'      => $request->input('year_started'),
            'year_finished'     => $new_year_finished,
            'branch_scope'      => $request->input('branch_scope'),
        ]);

        //event activity log
        $logMessage = "new position created, {$employee_History->position->position_name} in {$employee_History->branch->branch_name}";
        $subjectLog = $employee_History->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        if (auth()->user()->roles == 'user') {
            return Redirect::route('profile.user_profile')->with('success', "Successfull add employee history.");
        } else {

            return Redirect::route('employee.show', $id)->with('success', "Successfull Create new Employee History");
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  Employee  $employee
     * @return \Illuminate\Http\Response
     */
    public function show(Employee $employee)
    {
        $title = "Employee";

        if (auth()->user()->roles == 'user') {
            $title = "Subordinate";
        }

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-employee.json' : 'lang/en-employee.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        $dataActivities =  Activity::with(['causer', 'subject'])->where('log_name', 'employee_log')->where('subject_id', $employee->id)->orderBy('created_at', 'DESC')->limit(10)->get();
        $employee_photo = User::where('id_employee', $employee->id)->where('role', 0)->with('config')->first();

        // $this->authorize('view', $employee);

        return Inertia::render('Employee/show', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => $title,
                    'href'  => "employee.index"
                ],
                [
                    'title'   => $employee->nik,
                    'active'  => true
                ]
            ),
            'can' => [
                'edit_employee' => auth()->user()->can('update', $employee),
                'terminate_employee' => auth()->user()->can('terminate', $employee),
                'create_history' => auth()->user()->can('create', [Employee_History::class, $employee->id]),
                'action_history' => auth()->user()->can('action', [Employee_History::class, $employee->id]),
                'create_achievement' => auth()->user()->can('create', [EmployeeAchievement::class, $employee->id]),
                'action_achievement' => auth()->user()->can('action', [EmployeeAchievement::class, $employee->id]),
                'create_depedent' => auth()->user()->can('create', [EmployeeDepedent::class, $employee->id]),
                'action_depedent' => auth()->user()->can('action', [EmployeeDepedent::class, $employee->id]),
                'create_contract' => auth()->user()->can('create', [DEmployeeContract::class, $employee->id]),
                'action_contract' => auth()->user()->can('action', [DEmployeeContract::class, $employee->id]),
                'create_education' => auth()->user()->can('create', [EmployeeEducation::class, $employee->id]),
                'action_education' => auth()->user()->can('action', [EmployeeEducation::class, $employee->id]),
                'create_emergency' => auth()->user()->can('create', [EmployeeEmergencyCt::class, $employee->id]),
                'action_emergency' => auth()->user()->can('action', [EmployeeEmergencyCt::class, $employee->id]),
                'create_experience' => auth()->user()->can('create', [EmployeeExperience::class, $employee->id]),
                'action_experience' => auth()->user()->can('action', [EmployeeExperience::class, $employee->id]),
                'create_training' => auth()->user()->can('create', [EmployeeTraining::class, $employee->id]),
                'action_training' => auth()->user()->can('action', [EmployeeTraining::class, $employee->id]),
                'action_attachment' => auth()->user()->can('action', [EmployeeAttachment::class, $employee->id]),
                'update_level' => auth()->user()->can('update', [EmployeeLevel::class, $employee->id]),
            ],
            'employee' => $employee,
            'employee_detail' => Employee_History::where('id_employee', $employee->id)->with('position')->with('branch')->get(),
            'dataBranch' => Branch::get(),
            'dataPosition' => Ref_Position::get(),
            'dataActivities' => $dataActivities,
            'translations_emp' => $translationsJson->original,
            '_token' => csrf_token(),
            '__edit'  => 'employee.edit',
            '__destroy_history' => 'employee.history.destroy',
            'empPhoto' => $employee_photo
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  Employee  $employee
     * @return \Illuminate\Http\Response
     */
    public function edit(Employee $employee)
    {
        $this->authorize('update', $employee);
        $id_branch = auth()->user()->id_branch;
        $branches = Branch::select('id', 'branch_name');
        if ($id_branch) {
            $branches->where('id', $id_branch);
        }
        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-employee.json' : 'lang/en-employee.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        $level = PositionLevel::getAncestorsDescendantsByIdEmployee($employee->id);
        // $level = EmployeeLevel::where('id_employee', $employee->id)->first();
        $subordinate = $level ? Employee::whereIn('id', ($level) ? $level->descendants->pluck('position.positions_now.*.id_employee')->collapse() : [])->whereNull('terminated_at')->where('non_employee', false)->get()->pluck('id') : [];
        $detail_employee = DEmployee::where('id_employee', $employee->id)->first();
        return Inertia::render('Employee/edit', [
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => "Employee",
                    'href'  => "employee.index"
                ],
                [
                    'title'   => $employee->nik,
                    'href'  => "employee.show",
                    'param' => $employee->id
                ],
                [
                    'title'   => "Edit",
                    'active'  => true
                ]
            ),
            'dataBranch' => $branches->get(),
            'detailEmployee' => $detail_employee,
            'dataSubordinate' => $subordinate,
            'dataPosition' => Ref_Position::get(),
            'employee_detail' => Employee_History::where('id_employee', $employee->id)->with('position')->with('branch')->get(),
            'dataEmployee' => $employee,
            'translations_emp' => $translationsJson->original,
            '_token' => csrf_token(),
            '__update'  => 'employee.update',
            '__destroy_history' => 'employee.history.destroy',
            '__terminate'  => 'employee.terminate',
        ]);
    }

    public function update(Request $request, Employee $employee, DEmployee $dEmployee)
    {

        $this->authorize('update', $employee);

        $request->validate([
            'id_branch'         => 'required',
            'id_title'          => 'nullable',
            'firstname'         => 'required|max:100',
            'lastname'          => 'nullable|max:100',
            'gender'            => 'required',
            'nik'               => "required|unique:App\Models\Employee,nik,$employee->id|max:10",
            'address'           => 'nullable|max:180',
            'address_two'       => 'nullable|max:180',
            'email'             => "nullable|email|max:50",
            // 'email'             => "required|unique:App\Models\Employee,email,$employee->id|max:50",
            'email2'            => "nullable|max:50",
            'mobile'            => 'nullable|max:25',
            'phone'             => 'nullable|max:25',
            'phone_two'         => 'nullable|max:25',
            'hired_at'          => 'nullable|date',
            'permanent_at'    => 'nullable|date',
            'date_of_birth'     => 'nullable|date',
            'no_ktp'               => "nullable|max:25",
            'no_npwp'              => "nullable|max:25",
            'no_bpjs'              => "nullable|max:25",
            'no_kpj'               => "nullable|max:25",
            'no_rek'               => "nullable|max:25",
            'ptkp_status'               => 'nullable|max:25',
        ]);

        $employee->update([
            'id_branch'         => $request->input('id_branch'),
            'id_title'          => $request->input('id_title'),
            'firstname'         => strtoupper($request->input('firstname')),
            'lastname'          => strtoupper($request->input('lastname')),
            'gender'            => $request->input('gender'),
            'nik'               => $request->input('nik'),
            'address'           => $request->input('address'),
            'address_two'       => $request->input('address_two'),
            'email'             => $request->input('email'),
            'email2'             => $request->input('email2'),
            'mobile'            => $request->input('mobile'),
            'phone'             => $request->input('phone'),
            'phone_two'         => $request->input('phone_two'),
            'hired_at'          => $request->input('hired_at')
        ]);

        $dEmployee->updateOrCreate(
            ['id_employee'      => $employee->id],
            [
                'permanent_at'   => $request->input('permanent_at'),
                'date_of_birth'     => $request->input('date_of_birth'),
                'no_ktp'          => $request->input('no_ktp'),
                'no_npwp'          => $request->input('no_npwp'),
                'no_bpjs'          => $request->input('no_bpjs'),
                'no_kpj'          => $request->input('no_kpj'),
                'no_rek'          => $request->input('no_rek'),
                'ptkp_status'          => $request->input('ptkp_status'),
            ],
        );

        //event activity log
        $logMessage = 'updated';
        $subjectLog = $employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        if (auth()->user()->roles == 'user') {
            return Redirect::route('profile.user_profile')->with('success', "Successfull updated.");
        } else {

            return Redirect::route('employee.show', $employee->id)->with('success', "Successfull updated.");
        }
    }

    public function empUpdate(Request $request, $id_employee, Employee_History $employee_History)
    {
        $this->authorize('update', $employee_History);

        $request->validate([
            'id_branch'         => 'required',
            'id_position'       => 'required',
            'year_started'      => 'required|date',
            'year_finished'      => 'nullable|date',
            'branch_scope'      => 'nullable',
        ]);
        $old_position = $employee_History->position->position_name . ' - ' . $employee_History->branch->branch_name;
        $old_period = $employee_History->year_started . ' - ' . $employee_History->year_finished;

        $new_year_finished = ($request->filled('year_finished')) ? Carbon::parse($request->input('year_finished'))->addHours(23)->addMinutes(59)->addSeconds(59) : null;

        $employee_History->update([
            'id_branch'         => $request->input('id_branch'),
            'id_position'       => $request->input('id_position'),
            'year_started'      => $request->input('year_started'),
            'year_finished'     => $new_year_finished,
            'branch_scope'     => $request->input('branch_scope')
        ]);

        $new_position = Ref_Position::find($employee_History->id_position);
        $new_branch = Branch::find($employee_History->id_branch);
        $appConfig = AppConfig::first();
        $employee = $employee_History->employee->firstname . ' ' . $employee_History->employee->lastname;
        $admin = auth()->user()->name;
        $new_year_finished = $employee_History->year_finished == null ? 'Now' : Carbon::parse($employee_History->year_finished)->format('d/m/Y');

        // dd($employee_History->year_finished);
        $details = [
            'old_period' => $old_period,
            'new_period' => Carbon::parse($employee_History->year_started)->format('d/m/Y') . ' - ' . $new_year_finished,
            'employee' =>  $employee,
            'submission_type' => "Mutation",
            'new_position' => "{$new_position->position_name} - {$new_branch->branch_name}",
            'old_position' => $old_position,
            'subject' => "{$employee}'s Position was updated by {$admin}"
        ];

        if ($appConfig->email_cc != null) {
            $emailCC = explode(",", $appConfig->email_cc);
            // notif to HR Mail if submission is approve
            Mail::send('emails.notifEmailAllActivityHRIS', $details, function ($message) use ($emailCC, $details) {
                $message->to($emailCC)
                    ->subject($details["subject"]);
            });
        }

        //event activity log
        $logMessage = 'position updated';
        $subjectLog = $employee_History->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        if (auth()->user()->roles == 'user') {
            return Redirect::route('profile.user_profile')->with('success', "Successfull updated history");
        } else {

            return Redirect::route('employee.show', $id_employee)->with('success', "Successfull updated history.");
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Employee $employee)
    {
        $this->authorize('delete', $employee);

        $employee->delete();

        //event activity log
        $logMessage = 'deleted';
        $subjectLog = $employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return Redirect::route('employee.index')->with('success', "Employee $employee->firstname $employee->lastname deleted.");
    }

    public function empDestroy($id, Employee_History $employee_History)
    {
        $this->authorize('delete', $employee_History);

        $employee_History->delete();

        //event activity log
        $logMessage = 'position deleted';
        $subjectLog = $employee_History->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        if (auth()->user()->roles == 'user') {
            return Redirect::route('profile.user_profile', $id)->with('success', "Employee History deleted.");
        } else {

            return Redirect::route('employee.show', $id)->with('success', "Employee History deleted.");
        }
    }

    // import excel
    public function importexcel(Request $request)
    {
        $this->authorize('importExcel', Employee::class);
        // validasi
        $this->validate($request, [
            'file' => 'required|mimes:csv,xls,xlsx'
        ]);
        // import data
        Excel::import(new ImportEmployee, $request->file('file'));

        // alihkan halaman kembali
        return Redirect::route('employee.index')->with('success', "Successfull Import Excel Employee");
    }

    // on terminate
    public function terminateEmployee(Request $request, $id)
    {
        $this->authorize('terminate', Employee::class);
        // validasi
        $this->validate($request, [
            'terminated_at' => 'required'
        ]);

        // ubah tanggal terminate employee
        $employee = Employee::find($id);
        $position_name = $employee->position_now->position->position_name ?? null;
        $branch_name = $employee->position_now->branch->branch_name ?? null;
        $employee->terminated_at = $request->input('terminated_at');
        $employee->save();

        // ubah posisi employee jadi terminate
        $new_year_finished = ($request->filled('terminated_at')) ? Carbon::parse($request->input('terminated_at'))->subDay()->addHours(23)->addMinutes(59)->addSeconds(59) : null;

        $employee_History = Employee_History::where(function ($query) use ($id) {
            $query->where('id_employee', $id)
                ->where('year_started', '<=', Carbon::now()->toDateString())
                ->where('year_finished', '>=', Carbon::now()->toDateString());
        })
            ->orWhere(function ($query) use ($id) {
                $query->where('id_employee', $id)
                    ->where('year_started', '<=', Carbon::now()->toDateString())
                    ->where('year_finished', null);
            })->first();

        if (!$employee_History) {
            $employee_History = Employee_History::where('id_employee', $id)->orderByDesc('year_finished')->first();
        }

        if ($employee_History) {
            $position_name = $employee_History->position->position_name;
            $branch_name = $employee_History->branch->branch_name;
            $employee_History->year_finished = $new_year_finished;
            $employee_History->save();
        }

        $nullBranch = Branch::where('branch_name', 'NULL')->first();
        $nullPosition = Ref_Position::where('position_name', 'TERMINATE')->first();
        Employee_History::create([
            'id_employee'       => $id,
            'id_branch'         => $nullBranch->id,
            'id_position'       => $nullPosition->id,
            'year_started'      => $request->input('terminated_at'),
            'year_finished'     => null,
        ]);

        //if employee has several subordinates, change new supervisor to subordinate
        // if (count($request->data_subordinate) > 0) {
        //     EmployeeLevel::whereIn('id_employee', $request->data_subordinate)
        //         ->update(['id_supervisor' => $request->id_new_supervisor ?? 0]);

        //     //if request has id_new_supervisor and last supervisor has another supervisor then assign that to new supervisor
        //     if ($request->id_new_supervisor) {
        //         $anotherSupervisor = EmployeeLevel::where('id_employee', $id)->first('id_supervisor');
        //         EmployeeLevel::where('id_employee', $request->id_new_supervisor)
        //             ->update(['id_supervisor' => $anotherSupervisor->id_supervisor]);

        //         foreach ($request->data_subordinate as $subordinate) {
        //             $empLevel = EmployeeLevel::where('id_employee', $subordinate)->first();

        //             //event activity log
        //             $logMessage = "set supervisor to {$empLevel->employeeSupervisor->nik} | {$empLevel->employeeSupervisor->firstname} {$empLevel->employeeSupervisor->lastname}";
        //             $subjectLog = $empLevel->employee;
        //             event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog));
        //         }
        //     } else {
        //         foreach ($request->data_subordinate as $subordinate) {
        //             $empLevel = EmployeeLevel::where('id_employee', $subordinate)->first();

        //             //event activity log
        //             $logMessage = "set supervisor to default (employee doesn't have a supervisor)";
        //             $subjectLog = $empLevel->employee;
        //             event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog));
        //         }
        //     }
        // }

        $appConfig = AppConfig::first();

        $admin = auth()->user()->name;
        $details = [
            'terminated_date' => $request->input('terminated_at'),
            'employee' =>  "{$employee->firstname} {$employee->lastname}",
            'submission_type' => "Terminate",
            'position' => "{$position_name} - {$branch_name}",
            'subject' => "{$employee->firstname} {$employee->lastname} was terminated by {$admin}"
        ];

        if ($appConfig->email_cc != null) {

            $emailCC = explode(",", $appConfig->email_cc);;
            // notif to HR Mail if submission is approve
            Mail::send('emails.notifEmailAllActivityHRIS', $details, function ($message) use ($emailCC, $details) {
                $message->to($emailCC)
                    ->subject($details["subject"]);
            });
        }

        //event activity log
        $logMessage = 'terminated';
        $subjectLog = $employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));
        return Redirect::route('employee.show', $id)->with('success', "Successfull Terminated.");
    }

    //employee presence
    public function employeeAttendance(Request $request, $id)
    {
        $employee = Employee::where('id', $id)->with('title')->with('branch')->first();
        $title = "Employee";

        if (auth()->user()->roles == 'user') {
            $title = "Subordinate";
        }

        return Inertia::render('Employee/attendance', [
            'dataEmployee' => $employee,
            // 'perPage' => 10,
            'filters' => $request->all(),
            'breadcrumbItems' => array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => $title,
                    'href'  => "employee.index"
                ],
                [
                    'title'   => $employee->nik . ' - Attendance',
                    'active'  => true
                ]
            ),
            '__attendance' => 'employee.attendance.index',
        ]);
    }


    public function serviceUpdate(Request $request)
    {

        // $this->authorize('update', $employee);

        $request->validate([
            'id_branch'         => 'required',
            'id_title'          => 'nullable',
            'firstname'         => 'required|max:100',
            'lastname'          => 'nullable|max:100',
            'gender'            => 'required',
            'nik'               => "required|unique:App\Models\Employee,nik," . auth()->user()->id_employee . "|max:10",
            'address'           => 'nullable|max:180',
            'address_two'       => 'nullable|max:180',
            'email'             => "nullable|email|max:50",
            // 'email'             => "required|unique:App\Models\Employee,email," . auth()->user()->id_employee . "|max:50",
            'email2'             => "nullable|max:50",
            'mobile'            => 'nullable|max:25',
            'phone'             => 'nullable|max:25',
            'phone_two'         => 'nullable|max:25',
            'hired_at'          => 'nullable|date',
            // 'no_ktp'               => "required|unique:App\Models\Employee,no_ktp," . auth()->user()->id_employee . "|max:25",
            // 'no_npwp'              => "required|unique:App\Models\Employee,no_npwp," . auth()->user()->id_employee . "|max:30",
            // 'no_bpjs'              => "required|unique:App\Models\Employee,no_bpjs," . auth()->user()->id_employee . "|max:30",
            // 'no_kpj'               => "required|unique:App\Models\Employee,no_kpj," . auth()->user()->id_employee . "|max:30",
            // 'no_rek'               => "required|unique:App\Models\Employee,no_rek," . auth()->user()->id_employee . "|max:30",
            // 'status'               => 'required',
        ]);

        $employee = Employee::find(auth()->user()->id_employee);
        $employee->update([
            'id_branch'         => $request->input('id_branch'),
            'id_title'          => $request->input('id_title'),
            'firstname'         => $request->input('firstname'),
            'lastname'          => $request->input('lastname'),
            'gender'            => $request->input('gender'),
            'nik'               => $request->input('nik'),
            'address'           => $request->input('address'),
            'address_two'       => $request->input('address_two'),
            'email'             => $request->input('email'),
            'email2'             => $request->input('email2'),
            'mobile'            => $request->input('mobile'),
            'phone'             => $request->input('phone'),
            'phone_two'         => $request->input('phone_two'),
        ]);

        return response()->json([
            'status' => 200,
            'message' => "Successfull updated."
        ]);
    }

    public function uploadPhotoProfile(Request $request)
    {
        $path = Storage::putFile('public/profile', $request->file('profile'));
        $url = Storage::url($path);
        $employee_photo_user = User::where('id_employee', $request->id_employee)->where('role', 0)->with('config')->first();
        $userConfig = UserConfig::where('id_user', $employee_photo_user->id)->first();
        if ($userConfig) {
            Storage::delete($userConfig->photo);
        }

        UserConfig::updateOrCreate(
            ['id_user' => $employee_photo_user->id],
            ['photo' => $path]
        );

        //event activity log
        $logMessage = "successfull upload profile photo";
        $subjectLog = $employee_photo_user->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'url'       => $url,
            'message' => "Successfull upload image."
        ]);
    }

    public function removePhotoProfile(Request $request)
    {
        $employee_photo_user = User::where('id_employee', $request->id_employee)->where('role', 0)->with('config')->first();
        $userConfig = UserConfig::where('id_user', $employee_photo_user->id)->first();
        if ($userConfig) {
            Storage::delete($userConfig->photo);
        }

        UserConfig::updateOrCreate(
            ['id_user' => $employee_photo_user->id],
            ['photo' => null]
        );

        //event activity log
        $logMessage = "photo profile removed";
        $subjectLog = $employee_photo_user->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Photo profile removed."
        ]);
    }

    public function getSubordinateBranchandPositions(Request $request, $id_position)
    {
        $descendants = PositionLevel::where('id_position', $id_position)->with(['descendants' => function ($query) {
            $query->with(['position']);
        }])->get();

        // Map to only include id_position and position_name
        $mappedDescendants = $descendants->flatMap(function ($positionLevel) {
            return $positionLevel->descendants->map(function ($descendant) {
                return [
                    'id' => $descendant->id_position,
                    'position_name' => $descendant->position->position_name,
                ];
            });
        });

        return response()->json($mappedDescendants);
    }


    // public function export()
    // {
    //     // Check the number of records first
    //     $userCount = User::count();

    //     $fileName = 'users-' . now()->format('Y-m-d_H:i:s') . '.csv';

    //     if ($userCount > 500) {
    //         // Queue the export if there are more than 500 records
    //         Excel::queue(new UsersExport, $fileName, 'public');

    //         return response()->json(['message' => 'Export queued successfully, file will be saved as: ' . $fileName]);
    //     } else {
    //         // Export directly if there are 500 records or less
    //         Excel::store(new UsersExport, $fileName, 'public');

    //         return response()->json(['message' => 'Export completed successfully, file saved as: ' . $fileName]);
    //     }
    // }

    public function export(Request $request)
    {
        $this->authorize('exportExcel', [Employee::class, $request->checkedBranch ?? null]);

        $tab = "active";
        if ($request->has('tab')) {
            $tab = $request->input('tab');
        }

        $id_branch = auth()->user()->id_branch;
        $query = Employee::getEmployees($request, $tab, $id_branch);

        $branch_name = 'All';
        if ($request->checkedBranch) {
            $branch_name = Branch::where('id', $request->checkedBranch)->first()->branch_name;
        }

        $fileName = ucwords(strtolower($branch_name)) . ' - Employee (' . ucfirst($tab) . ').xlsx';

        return (new EmployeeExport($query))->download($fileName);
    }

    public function getSubordinateApi(Request $request)
    {
        $tab = "active";

        $id_branch = auth('api_mobile')->user()->id_branch;
        $employees = Employee::getEmployees($request, $tab, $id_branch);

        $mappedDescendantsPosition = null;
        $dataBranches = auth('api_mobile')->user()->roles == 'user' ? null : Branch::where('branch_name', '<>', 'NULL')->get();

        if (auth('api_mobile')->user()->roles == 'user') {
            $id_position = auth()->user()->employee->position_now->position->id;
            $descendants = PositionLevel::where('id_position', $id_position)->with(['descendants' => function ($query) {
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

            switch ($id_position) {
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
        }

        return response()->json([
            'dataEmployees' => $employees->simplePaginate(10),
            'dataBranches'  => $dataBranches,
            'dataPosition' => $mappedDescendantsPosition,
        ]);
    }
}
