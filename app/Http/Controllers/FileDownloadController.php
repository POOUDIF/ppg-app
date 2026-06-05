<?php

namespace App\Http\Controllers;

use App\Models\DEmployeeAgenda;
use App\Models\DEmployeeAttendance;
use App\Models\DSubmissionAttachment;
use App\Models\Employee;
use App\Models\EmployeeAttachment;
use App\Models\ReqUpdateAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

class FileDownloadController extends Controller
{
    public function dSubmissionAttachmentDownload(Request $request, DSubmissionAttachment $dSubmissionAttachment)
    {
        $this->authorize('attachSubmission', $dSubmissionAttachment);
        $filename = $request->query('name');
        if (!$filename) {
            return Response::json('please provide valid path', 400);
        }

        $filepath = 'public/uploads/submission/attach/' . $filename;

        // check on ftp
        if (Storage::disk('sftp')->exists($filepath)) {
            return Storage::disk('sftp')->download($filepath, $filename, [
                'Content-Disposition' => 'inline'
            ]);
        }
        return Storage::download($filepath, $filename, [
            'Content-Disposition' => 'inline'
        ]);
    }

    public function employeeAttachmentDownload(Request $request, EmployeeAttachment $employeeAttachment)
    {
        $id_subordinate = $request->query('id_subordinate') ?? null;
        $this->authorize('download', [$employeeAttachment, $id_subordinate]);
        $filename = $request->query('name');
        if (!$filename) {
            return Response::json('please provide valid path', 400);
        }

        $filepath = 'public/uploads/employee/attach/' . $filename;

        // check on ftp
        if (Storage::disk('sftp')->exists($filepath)) {
            return Storage::disk('sftp')->download($filepath, $filename, [
                'Content-Disposition' => 'inline'
            ]);
        }
        return Storage::download($filepath, $filename, [
            'Content-Disposition' => 'inline'
        ]);
    }

    public function attendanceAttachmentDownload(Request $request, DEmployeeAttendance $employeeAttendance)
    {
        $id_subordinate = $request->query('id_subordinate') ?? null;
        $this->authorize('attachment', [$employeeAttendance, $id_subordinate]);
        $filename = $request->query('name');
        if (!$filename) {
            return Response::json('please provide valid path', 400);
        }

        $filepath = 'public/uploads/employee/attendance/attach/' . $filename;

        // check on ftp
        if (Storage::disk('sftp')->exists($filepath)) {
            return Storage::disk('sftp')->download($filepath, $filename, [
                'Content-Disposition' => 'inline'
            ]);
        }
        return Storage::download($filepath, $filename, [
            'Content-Disposition' => 'inline'
        ]);
    }

    public function attendanceCheckInOutDownload(Request $request, DEmployeeAttendance $employeeAttendance)
    {
        $id_subordinate = $request->query('id_subordinate') ?? null;
        $this->authorize('attachment', [$employeeAttendance, $id_subordinate]);
        $filename = $request->query('name');
        if (!$filename) {
            return Response::json('please provide valid path', 400);
        }

        $filepath = 'public/uploads/employee/attendances/' . $employeeAttendance->id_employee . '/' . $filename;

        // check on ftp
        if (Storage::disk('sftp')->exists($filepath)) {
            return Storage::disk('sftp')->download($filepath, $filename, [
                'Content-Disposition' => 'inline'
            ]);
        }
        return Storage::download($filepath, $filename, [
            'Content-Disposition' => 'inline'
        ]);
    }

    public function agendaCheckInOutDownload(Request $request, DEmployeeAgenda $employeeAgenda)
    {
        // dd($employeeAgenda);
        // $id_subordinate = $request->query('id_subordinate') ?? null;
        // $this->authorize('attachment', [$employeeAttendance, $id_subordinate]);
        $filename = $request->query('name');
        if (!$filename) {
            return Response::json('please provide valid path', 400);
        }

        $filepath = 'public/uploads/employee/agendas/' . $employeeAgenda->id . '/' . $filename;

        // check on ftp
        if (Storage::disk('sftp')->exists($filepath)) {
            return Storage::disk('sftp')->download($filepath, $filename, [
                'Content-Disposition' => 'inline'
            ]);
        }
        return Storage::download($filepath, $filename, [
            'Content-Disposition' => 'inline'
        ]);
    }
}
