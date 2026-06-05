<?php

namespace App\Http\Controllers;

use App\Events\OnLoggingActivity;
use App\Models\EmployeeAttachment;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Arr;

class EmployeeAttachmentController extends Controller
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
    public function index()
    {
        //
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
    }

    // SERVICE
    public function serviceGet($id_employee)
    {
        // authorization untuk admin dan supervisor
        $this->authorize('viewAny', [EmployeeAttachment::class, $id_employee]);
        return $this->get($id_employee);
    }

    public function serviceProfileGet()
    {
        // authorization untuk user profile
        $this->authorize('profileViewAny', EmployeeAttachment::class);
        return $this->get(auth()->user()->id_employee);
    }

    public function serviceStore(Request $request, $id_employee)
    {
        // authorize disini
        $this->authorize('create', [EmployeeAttachment::class, $id_employee]);
        return $this->store($request, $id_employee);
    }

    public function serviceProfileStore(Request $request)
    {
        // authorize disini
        $this->authorize('create', [EmployeeAttachment::class, auth()->user()->id_employee]);
        return $this->store($request, auth()->user()->id_employee);
    }

    public function serviceDestroy(EmployeeAttachment $employeeAttachment)
    {
        $this->authorize('delete', $employeeAttachment);
        // $employeeDepedent = EmployeeAttachment::where('id', $id)->where('id_employee', $id_employee)->first();
        $employeeAttachment->delete();

        //event activity log
        $logMessage = "attachment {$employeeAttachment->real_name} deleted";
        $subjectLog = $employeeAttachment->employee;
        $properties = ['key' => 'status', 'value' => 'danger'];
        event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));

        return response()->json([
            'status' => 200,
            'message' => "Successfull delete attachment."
        ]);
    }

    protected function get($id_employee)
    {
        $attachments = EmployeeAttachment::where('id_employee', $id_employee)->get();
        return $attachments->map(
            function ($employeeAttachment) {
                $can = [
                    'delete' => auth()->user()->can('delete', $employeeAttachment),
                ];
                $employeeAttachment['can'] = $can;
                return $employeeAttachment;
            }
        );
    }

    protected function store(Request $request, $id_employee)
    {
        $dataAttachment = [];
        foreach ($request->file('files') as $file) {

            $fileHash = str_replace('.' . $file->extension(), '', $file->hashName());
            $fileName = $fileHash . '.' . $file->getClientOriginalExtension();

            if (Storage::disk('sftp')->putFileAs('public/uploads/employee/attach', $file, $fileName)) {
                $attachments = EmployeeAttachment::create([
                    'id_employee' => $id_employee,
                    'name' => $fileName,
                    'real_name' => $file->getClientOriginalName()
                ]);
                // $attachments->name = Storage::url('public/uploads/employee/attach/' . $attachments->name);
                array_push($dataAttachment, $attachments);
                array_merge($dataAttachment, ['id' => $attachments->id]);

                //event activity log
                $logMessage = "new attachment {$file->getClientOriginalName()} added";
                $subjectLog = $attachments->employee;
                $properties = ['key' => 'status', 'value' => 'success'];
                event(new OnLoggingActivity($this->logName, $logMessage, $subjectLog, $properties));
            }
        }

        return response()->json([
            'status' => 200,
            'message' => "Successfull upload attachment file.",
            'attachment' => $dataAttachment,
            // 'id' => $attachments->id
        ]);
    }
}
