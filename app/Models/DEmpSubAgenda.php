<?php

namespace App\Models;

use App\AppConfig;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DEmpSubAgenda extends Model
{
    protected $guarded = [];
    protected $casts = [
        'time_in'         => 'datetime',
        'time_out'        => 'datetime',
        'hopes_synced_at' => 'datetime',
        'prom_dt'         => 'date',
    ];

    public function agenda()
    {
        return $this->belongsTo(DEmployeeAgenda::class, 'id_emp_agenda', 'id');
    }

    public function subAgendaComment()
    {
        return $this->hasMany(DSubAgendaComment::class, 'id_sub_agenda');
    }

    public function latestComment()
    {
        return $this->hasOne(DSubAgendaComment::class, 'id_sub_agenda')->latest();
    }

    public static function getEmployeeIdsByBranch($selectedBranch)
    {
        return Employee::whereHas('position_now.branch', function ($query) use ($selectedBranch) {
            $query->whereIn('id', $selectedBranch);
        })->pluck('id')->toArray();
    }

    public static function getAgendasReport($param, $id_employee)
    {
        $subordinates = PositionLevel::getAncestorsDescendantsByIdEmployee($id_employee)
            ->descendants;

        if (!empty($param->selectedPosition)) {
            $subordinates = $subordinates->filter(function ($item) use ($param) {
                return in_array($item->id_position, $param->selectedPosition);
            });
        }

        $subordinateIds = $subordinates
            ->pluck('position.positions_now.*.employee.id')
            ->collapse()
            ->toArray();

        $subordinateIds[] = $id_employee;

        if (!empty($param->selectedBranch)) {
            $branchEmployeeIds = self::getEmployeeIdsByBranch($param->selectedBranch);
            $subordinateIds    = array_intersect($subordinateIds, $branchEmployeeIds);
        }

        $subAgendas = self::select('*')->with('latestComment')
            ->whereHas('agenda', function ($query) use ($subordinateIds) {
                $query->whereIn('id_employee', $subordinateIds);
            })
            ->with(['agenda' => function ($query) {
                $query->with(['employee' => function ($query) {
                    $query->with(['position_now' => function ($position_now) {
                        $position_now->with(['position' => function ($position) {
                            $position->with('department');
                        }])->with('branch');
                    }]);
                }]);
            }]);

        if ($param->search) {
            $subAgendas->where(function ($query) use ($param) {
                $query->where('title', 'LIKE', '%' . $param->search . '%')
                    ->orWhere('description', 'LIKE', '%' . $param->search . '%');
            });
        }

        if ($param->searchDate) {
            $subAgendas->whereHas('agenda', function ($query) use ($param) {
                $query->whereBetween('agenda_date', [$param->searchDate[0], $param->searchDate[1]]);
            });
        }

        if (!empty($param->hopesStatus)) {
            if ($param->hopesStatus === 'unsynced') {
                $subAgendas->whereNotNull('ppk')->where(function ($q) {
                    $q->where('hopes_sync_status', '!=', 'success')
                      ->orWhereNull('hopes_sync_status');
                });
            } else {
                $subAgendas->where('hopes_sync_status', $param->hopesStatus);
            }
        }

        return $subAgendas->orderBy('created_at', 'desc');
    }

    public static function getAgendasList($param, $branchScope = null)
    {
        $appConfig = AppConfig::first();

        $employeeIds = Employee::whereHas('position_now.position', function ($q) use ($param) {
            if (!empty($param->selectedPosition)) {
                $q->whereIn('id', $param->selectedPosition);
            }
        })
            ->whereHas('position_now.branch', function ($q) use ($param, $appConfig, $branchScope) {
                if (!empty($param->selectedBranch)) {
                    $q->whereIn('id', $param->selectedBranch);
                } elseif ($branchScope) {
                    $q->whereIn('id', is_array($branchScope) ? $branchScope : [$branchScope]);
                } else {
                    $q->whereIn('id', $appConfig->agenda_branch_rule);
                }
            })
            ->pluck('id')->toArray();

        $subAgendas = self::select('*')->with('latestComment')
            ->whereHas('agenda', function ($query) use ($employeeIds) {
                $query->whereIn('id_employee', $employeeIds);
            })
            ->with(['agenda' => function ($query) {
                $query->with(['employee' => function ($query) {
                    $query->with(['position_now' => function ($position_now) {
                        $position_now->with(['position' => function ($position) {
                            $position->with('department');
                        }])->with('branch');
                    }]);
                }]);
            }]);

        if ($param->search) {
            $subAgendas->where(function ($query) use ($param) {
                $query->where('title', 'LIKE', '%' . $param->search . '%')
                    ->orWhere('description', 'LIKE', '%' . $param->search . '%');
            });
        }

        if ($param->searchDate) {
            $subAgendas->whereHas('agenda', function ($query) use ($param) {
                $query->whereBetween('agenda_date', [$param->searchDate[0], $param->searchDate[1]]);
            });
        }

        if (!empty($param->hopesStatus)) {
            if ($param->hopesStatus === 'unsynced') {
                $subAgendas->whereNotNull('ppk')->where(function ($q) {
                    $q->where('hopes_sync_status', '!=', 'success')
                      ->orWhereNull('hopes_sync_status');
                });
            } else {
                $subAgendas->where('hopes_sync_status', $param->hopesStatus);
            }
        }

        return $subAgendas->orderBy('created_at', 'desc');
    }
}
