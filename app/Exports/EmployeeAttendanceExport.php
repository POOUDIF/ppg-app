<?php

namespace App\Exports;

use App\Models\DEmployeeAttendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class EmployeeAttendanceExport implements WithMultipleSheets
{
    use Exportable;

    public function __construct(string $startDate, string $endDate, int $idBranch)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->idBranch = $idBranch;
    }

    public function sheets(): array
    {
        $sheets = [];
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
            ->select(DB::raw('a.id, a.firstname, a.lastname'))
            ->joinSub($position_now, 'b', function ($join) {
                $join->on('b.id_employee', '=', 'a.id');
            })
            ->where('b.id_branch_now', $this->idBranch)
            ->whereNull('a.terminated_at')->orderBy('a.id', 'asc')->get();

        for ($index = 0; $index < $employee->count(); $index++) {
            $sheets[] = new AttendancesPerMonthEmployeeSheet($this->startDate, $this->endDate, $employee[$index]->id, $employee[$index]->firstname, $employee[$index]->lastname);
        }

        return $sheets;
    }
}
