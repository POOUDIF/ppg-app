<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DEmployeeAgenda extends Model
{
    use SoftDeletes;
    protected $guarded = [];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    public function subAgenda()
    {
        return $this->hasMany(DEmpSubAgenda::class, 'id_emp_agenda');
    }

    public static function getAgendas($param, $id_employee)
    {
        $agendas = Self::select('*')->with('employee')->with(['subAgenda' => function($query) {
            $query->with('latestComment');
        }])->where('id_employee', $id_employee);

        if ($param->search) {
            $agendas->whereHas('subAgenda', function (Builder $query) use ($param) {
                $query->where('title', 'LIKE', '%' . $param->search . '%');
                $query->orWhere('description', 'LIKE', '%' . $param->search . '%');
            });
        }

        if ($param->searchDate) {
            $agendas->whereBetween('agenda_date', [$param->searchDate[0], $param->searchDate[1]]);
        }

        return $agendas->orderBy('agenda_date', 'desc')->orderBy('created_at', 'desc');
    }

    public static function getAgendasReport($param, $id_employee)
    {
        // Get the list of subordinate employee IDs
        $subordinates = PositionLevel::getAncestorsDescendantsByIdEmployee($id_employee)->descendants->pluck('position.positions_now.*.employee.id')->collapse()->toArray();

        // Add the current employee ID to the list of subordinates
        $subordinates[] = $id_employee;

        // Fetch agendas for the subordinate employees
        $agendas = Self::select('*')->with(['employee' => function ($query) {
            return $query->with(['position_now' => function ($position_now) {
                return $position_now->with(['position' => function ($position) {
                    return $position->with('department');
                }])->with('branch');
            }]);
        }])->with('subAgenda')->whereIn('id_employee', $subordinates);

        if ($param->search) {
            $agendas->whereHas('subAgenda', function (Builder $query) use ($param) {
                $query->where('title', 'LIKE', '%' . $param->search . '%')
                    ->orWhere('description', 'LIKE', '%' . $param->search . '%');
            });
        }

        if ($param->searchDate) {
            $agendas->whereBetween('agenda_date', [$param->searchDate[0], $param->searchDate[1]]);
        }

        // Apply branch filter
        if (!empty($param->branch)) {
            $agendas->whereHas('employee.branch', function (Builder $query) use ($param) {
                $query->where('branch_name', $param->branch);
            });
        }

        // Apply position name filter
        if (!empty($param->positionName)) {
            $agendas->whereHas('employee.emp_history.position', function (Builder $query) use ($param) {
                $query->where('position_name', $param->positionName);
            });
        }

        return $agendas->orderBy('agenda_date', 'desc')->orderBy('created_at', 'desc');
    }

    public static function getAgendaSelectedDate($selectedDate, $id_employee)
    {
        $agendas = Self::select('*')->with('employee')->with('subAgenda')->where('id_employee', $id_employee)->where('agenda_date', $selectedDate);

        return $agendas->orderBy('agenda_date', 'desc')->orderBy('created_at', 'desc')->get();
    }

    public static function getAgendasApi($param, $id_employee)
    {
        $agendas = Self::select('*')->with('employee')->with(['subAgenda' => function($query) {
            $query->with('latestComment')->orderBy('created_at', 'desc');
        }])->where('id_employee', $id_employee);

        if ($param->search) {
            $agendas->whereHas('subAgenda', function (Builder $query) use ($param) {
                $query->where('title', 'LIKE', '%' . $param->search . '%');
                $query->orWhere('description', 'LIKE', '%' . $param->search . '%');
            });
        }

        if ($param->searchDate) {
            $agendas->where('agenda_date', $param->searchDate);
        }

        return $agendas->orderBy('agenda_date', 'desc')->orderBy('created_at', 'desc');
    }
}
