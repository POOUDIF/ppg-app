<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AttendancesPerMonthEmployeeSheet implements FromQuery, WithTitle, WithHeadings, WithMapping, WithStyles
{
    private $startDate, $endDate, $idEmployee, $firstName, $lastName;
    public function __construct(string $startDate, string $endDate, int $idEmployee, string $firstName, string $lastName)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->idEmployee = $idEmployee;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
    }

    public function headings(): array
    {
        return [
            'Attendance Date',
            'Description',
            'Branch',
            'NIK',
            'Employee',
            'Check In',
            'Check Out',
            'Lat_In',
            'Lng_In',
            'Lat_Out',
            'Lng_Out',
            'Submission',
            'Come In Late (minute)',
            'Early Out (minute)',
            'Overtime (minute)',
            "Attendance Type ID", //P = 16
            "Request Update Attendance"
        ];
    }

    public function map($attendance): array
    {
        return [
            $attendance->attendance_date,
            ($attendance->id_employee_attendance) ? 'Updated Attendance - ' . $attendance->description : $attendance->name,
            $attendance->branch_name,
            $attendance->nik,
            strtoupper($attendance->firstname) . ' ' . strtoupper($attendance->lastname),
            ($attendance->id_employee_attendance) ? $attendance->check_in_update : $attendance->check_in,
            ($attendance->id_employee_attendance) ? $attendance->check_out_update : $attendance->check_out,
            $attendance->lat_in,
            $attendance->lng_in,
            $attendance->lat_out,
            $attendance->lng_out,
            $attendance->code_permit ?? $attendance->code_leave,
            $attendance->id_employee_attendance ? $attendance->late_in_update : $attendance->late_in,
            $attendance->id_employee_attendance ? $attendance->early_out_update : $attendance->early_out,
            $attendance->id_employee_attendance ? $attendance->overtime_update : $attendance->overtime,
            $attendance->id_type,
            ($attendance->id_employee_attendance) ? "YES" : ($attendance->is_active_update ? "YES" : "NO"),
        ];
    }

    public function query()
    {
        $db = \DB::connection('opis_db')->getDatabaseName();

        $position_now = DB::table(DB::raw($db . '.emp_history a'))
            ->select(DB::raw('a.id_employee, b.branch_name, a.id_branch as id_branch_now'))
            ->join(DB::raw($db . '.m_branches as b'), 'a.id_branch', '=', 'b.id')
            ->where(function ($query) {
                $query->where('a.year_started', '<=', Carbon::now()->toDateString())
                    ->where('a.year_finished', '>=', Carbon::now()->toDateString());
            })
            ->orWhere(function ($query) {
                $query->where('a.year_started', '<=', Carbon::now()->toDateString())
                    ->where('a.year_finished', null);
            })
            ->where('b.branch_name', '<>', 'NULL');

        $employee = DB::table(DB::raw($db . '.m_employees a'))
            ->joinSub($position_now, 'b', function ($join) {
                $join->on('b.id_employee', '=', 'a.id');
            });

        $req_update_attendance = DB::table(DB::raw('req_update_attendances'))
            ->where('status', 'approve');

        return DB::table(DB::raw('d_employee_attendances a'))
            ->select(DB::raw('a.attendance_date, a.id_type, c.name, b.branch_name, b.nik, b.firstname, b.lastname, a.check_in, a.check_out,
            a.lat_in, a.lng_in, a.lat_out, a.lng_out, a.late_in, a.early_out, a.overtime, d.code as code_permit, e.code as code_leave,
            a.created_at, a.updated_at, f.id_employee_attendance, f.description, f.check_in as check_in_update, f.check_out as check_out_update,
            f.late_in as late_in_update, f.early_out as early_out_update, f.overtime as overtime_update, f.is_active as is_active_update, g.time_in, g.time_out'))
            ->joinSub($employee, 'b', function ($join) {
                $join->on('a.id_employee', '=', 'b.id');
            })
            ->join(DB::raw('ref_attendance_types c'), 'a.id_type', '=', 'c.id')
            ->leftJoin(DB::raw('d_permits d'), 'a.id_submission', '=', 'd.id_submission')
            ->leftJoin(DB::raw('d_leaves e'), 'a.id_submission', '=', 'e.id_submission')
            ->leftJoinSub($req_update_attendance, 'f', function ($join) {
                $join->on('a.id', '=', 'f.id_employee_attendance');
            })
            ->leftJoin(DB::raw('ref_working_hours g'), 'g.id', '=', 'a.id_ref_working_hour')
            ->where('a.id_employee', $this->idEmployee)
            ->whereBetween('a.attendance_date', [$this->startDate, $this->endDate])
            ->orderByDesc('a.created_at');
    }

    public function styles(Worksheet $sheet)
    {
        foreach ($sheet->getColumnIterator() as $column) {
            $sheet->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
        }
        $styleArray = [
            'font' => [
                'bold' => true,
                'color' => [
                    'argb' => 'FFFFFF',
                ],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                ],
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => [
                    'argb' => '000000',
                ],
            ],
        ];

        $sheet->getStyle('A1:Q1')->applyFromArray($styleArray);
        // Get the highest row and column numbers referenced in the worksheet
        $highestRow = $sheet->getHighestRow(); // e.g. 10
        $highestColumn = $sheet->getHighestColumn(); // e.g 'F'
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn); // e.g. 5

        $styleArraySubmission = $styleArray;
        $styleArraySubmission['font']['bold'] = false;
        $styleArraySubmission['font']['color']['argb'] = '000000';

        for ($row = 2; $row <= $highestRow; ++$row) {
            $cellType = $sheet->getCellByColumnAndRow(16, $row);
            $valueIdType = $cellType->getValue();

            if ($highestColumnIndex == 17) {
                $cellReqUpdate = $sheet->getCellByColumnAndRow(17, $row);
                $valueReqUpdate = $cellReqUpdate->getValue();
            }

            if (in_array($valueIdType, [4, 5]) || $valueReqUpdate == "YES") {
                $styleArraySubmission['fill']['startColor']['argb'] = 'ffdb99';
            } elseif (in_array($valueIdType, [7, 8, 17])) {
                $styleArraySubmission['fill']['startColor']['argb'] = 'aabbcc';
            } elseif (in_array($valueIdType, [3, 10, 11, 12, 13]) && $valueReqUpdate == "NO") {
                $styleArraySubmission['fill']['startColor']['argb'] = 'ed7979';
            } elseif ($valueIdType == 16) {
                $styleArraySubmission['fill']['startColor']['argb'] = 'aaccb8';
            } else {
                $styleArraySubmission['fill']['startColor']['argb'] = 'ffffff';
            }

            // Apply styles to a range of cells
            $sheet->getStyle("A{$row}:Q{$row}")->applyFromArray($styleArraySubmission);
        }
    }

    /**
     * @return string
     */
    public function title(): string
    {

        return strtoupper($this->firstName) . ' ' . strtoupper($this->lastName);
    }
}
