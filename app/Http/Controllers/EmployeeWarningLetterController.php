<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Models\Branch;
use App\Models\DEmployee;
use App\Models\DEmployeeWarningLetter;
use App\Models\Employee;
use App\Models\UserConfig;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class EmployeeWarningLetterController extends Controller
{
    private $logName;

    public function __construct()
    {
        $this->logName = 'employee_log';
    }

    public function index(Request $request)
    {

        // authorization untuk admin dan supervisor
        $this->authorize('viewAny', DEmployeeWarningLetter::class);
        $breadcrumb =  array(
            [
                'icon'    => "fa-home",
                'title'   => "Dashboard",
                'href'    => "dashboard"
            ],
            [
                'title'   => 'Warning Letter',
                'active'  => true
            ]
        );
        $show_action = true;

        $startDate = Carbon::now()->firstOfMonth();
        $endDate = Carbon::now()->lastOfMonth();

        if ($request->missing('tab')) {
            $request->input('tab', 'unpublish');
        }

        if ($request->input('search') && $request->selected == 'date') {
            $startDate = Carbon::parse($request->search[0]);
            $endDate = Carbon::parse($request->search[1]);
        }

        if ($request->input('search') && $request->selected == 'month') {
            $startDate = Carbon::parse($request->search);
            $endDate = Carbon::parse($request->search);
        }

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-warning-letter.json' : 'lang/en-warning-letter.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));
        $dataBranch = Branch::where('branch_name', '<>', 'NULL')->get();

        return Inertia::render('Admin/WarningLetter', [
            'warningLetter' => DEmployeeWarningLetter::getEmployeeWarningLetters(param: $request, startDate: $startDate, endDate: $endDate)->paginate(10),
            'filters' => $request->all(),
            'translations_wl' => $translationsJson->original,
            'currentSort' => ($request->sort) ? $request->sort : '',
            'currentSortDir' => ($request->sortdir) ? $request->sortdir : '',
            'perPage' => 10,
            'show_action' => $show_action,
            'breadcrumbItems' => $breadcrumb,
            'dataBranch' => $dataBranch,
            'tab' => ['unpublish', 'published'],
            'counttab' => [
                'active' => 0,
                'terminated' => 0,
            ],
            '__index'   => 'warning-letter.index',
            '__indexEmployeeShow'   => 'employee.show',
            '__previewEmailPunishment'   => $show_action ? 'employee.warning-letter.preview-email-punishment' : 'profile.warning-letter.preview-email-punishment',
            '__previewEditEmailPunishment'   => 'employee.warning-letter.preview-edit-email-punishment',
        ]);
    }

    public function indexEmployeeApi(Request $request)
    {
        $only_published = true;
        $startDate = null;
        $endDate = null;
        $employee = Employee::getEmployeeByIdFull(auth('api_mobile')->user()->id_employee);

        // authorize
        $this->authorize('viewEmployee', [DEmployeeWarningLetter::class, $employee]);
        return response()->json([
            'warningLetter' => DEmployeeWarningLetter::getEmployeeWarningLetterByEmployee(param: $request, employee: $employee, only_published: $only_published, startDate: $startDate, endDate: $endDate)->simplePaginate(4),
        ]);
    }

    public function getActiveEmployeeWarningLetter()
    {
        $employee = Employee::getEmployeeByIdFull(auth('api_mobile')->user()->id_employee);

        // authorize
        $this->authorize('viewEmployee', [DEmployeeWarningLetter::class, $employee]);
        return response()->json([
            'activeWarningLetter' => DEmployeeWarningLetter::getActiveEmployeeWarningLetterByIdEmployee(auth('api_mobile')->user()->id_employee),
        ]);
    }



    public function indexEmployee(Request $request, Employee $employee = null)
    {

        $breadcrumb =  array(
            [
                'icon'    => "fa-home",
                'title'   => "Dashboard",
                'href'    => "dashboard"
            ],
            [
                'title'   => "Employee",
                'href'    => "employee.index"
            ],
            [
                'title'   => 'Warning Letter',
                'active'  => true
            ]
        );
        $show_action = true;
        $only_published = false;

        $startDate = Carbon::now()->firstOfMonth();
        $endDate = Carbon::now()->lastOfMonth();

        if ($request->input('search') && $request->selected == 'date') {
            $startDate = Carbon::parse($request->search[0]);
            $endDate = Carbon::parse($request->search[1]);
        }

        if ($request->input('search') && $request->selected == 'month') {
            $startDate = Carbon::parse($request->search);
            $endDate = Carbon::parse($request->search);
        }

        if ($employee == null || auth()->user()->roles == 'user') {
            $employee = Employee::getEmployeeByIdFull(auth()->user()->id_employee);
            $breadcrumb =  array(
                [
                    'icon'    => "fa-home",
                    'title'   => "Dashboard",
                    'href'    => "dashboard"
                ],
                [
                    'title'   => 'Warning Letter',
                    'active'  => true
                ]
            );
            $show_action = false;
            $only_published = true;
        }

        // authorize
        $this->authorize('viewEmployee', [DEmployeeWarningLetter::class, $employee]);

        $user_config = UserConfig::where('id_user', auth()->user()->id)->first();
        $file_locale = ($user_config->locale == 'id') ? 'lang/id-warning-letter.json' : 'lang/en-warning-letter.json';
        $translations = File::get(resource_path($file_locale));
        $translationsJson = new JsonResponse(json_decode($translations, true));

        return Inertia::render('Employee/warningLetter', [
            'warningLetter' => DEmployeeWarningLetter::getEmployeeWarningLetterByEmployee(param: $request, employee: $employee, only_published: $only_published, startDate: $startDate, endDate: $endDate)->paginate(10),
            'filters' => $request->all(),
            'translations_wl' => $translationsJson->original,
            'currentSort' => ($request->sort) ? $request->sort : '',
            'currentSortDir' => ($request->sortdir) ? $request->sortdir : '',
            'perPage' => 10,
            'employee' => $employee,
            'show_action' => $show_action,
            'breadcrumbItems' => $breadcrumb,
            '__index'   => 'employee.warning-letter.index-employee',
            '__previewEmailPunishment'   => $show_action ? 'employee.warning-letter.preview-email-punishment' : 'profile.warning-letter.preview-email-punishment',
            '__previewEditEmailPunishment'   => 'employee.warning-letter.preview-edit-email-punishment',
        ]);
    }

    public function previewEditEmailPunishment(Request $request, Employee $employee)
    {
        $this->authorize('previewEditEmailPunishment', DEmployeeWarningLetter::class);
        $punishmentMailDetails = [
            'subject'        => 'Test Warning Letter',
            'title'          => $request->get('title') ?? "Surat Teguran",
            'fullname'       => $employee->fullname,
            'nik'            => $employee->nik,
            'position'       => $employee->position_now->position->position_name ?? '??',
            'message_detail' => $request->get('message_detail') ?? ['???'],
            'active_month'   =>  $request->get('active_month') ?? '?',
            'active_from'    => $request->get('active_from') ? Carbon::parse($request->get('active_from'))->translatedFormat('d F Y') : '?? ?? ????',
            'active_until'   => $request->get('active_until') ? Carbon::parse($request->get('active_until'))->translatedFormat('d F Y') : '?? ?? ????',
            'published_at'   =>  Carbon::now()->translatedFormat('d F Y'),
            'doc_no'         => $request->get('doc_no') ?? '',
            'show_link'      => false,

        ];
        // return response($punishmentMailDetails);
        return new \App\Mail\PunishmentMail($punishmentMailDetails);
    }

    public function previewEmailPunishment(DEmployeeWarningLetter $dEmployeeWarningLetter)
    {
        $this->authorize('previewEmailPunishment', [DEmployeeWarningLetter::class, $dEmployeeWarningLetter]);
        $punishmentMailDetails = [
            'subject'        => 'Preview Warning Letter',
            'title'          => $dEmployeeWarningLetter->warningLetterCategory->name,
            'fullname'       => $dEmployeeWarningLetter->employee->fullname,
            'nik'            => $dEmployeeWarningLetter->employee->nik,
            'position'       => $dEmployeeWarningLetter->employee->position_now->position->position_name ?? '??',
            'message_detail' => $dEmployeeWarningLetter->warning_list,
            'active_month'   =>  $dEmployeeWarningLetter->warningLetterCategory->active_month,
            'active_from'    => Carbon::parse($dEmployeeWarningLetter->active_from)->translatedFormat('d F Y'),
            'active_until'   => Carbon::parse($dEmployeeWarningLetter->active_until)->translatedFormat('d F Y'),
            'published_at'   =>  Carbon::parse($dEmployeeWarningLetter->published_at)->translatedFormat('d F Y'),
            'doc_no'         => $dEmployeeWarningLetter->doc_no,
            'show_link'      => false,
        ];
        // return response($punishmentMailDetails);
        return new \App\Mail\PunishmentMail($punishmentMailDetails);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->authorize('create', DEmployeeWarningLetter::class);
        $request->validate([
            'id_employee' => 'required',
            'active_from' => 'required|date',
            'active_until' => 'required|date',
            'id_warning_letter_category' => 'required',
            'warning_list' => 'required',
            'is_active' => 'required',
            'publish' => 'nullable',
        ]);

        $dEmployeeWarningLetter = DEmployeeWarningLetter::create($request->except(['publish']));

        //event activity log
        $logMessage = "warning letter $dEmployeeWarningLetter->doc_no created";
        $subjectLog = $dEmployeeWarningLetter->employee;
        $properties = ['key' => 'status', 'value' => 'success'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));


        if ($request->input('publish')) {
            $this->actionPublish($dEmployeeWarningLetter);
        } else {
            $dEmployeeWarningLetter->published_at = null;
            $dEmployeeWarningLetter->save();
        }

        // return Redirect::route('employee.warning-letter.index-employee')->with('success', "Successfull create new warning-letter.");
        return Redirect::back()->with('success', "Successfull create new warning-letter.");
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, DEmployeeWarningLetter $dEmployeeWarningLetter)
    {
        $this->authorize('update', DEmployeeWarningLetter::class);
        $request->validate([
            'id_employee' => 'required',
            'active_from' => 'required|date',
            'active_until' => 'required|date',
            'id_warning_letter_category' => 'required',
            'warning_list' => 'required',
            'is_active' => 'required',
        ]);

        $dEmployeeWarningLetter->update($request->except(['publish']));

        if ($request->input('publish')) {
            if (is_null($dEmployeeWarningLetter->published_at)) $this->actionPublish($dEmployeeWarningLetter);
        } else {
            $dEmployeeWarningLetter->published_at = null;
            $dEmployeeWarningLetter->save();
        }

        //event activity log
        $logMessage = "warning letter $dEmployeeWarningLetter->doc_no updated";
        $subjectLog = $dEmployeeWarningLetter->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return Redirect::back()->with('success', "Successfull updated");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(DEmployeeWarningLetter $dEmployeeWarningLetter)
    {
        $this->authorize('delete', DEmployeeWarningLetter::class);
        $dEmployeeWarningLetter->delete();

        //event activity log
        $logMessage = "warning letter $dEmployeeWarningLetter->doc_no deleted";
        $subjectLog = $dEmployeeWarningLetter->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return Redirect::back()->with('success', "Successfull deleted");
    }

    public function destroyChecked(Request $request)
    {
        $this->authorize('deleteChecked', DEmployeeWarningLetter::class);
        $request->validate([
            'id_wls' => 'required|array',
        ]);

        $deletedRows = DEmployeeWarningLetter::destroy($request->id_wls);

        //event activity log
        $logMessage = "Warning letter deleted " . $deletedRows . " Rows";
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog = null, $properties));

        return Redirect::back()->with('success', "Successfull deleted " . $deletedRows . " Rows");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function publish(Request $request, DEmployeeWarningLetter $dEmployeeWarningLetter)
    {
        $this->authorize('publish', DEmployeeWarningLetter::class);
        $request->validate([
            'is_active' => 'nullable',
        ]);
        $this->actionPublish($dEmployeeWarningLetter, $request->input('is_active'));
        return Redirect::back()->with('success', "Successfull published");
    }

    public function publishChecked(Request $request)
    {
        $this->authorize('publishChecked', DEmployeeWarningLetter::class);
        $request->validate([
            'id_wls' => 'required|array'
        ]);

        $dEmployeeWarningLetters = DEmployeeWarningLetter::whereIn('id', $request->id_wls)->get();
        $dEmployeeWarningLetters->each(function ($dEmployeeWarningLetter) {
            $this->actionPublish($dEmployeeWarningLetter, true);
        });

        return Redirect::back()->with('success', "Successfull published " . $dEmployeeWarningLetters->count() . " Rows");
    }

    private function actionPublish(DEmployeeWarningLetter $dEmployeeWarningLetter, bool $is_active = false)
    {
        // kirim email disini
        $dEmployeeWarningLetter->published_at = Carbon::now();
        $dEmployeeWarningLetter->is_active = $is_active;
        $dEmployeeWarningLetter->save();

        $punishmentMailDetails = [
            'subject'        => "SHF HRIS - Punishment {$dEmployeeWarningLetter->doc_no}",
            'title'          => $dEmployeeWarningLetter->warningLetterCategory->name,
            'fullname'       => $dEmployeeWarningLetter->employee->fullname,
            'nik'            => $dEmployeeWarningLetter->employee->nik,
            'position'       => $dEmployeeWarningLetter->employee->position_now->position->position_name ?? '',
            'message_detail' => $dEmployeeWarningLetter->warning_list,
            'active_from'    => Carbon::parse($dEmployeeWarningLetter->active_from)->translatedFormat('d F Y'),
            'active_until'   => Carbon::parse($dEmployeeWarningLetter->active_until)->translatedFormat('d F Y'),
            'active_month'   => $dEmployeeWarningLetter->warningLetterCategory->active_month,
            'published_at'   =>  Carbon::parse($dEmployeeWarningLetter->published_at)->translatedFormat('d F Y'),
            'doc_no'         => $dEmployeeWarningLetter->doc_no,
            'show_link'      => true,
            'url_detail'     => route('profile.warning-letter.index-employee'),
        ];

        Mail::to($dEmployeeWarningLetter->employee->email)->send(new \App\Mail\PunishmentMail($punishmentMailDetails));

        //event activity log
        $logMessage = "warning letter $dEmployeeWarningLetter->doc_no published";
        $subjectLog = $dEmployeeWarningLetter->employee;
        $properties = ['key' => 'status', 'value' => 'info'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));
    }
}
