<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PositionLevel extends Model
{
    protected $connection = 'mysql';
    protected $table = 'position_level';
    protected $guarded = [];
    use \Staudenmeir\LaravelAdjacencyList\Eloquent\HasRecursiveRelationships;

    public function getLocalKeyName()
    {
        return 'id_position';
    }

    public function getParentKeyName()
    {
        return 'id_supervisor';
    }

    public function getDepthName()
    {
        return 'depth';
    }

    public static function getTree()
    {
        return self::with(['position' => fn ($position) => $position->with(['positions_now' => fn ($position_now) => $position_now->with('branch')->with(['employee' => fn ($employee) => $employee->select('id', 'firstname', 'lastname', 'nik')])])])->tree()->get()->toTree();
    }

    public static function getEmployeeHistory($id_employee)
    {
        $employee_History = Employee_History::position_now()
            ->where('id_employee', $id_employee)
            ->with('branch')
            ->first();
        $employeeBranch = ($employee_History) ? $employee_History->branch : null;
        return [
            'employee_history' => $employee_History,
            'employee_branch' => $employeeBranch,
        ];
    }

    public static function getAncestorsDescendantsByIdEmployee($id_employee)
    {
        $getEmployeeHistory = self::getEmployeeHistory($id_employee);

        return self::with([
            'position' => fn ($position) => $position
                ->with(
                    ['position_now' => fn ($position_now) => $position_now->with('branch')->with(
                        ['employee' => fn ($employee) => $employee->select('id', 'firstname', 'lastname', 'nik')]
                    )]
                )
                ->with(
                    ['positions_now' => function ($positions_now) use ($id_employee, $getEmployeeHistory) {
                        $positions_now->whereHas('employee', fn ($employee) => $employee->where('id_employee', '!=', $id_employee)->where('nik', '!=', '')->whereNull('terminated_at'))->with('branch')->with(
                            ['employee' => fn ($employee) => $employee->select('id', 'firstname', 'lastname', 'nik')]
                        );
                        if ($getEmployeeHistory['employee_branch'] && !$getEmployeeHistory['employee_branch']->is_head) {
                            $positions_now->where('id_branch', $getEmployeeHistory['employee_branch']->id);
                        }
                    }]
                )
        ])
            ->where('id_position', ($getEmployeeHistory['employee_history']) ? $getEmployeeHistory['employee_history']->id_position : null)
            ->with(
                ['ancestors' => fn ($ancestors) => $ancestors->with(
                    ['position' => fn ($position) => $position->with(
                        [
                            'positions_now' => function ($position_now) use ($getEmployeeHistory) {
                                $position_now->with('branch')
                                    ->with(['employee' => fn ($employee) => $employee->select('id', 'firstname', 'lastname', 'nik', 'email')->with('user')])
                                    ->whereHas('employee', fn ($employee) => $employee->whereNull('terminated_at'))
                                    ->where(
                                        fn ($query) =>
                                        $query
                                            ->whereJsonContains('branch_scope', $getEmployeeHistory['employee_branch']->id)
                                            ->orWhereHas('branch', fn ($branch) => $branch->where('is_head', true)->orWhere('id', $getEmployeeHistory['employee_branch']->id))
                                    );
                            }
                        ]
                    )]
                )]

            )
            ->with(
                ['descendants' => fn ($descendants) => $descendants->with(
                    ['position' => fn ($position) => $position->with(
                        ['positions_now' => function ($positions_now) use ($getEmployeeHistory) {
                            $positions_now->whereHas('employee', fn ($employee) => $employee->where('nik', '!=', '')->whereNull('terminated_at'))->with('branch')->with(
                                ['employee' => fn ($employee) => $employee->select('id', 'firstname', 'lastname', 'nik', 'email')->with('user')]
                            );
                            if ($getEmployeeHistory['employee_history']->branch_scope) {
                                $positions_now->whereIn('id_branch', $getEmployeeHistory['employee_history']->branch_scope);
                            }
                            if ($getEmployeeHistory['employee_branch'] && !$getEmployeeHistory['employee_branch']->is_head) {
                                $positions_now->where('id_branch', $getEmployeeHistory['employee_branch']->id);
                            }
                        }]
                    )]
                )]

            )
            ->with(
                ['siblings' => fn ($descendants) => $descendants->with(
                    ['position' => fn ($position) => $position->with(
                        ['positions_now' => function ($positions_now) use ($getEmployeeHistory) {
                            $positions_now->whereHas('employee', fn ($employee) => $employee->where('nik', '!=', '')->whereNull('terminated_at'))->with('branch')->with(
                                ['employee' => fn ($employee) => $employee->select('id', 'firstname', 'lastname', 'nik')]
                            );
                            if ($getEmployeeHistory['employee_branch'] && !$getEmployeeHistory['employee_branch']->is_head) {
                                $positions_now->where('id_branch', $getEmployeeHistory['employee_branch']->id);
                            }
                        }]
                    )]
                )]

            )
            // ->whereHas(
            //     'ancestors',
            //     fn ($ancestors) => $ancestors->whereIn(
            //         'id_position',
            //         Ref_Position::whereHas(
            //             'emp_history',
            //             fn ($pn) => $pn->where('year_started', '<', \Carbon\Carbon::now())
            //                 ->where('year_finished', '>', \Carbon\Carbon::now())
            //                 ->orWhere('year_finished', null)
            //         )->get()->pluck('id')
            //     )
            // )
            ->first();
    }

    public static function getParent($id_employee)
    {
        $getEmployeeHistory = self::getEmployeeHistory($id_employee);

        return self::whereIn('id_position', Ref_Position::whereHas(
            'emp_history',
            fn ($pn) => $pn->where(function ($q) {
                $q->where(function ($query) {
                    $query->where('year_started', '<=', Carbon::now()->toDateString())
                        ->where('year_finished', '>=', Carbon::now()->toDateString());
                })
                    ->orWhere(function ($query) {
                        $query->where('year_started', '<=', Carbon::now()->toDateString())
                            ->where('year_finished', null);
                    });
            })
                ->where('id_employee', $id_employee)
        )->get()->pluck('id'))
            ->with(
                ['parent' => fn ($parent) => $parent->with(
                    ['position' => fn ($position) => $position->with(
                        [
                            'positions_now' => function ($position_now) use ($getEmployeeHistory) {
                                $position_now->with('branch')->with('position')
                                    ->with(['employee' => fn ($employee) => $employee->select('id', 'firstname', 'lastname', 'nik')])
                                    ->whereHas('employee', fn ($employee) => $employee->whereNull('terminated_at'))
                                    ->where(
                                        fn ($query) =>
                                        $query
                                            ->whereJsonContains('branch_scope', $getEmployeeHistory['employee_branch']->id)
                                            ->orWhereHas('branch', fn ($branch) => $branch->where('is_head', true)->orWhere('id', $getEmployeeHistory['employee_branch']->id))
                                    );
                            }
                        ]
                    )]
                )]

            )
            ->first();
    }

    public static function getAncestors($id_employee)
    {
        $getEmployeeHistory = self::getEmployeeHistory($id_employee);

        return self::whereIn('id_position', Ref_Position::whereHas(
            'emp_history',
            fn ($pn) => $pn->where(function ($q) {
                $q->where(function ($query) {
                    $query->where('year_started', '<=', Carbon::now()->toDateString())
                        ->where('year_finished', '>=', Carbon::now()->toDateString());
                })
                    ->orWhere(function ($query) {
                        $query->where('year_started', '<=', Carbon::now()->toDateString())
                            ->where('year_finished', null);
                    });
            })
                ->where('id_employee', $id_employee)
        )->get()->pluck('id'))
            ->with(
                ['ancestors' => fn ($parent) => $parent->with(
                    ['position' => fn ($position) => $position->with(
                        [
                            'positions_now' => function ($position_now) use ($getEmployeeHistory) {
                                $position_now->with('branch')->with('position')
                                    ->with(['employee' => fn ($employee) => $employee->select('id', 'firstname', 'lastname', 'nik')])
                                    ->whereHas('employee', fn ($employee) => $employee->whereNull('terminated_at'))
                                    ->where(
                                        fn ($query) =>
                                        $query
                                            ->whereJsonContains('branch_scope', $getEmployeeHistory['employee_branch']->id)
                                            ->orWhereHas('branch', fn ($branch) => $branch->where('is_head', true)->orWhere('id', $getEmployeeHistory['employee_branch']->id))
                                    );
                            }
                        ]
                    )]
                )]

            )
            ->first();
    }

    public static function getChildrens($id_employee)
    {
        $getEmployeeHistory = self::getEmployeeHistory($id_employee);
        return self::whereIn('id_position', Ref_Position::whereHas(
            'emp_history',
            // fn ($pn) => $pn->where('year_started', '<', \Carbon\Carbon::now())
            //     ->where('year_finished', '>', \Carbon\Carbon::now())
            //     ->orWhere('year_finished', null)
            //     ->where('id_employee', $id_employee)
            fn ($pn) => $pn->where(function ($q) {
                $q->where(function ($query) {
                    $query->where('year_started', '<=', Carbon::now()->toDateString())
                        ->where('year_finished', '>=', Carbon::now()->toDateString());
                })
                    ->orWhere(function ($query) {
                        $query->where('year_started', '<=', Carbon::now()->toDateString())
                            ->where('year_finished', null);
                    });
            })
                ->where('id_employee', $id_employee)
        )->get()->pluck('id'))
            ->with(
                ['descendants' => fn ($children) => $children->with(
                    ['position' => fn ($position) => $position->with(
                        ['positions_now' => function ($positions_now) use ($getEmployeeHistory) {
                            $positions_now->whereHas('employee', fn ($employee) => $employee->whereNull('terminated_at'))->with('branch')->with(
                                ['employee' => fn ($employee) => $employee->select('id', 'firstname', 'lastname', 'nik')]
                            );
                            $employeeHistory = $getEmployeeHistory['employee_history'];
                            $branchScope = $employeeHistory ? $employeeHistory->branch_scope : null;
                            $employeeBranch = $getEmployeeHistory['employee_branch'];
                            if ($branchScope) {
                                $positions_now->whereIn('id_branch', $branchScope);
                            } elseif ($employeeBranch && !$employeeBranch->is_head) {
                                $positions_now->where('id_branch', $employeeBranch->id);
                            }
                        }]
                    )]
                )]

            )
            ->first();
    }

    public function position()
    {
        return $this->belongsTo(Ref_Position::class, 'id_position', 'id');
    }

    protected static function booted()
    {
        static::deleted(function ($positionLevel) {
            self::where('id_supervisor', $positionLevel->id_position)->update([
                'id_supervisor' => null,
            ]);
        });
    }
}
