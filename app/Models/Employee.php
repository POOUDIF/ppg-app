<?php

namespace App\Models;

use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\AppConfig;
use Illuminate\Support\Facades\Artisan;

class Employee extends Model
{
    protected $connection = 'opis_db';
    protected $table = 'm_employees';
    protected $guarded = [];
    use SoftDeletes;

    protected $appends = ['fullname'];

    protected $casts = [
        'non_employee' => 'boolean',
    ];

    public function title()
    {
        return $this->belongsTo(Ref_Title::class, 'id_title', 'id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'id_branch', 'id')->select('id', 'branch_name');
    }

    public function user()
    {
        return $this->hasOne(User::class, 'id_employee', 'id');
    }

    public function supervisor()
    {
        return $this->hasOne(EmployeeLevel::class, 'id_employee', 'id')->select('id_employee', 'id_supervisor');
    }

    public function emplevel()
    {
        return $this->hasOne(EmployeeLevel::class, 'id_supervisor')->select('id_supervisor');
    }

    public function detail()
    {
        return $this->hasOne(DEmployee::class, 'id_employee');
    }

    public function position_now()
    {
        return $this->hasOne(Employee_History::class, 'id_employee', 'id')->select('id', 'id_employee', 'id_branch', 'id_position', 'year_started', 'year_finished', 'branch_scope')
            ->where(function ($q) {
                $q->where(function ($query) {
                    $query->where('year_started', '<=', Carbon::now()->toDateString())
                        ->where('year_finished', '>=', Carbon::now()->toDateString());
                })
                    ->orWhere(function ($query) {
                        $query->where('year_started', '<=', Carbon::now()->toDateString())
                            ->where('year_finished', null);
                    });
            });
    }

    public function latest_position()
    {
        return $this->hasOne(Employee_History::class, 'id_employee', 'id')->select('id', 'id_employee', 'id_branch', 'id_position', 'year_started', 'year_finished')->latest('id');
    }

    public function emp_history()
    {
        return $this->hasOne(Employee_History::class, 'id_employee', 'id');
    }

    public function position()
    {
        return $this->hasManyThrough(
            Ref_Position::class,
            Employee_History::class,
            'id_employee', // Foreign key on the environments table...
            'id', // Foreign key on the deployments table...
            'id', // Local key on the projects table...
            'id' // Local key on the environments table...
        );
    }

    public static function getEmployeeByIdFull($value)
    {
        return Self::where('id', $value)->with([
            'position_now' => function ($position_now) {
                $position_now->with(['position' => function ($position) {
                    $position->with('department');
                }])->with('branch');
            },
            'detail',
            'title',
            'branch'
        ])->firstOrFail();
    }

    public static function getEmployeeIdsByBranch($selectedBranch)
    {
        // dd($selectedBranch);
        $filtered =  Self::whereHas('position_now.branch', function ($query) use ($selectedBranch) {
            $query->whereIn('id', $selectedBranch);
        })->pluck('id')->toArray();

        // dd($filtered);
        return $filtered;
    }

    public static function getWithPositionNowById($submission)
    {
        $id_employee = $submission->id_employee;

        return Self::where('id', $id_employee)->with(['emp_history' => function ($emp_history) use ($submission) {
            return $emp_history->where('year_started', '<=', Carbon::parse($submission->created_at)->toDateString())->where('year_finished', '>=', Carbon::parse($submission->created_at)->toDateString())->orWhere('year_finished', null)->with(['position' => function ($position) {
                return $position->with('department');
            }])->with('branch');
        }])->first();
    }

    public static function getAllWithPositionNow()
    {
        return Self::select('firstname', 'lastname', 'id', 'nik')->with(['emp_history' => function ($emp_history) {
            return $emp_history
                ->where(function ($q) {
                    $q->where(function ($query) {
                        $query->where('year_started', '<=', Carbon::now()->toDateString())
                            ->where('year_finished', '>=', Carbon::now()->toDateString());
                    })
                        ->orWhere(function ($query) {
                            $query->where('year_started', '<=', Carbon::now()->toDateString())
                                ->where('year_finished', null);
                        });
                })
                ->with(['position' => function ($position) {
                    return $position->with('department');
                }])->with('branch');
        }])->get();
    }

    public static function getEmployeesBOD()
    {
        $db = \DB::connection('opis_db')->getDatabaseName();
        $position_now = DB::table(
            new Expression($db . '.emp_history')
        )
            ->select('*')
            ->where('year_started', '<=', Carbon::now()->toDateString())
            ->where('year_finished', '>=', Carbon::now()->toDateString())
            ->orWhereNull('year_finished');

        $bod = DB::table(new Expression($db . '.m_employees as a'))
            ->joinSub($position_now, 'b', function ($join) {
                $join->on('b.id_employee', '=', 'a.id');
            })
            ->join(
                new Expression($db . '.ref_positions as c'),
                'b.id_position',
                '=',
                'c.id'
            )

            ->join(
                new Expression($db . '.m_departments as d'),
                'c.id_department',
                '=',
                'd.id'
            )
            ->whereNull('a.terminated_at')
            ->where('c.position_name', 'like', '%DIRECTOR%')
            ->where('d.alias', 'BOD')
            ->select('a.id', 'a.nik', 'a.firstname', 'a.lastname', 'a.gender', 'b.id_branch', 'c.position_name', 'c.id_department', 'b.id_position')->get();

        return $bod;
    }

    public static function getEmployees($param, $status, $id_branch = null)
    {
        if (auth()->user()->roles == 'user') {
            $employee = Self::select('*')->with('branch')->with('title')->with(['emp_history' => function ($emp_history) {
                return $emp_history->where(function ($q) {
                    $q->where(function ($query) {
                        $query->where('year_started', '<=', Carbon::now()->toDateString())
                            ->where('year_finished', '>=', Carbon::now()->toDateString());
                    })
                        ->orWhere(function ($query) {
                            $query->where('year_started', '<=', Carbon::now()->toDateString())
                                ->where('year_finished', null);
                        });
                })->with(['position' => function ($position) {
                    return $position->with('department');
                }])->with('branch');
            }])->whereNull('terminated_at')->where('non_employee', false);

            if ($status == 'active') {
                $employee->whereNull('terminated_at');
            } else {
                $employee->whereNotNull('terminated_at');
            }

            if ($param->search) {
                $employee->where(function ($query) use ($param) {
                    $query->orWhere(DB::raw('CONCAT(firstname," ",lastname)'), 'LIKE', '%' . $param->search . '%');
                    $query->orWhere('firstname', 'LIKE', '%' . $param->search . '%');
                    $query->orWhere('lastname', 'LIKE', '%' . $param->search . '%');
                    $query->orWhere('nik', 'LIKE', '%' . $param->search . '%');
                });
            }
            /// Step 1: Get the list of subordinate employee IDs
            $subordinates = PositionLevel::getAncestorsDescendantsByIdEmployee(auth()->user()->id_employee)
                ->descendants;

            // Filter subordinates by the selected positions
            if (!empty($param->selectedPosition)) {
                $subordinates = $subordinates->filter(function ($item) use ($param) {
                    return in_array($item->id_position, $param->selectedPosition);
                });
            }

            // Extract the IDs of the filtered subordinates' employees
            $subordinateIds = $subordinates
                ->pluck('position.positions_now.*.employee.id')
                ->collapse()
                ->toArray();

            // Step 2: If a branch is selected, get the IDs of employees in that branch
            if (!empty($param->selectedBranchSpv)) {
                $branchEmployeeIds = self::getEmployeeIdsByBranch($param->selectedBranchSpv);
                // Intersect with subordinateIds to only keep those in the selected branch
                $subordinateIds = array_intersect($subordinateIds, $branchEmployeeIds);
                // dd($subordinateIds);
            }

            // $level = PositionLevel::getAncestorsDescendantsByIdEmployee(auth()->user()->id_employee);

            $employee->whereIn('id', $subordinateIds);
            $employee->with('emplevel');

            if ($param->sort) {
                return $employee->orderBy($param->sort, $param->sortdir);
            }

            return $employee->orderBy('created_at', 'desc');
        }

        //admin
        $db = \DB::connection('opis_db')->getDatabaseName();
        $position_now = DB::table(
            new Expression($db . '.emp_history as a')
        )
            ->select(DB::raw('a.id_employee, b.id as id_branch_now, b.branch_name as branch_now'))
            ->join(
                new Expression($db . '.m_branches as b'),
                'a.id_branch',
                '=',
                'b.id'
            )
            // ->where('a.year_started', '<', Carbon::now())
            // ->where('a.year_finished', '>', Carbon::now())
            // ->orWhereNull('a.year_finished');
            ->where(function ($query) {
                $query->where('year_started', '<=', Carbon::now()->toDateString())
                    ->where('year_finished', '>=', Carbon::now()->toDateString());
            })
            ->orWhere(function ($query) {
                $query->where('year_started', '<=', Carbon::now()->toDateString())
                    ->where('year_finished', null);
            });

        $employee = DB::table(DB::raw($db . '.m_employees a'))
            ->select(DB::raw('a.*, b.branch_now, b.id_branch_now, c.branch_name as branch_start, d.permanent_at, d.date_of_birth, d.no_ktp, d.no_npwp, d.no_bpjs, d.no_rek, d.no_kpj, d.ptkp_status'))
            ->leftJoinSub($position_now, 'b', function ($join) {
                $join->on('b.id_employee', '=', 'a.id');
            })
            ->join(
                new Expression($db . '.m_branches as c'),
                'a.id_branch',
                '=',
                'c.id'
            )->leftJoin(
                'd_employee as d',
                'a.id',
                '=',
                'd.id_employee'
            )
            ->where('a.non_employee', false);

        $search = $param->search;

        if ($status == 'active') {
            $employee->whereNull('a.terminated_at');
        } else {
            $employee->whereNotNull('a.terminated_at');
        }

        if ($search) {
            $employee->where(function ($query) use ($search) {
                $query->orWhere(DB::raw('CONCAT(a.firstname," ",a.lastname)'), 'LIKE', '%' . $search . '%');
                $query->orWhere('a.firstname', 'LIKE', '%' . $search . '%');
                $query->orWhere('a.lastname', 'LIKE', '%' . $search . '%');
                $query->orWhere('a.nik', 'LIKE', '%' . $search . '%');
            });
        }

        if ($id_branch) {
            $employee->where('b.id_branch_now', $id_branch);
        }

        if ($param->checkedBranch) {
            $employee->where('b.id_branch_now', $param->checkedBranch);
        }

        if ($param->sort) {
            return $employee->orderBy('a.' . $param->sort, $param->sortdir);
        }

        return $employee->orderBy('a.id', 'desc');
    }

    public static function getEmployeeChart(String $year, $dataEmployee = null)
    {
        // ref months
        $months = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];

        $countBeforeYear = Self::where('hired_at', '<', new Carbon("first day of january $year"))->whereNull('terminated_at')->where('non_employee', false);
        $useractives = Self::select(
            DB::raw("(COUNT(*)) as count"),
            DB::raw("MONTH(hired_at) as month"),
        )
            ->whereYear('hired_at', $year)
            ->whereNull('terminated_at')
            ->where('non_employee', false)
            ->groupBy('month')
            ->orderBy('hired_at', 'ASC');

        $userterminated = Self::select(
            DB::raw("(COUNT(*)) as count"),
            DB::raw("MONTH(terminated_at) as month"),
        )
            ->whereYear('terminated_at', $year)
            ->where('non_employee', false)
            ->groupBy('month')
            ->orderBy(
                'terminated_at',
                'ASC'
            );

        if ($dataEmployee) {
            // $countBeforeYear->whereHas('position_now', fn ($q) => $q->where('id_branch', $id_branch));
            // $useractives->whereHas('position_now', fn ($q) => $q->where('id_branch', $id_branch));
            // $userterminated->whereHas('position_now', fn ($q) => $q->where('id_branch', $id_branch));
            $countBeforeYear->whereIn('id', $dataEmployee->pluck('id'));
            $useractives->whereIn('id', $dataEmployee->pluck('id'));
            $userterminated->whereIn('id', $dataEmployee->pluck('id'));
        }

        $lastActive = 0;
        $lastTerminate = 0;
        $activeArray = [];
        $newArray = [];
        $terminatedArray = [];
        foreach ($months as $key => $month) {
            $datemonth = Carbon::create($year, $month);
            if (Carbon::now()->diffInMonths($datemonth, false) < 0) {
                $activeUserCount = $useractives->get()->reduce(function ($accumulator, $item) use ($month) {
                    if ($item->month == $month) {
                        $accumulator += $item->count;
                    }
                    return $accumulator;
                });
                $terminatedUserCount = $userterminated->get()->reduce(function ($accumulator, $item) use ($month) {
                    if ($item->month == $month) {
                        $accumulator += $item->count;
                    }
                    return $accumulator;
                });
                $lastActive += $activeUserCount;
                $lastTerminate += $terminatedUserCount;
                if ($month == 1) {
                    // dd($countBeforeYear->count(), $terminatedUserCount, $lastActive);
                }
                $activeArray[$key] = ($countBeforeYear->count() + $lastActive) - $lastTerminate;
                $newArray[$key] = $activeUserCount ?: 0;
                $terminatedArray[$key] = $terminatedUserCount ?: 0;
            }
        }
        return array('active' => $activeArray, 'new' => $newArray, 'terminated' => $terminatedArray);
    }

    public static function getEmployeeByDepartment(String $year, $id_branch = null)
    {
        $db = \DB::connection('opis_db')->getDatabaseName();
        $position_now = DB::table(
            new Expression($db . '.emp_history')
        )
            ->select('*')

            ->where(function ($q) use ($year) {
                $q->where(function ($query) use ($year) {
                    $query->whereYear('year_started', '<=', $year)
                        ->whereYear('year_finished', '>=', $year);
                })
                    ->orWhere(function ($query) use ($year) {
                        $query->whereYear('year_started', '<=', $year)
                            ->where('year_finished', null);
                    });
            });

        if ($id_branch) $position_now->where('id_branch', $id_branch);

        $employees = DB::table(new Expression($db . '.m_employees as a'))
            ->joinSub($position_now, 'b', function ($join) {
                $join->on('b.id_employee', '=', 'a.id');
            })
            ->join(
                new Expression($db . '.ref_positions as c'),
                'b.id_position',
                '=',
                'c.id'
            )

            ->join(
                new Expression($db . '.m_departments as d'),
                'c.id_department',
                '=',
                'd.id'
            )
            ->where('a.non_employee', false)
            ->where(fn($query) => $query->whereNull('a.terminated_at')->orWhereYear('a.terminated_at', '>=', $year))
            ->selectRaw("d.department_name, count(a.id) as total_employee")->groupBy('d.department_name');

        // if ($id_branch) $employees->where('a.id_branch', $id_branch);
        return $employees->get();
    }

    public static function getSubordinateBranchAndPositionDetails($id_employee)
    {
        // Get the list of subordinate employee IDs
        $subordinates = PositionLevel::getAncestorsDescendantsByIdEmployee($id_employee)
            ->descendants
            ->pluck('position.positions_now.*.employee.id')
            ->collapse()
            ->toArray();

        // Add the current employee ID to the list of subordinates
        $subordinates[] = $id_employee;

        // Fetch the branch and position details for the subordinate employees
        return self::select('id')
            ->whereIn('id', $subordinates)
            ->with(['position_now' => function ($query) {
                $query->select('id_employee', 'id_branch', 'id_position')
                    ->with(['branch' => function ($branchQuery) {
                        $branchQuery->select('id', 'branch_name');
                    }])
                    ->with(['position' => function ($positionQuery) {
                        $positionQuery->select('id', 'position_name');
                    }]);
            }])
            ->get()
            ->map(function ($employee) {
                return [
                    'id_branch' => $employee->position_now->id_branch,
                    'branch_name' => $employee->position_now->branch->branch_name,
                    'id_position' => $employee->position_now->id_position,
                    'position_name' => $employee->position_now->position->position_name,
                ];
            });
    }


    public function getFullnameAttribute()
    {
        return "{$this->firstname} {$this->lastname}";
    }

    public function getFirstnameAttribute($value)
    {
        return ucwords(strtolower($value));
    }

    public function getLastnameAttribute($value)
    {
        return ucwords(strtolower($value));
    }

    // public function getCanAttribute()
    // {
    //     return [
    //         'view' => auth()->user()->can('view', $this),
    //         'update' => auth()->user()->can('update', $this),
    //         'delete' => auth()->user()->can('delete', $this)
    //     ];
    // }

    protected static function booted()
    {
        static::created(function ($employee) {
            // $annual_period = RefAnnualPeriod::where('start_date', '<', Carbon::now()->isoFormat('YYYY-MM-DD'))
            //     ->where('expired_date', '>', Carbon::now()->isoFormat('YYYY-MM-DD'))->first();

            $dEmployeeLeaveQuota = [
                // 'id_ref_annual_period'  => $annual_period->id,
                'id_employee'           => $employee->id,
                'quota'                 => 0,
                'bl_quota'              => 0,
                'start_date'            => $employee->hired_at,
                'expired_date'         => Carbon::parse($employee->hired_at)->addYear()->subDay(),
            ];

            DEmployeeLeaveQuota::create($dEmployeeLeaveQuota);
            $appConfig = AppConfig::first();
            for ($i = 1; $i <= $appConfig->limit_device; $i++) {
                $token = [
                    'id_employee'   => $employee->id,
                    'token'         => Str::random(12),
                    'created_at'    => Carbon::now(),
                    'updated_at'    => Carbon::now(),
                ];
                EmployeeDevice::create($token);
            }

            // call command attendance record
            Artisan::call('attendance:record', [
                '--id-employee' => [$employee->id]
            ]);
        });
    }
}
