<?php

namespace App\Models;

use App\AppConfig;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TEmployeeSubmission extends Model
{
    protected $guarded = [];
    protected $with = ['dleave', 'dpermit', 'dovertime'];

    public function dleave()
    {
        return $this->hasOne(DLeave::class, 'id_submission');
    }

    public function dpermit()
    {
        return $this->hasOne(DPermit::class, 'id_submission');
    }

    public function dblockleavepermit()
    {
        return $this->hasOne(DBlockLeavePermit::class, 'id_submission');
    }

    public function dovertime()
    {
        return $this->hasOne(DOvertime::class, 'id_submission');
    }

    public function approvers()
    {
        return $this->hasMany(DSubmissionApproval::class, 'id_submission');
    }

    public function approver()
    {
        return $this->hasOne(DSubmissionApproval::class, 'id_submission');
    }

    public function attachment()
    {
        return $this->hasMany(DSubmissionAttachment::class, 'id_submission');
    }

    public function proposeemployee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    public function attendances()
    {
        return $this->hasMany(DEmployeeAttendance::class, 'id_submission');
    }

    // public function leave_type()
    // {
    //     return $this->hasOneThrough(
    //         RefAnnualPeriod::class,
    //         DLeave::class,
    //         'id_submission',
    //         'id',
    //         'id',
    //         'id_leave_type',
    //     );
    // }

    public function permit_type()
    {
        return $this->hasOneThrough(
            RefPermitType::class,
            DPermit::class,
            'id_submission',
            'id',
            'id',
            'id_permit_type',
        );
    }

    public function overtime_type()
    {
        return $this->hasOneThrough(
            RefOvertimeType::class,
            DOvertime::class,
            'id_submission',
            'id',
            'id',
            'id_overtime_type',
        );
    }

    public static function getSubmissionDetail($id_submission_type, $param, $status, $id_employee = null)
    {
        $employee_submission = Self::select('*')->where('id_submission_type', $id_submission_type)->where('status', $status)
            ->with(['dleave' => function ($dleave) {
                return $dleave->with('ref_leave_type')->with('emp_leave_quota');
            }])
            ->with('attachment')
            ->whereHas('dleave', function (Builder $query) use ($param) {
                if ($param->search) {
                    $query->where('code', 'LIKE', '%' . $param->search . '%');
                }
                // if ($param->sort) {
                //     $query->orderBy($param->sort, $param->sortdir);
                // }
            });
        // ->with(['leave_type' => function ($leave_type) {
        //     return $leave_type->select('name');
        // }]);

        if ($id_employee) {
            $employee_submission->where('id_employee', $id_employee);
        }

        // if ($param->search) {
        //     $employee_submission->where('name', 'LIKE', '%' . $param->search . '%');
        //     $employee_submission->orWhere('alias', 'LIKE', '%' . $param->search . '%');
        // }
        if ($param->sort) {
            return $employee_submission->orderBy($param->sort, $param->sortdir);
        }

        return $employee_submission->orderBy('created_at', 'desc');
    }

    public static function getSubmissionDate($id_submission_type, $submission_type, $id_employee)
    {
        $submission_date = DB::table('t_employee_submissions')
            ->join($submission_type, 't_employee_submissions.id', '=', $submission_type . '.id_submission')
            ->whereNotIn('t_employee_submissions.status', ['edit', 'reject'])
            ->where('t_employee_submissions.id_employee', $id_employee)
            ->where('t_employee_submissions.id_submission_type', $id_submission_type)
            ->where(function ($query) use ($submission_type) {
                $query->where($submission_type . '.from', '>', Carbon::now()->isoFormat('YYYY-MM-DD'))
                    ->OrWhere($submission_type . '.until', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));
            })
            ->select($submission_type . '.from', $submission_type . '.until');

        return $submission_date;
    }

    public static function getLeaveList($id_submission_type, $param, $status, $start_date = null, $end_date = null)
    {
        $db = \DB::connection('opis_db')->getDatabaseName();
        $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
            ->select(DB::raw('a.id, a.firstname, a.lastname, b.year_started, b.year_finished, c.id as id_branch, c.branch_name'))
            ->join(DB::raw($db . '.emp_history as b'), 'a.id', '=', 'b.id_employee')
            ->join(DB::raw($db . '.m_branches as c'), 'c.id', '=', 'b.id_branch');

        $leave_detail = DB::table(DB::raw('d_leaves a'))
            ->select(DB::raw('a.*, b.name as leave_type'))
            ->join(DB::raw('ref_leave_types as b'), 'b.id', '=', 'a.id_ref_leave_type');

        $leave =  DB::table(DB::raw('t_employee_submissions a'))
            ->selectRaw('a.*, e.* , d.firstname, d.lastname, d.id_branch, d.branch_name')
            ->joinSub($proposeEmployee, 'd', function ($join) {
                $join->on('a.id_employee', '=', 'd.id')
                    ->whereRaw('d.year_started <= DATE(a.created_at)')
                    ->where(function ($sub) {
                        $sub->whereRaw('d.year_finished >= DATE(a.created_at)')
                            ->orWhere('d.year_finished', null);
                    });
            })
            ->joinSub($leave_detail, 'e', function ($join) {
                $join->on('a.id', '=', 'e.id_submission');
            })
            ->where('a.id_submission_type', '=', $id_submission_type)
            ->where('a.status', '=', $status);

        if ($start_date) {
            $leave->whereBetween('e.from', [$start_date->toDateString(), $end_date->toDateString()]);
        }
        $search = $param->search;
        if ($search) {
            $leave->where(function ($query) use ($search) {
                $query->where('e.code', 'LIKE', '%' . $search . '%');
                $query->orWhere('d.firstname', 'LIKE', '%' . $search . '%');
                $query->orWhere('d.lastname', 'LIKE', '%' . $search . '%');
            });
        }


        if ($param->checkedBranch) {
            $leave->where('d.id_branch', $param->checkedBranch);
        }
        if ($param->sort) {
            return $leave->orderBy('e.' . $param->sort, $param->sortdir);
        }
        return $leave;
    }

    public static function getOvertimeList($id_submission_type, $param, $status)
    {
        $db = \DB::connection('opis_db')->getDatabaseName();
        $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
            ->select(DB::raw('a.id, a.firstname, a.lastname, b.year_started, b.year_finished, c.id as id_branch, c.branch_name'))
            ->join(DB::raw($db . '.emp_history as b'), 'a.id', '=', 'b.id_employee')
            ->join(DB::raw($db . '.m_branches as c'), 'c.id', '=', 'b.id_branch');

        $ovt_detail = DB::table(DB::raw('d_overtimes a'))
            ->select(DB::raw('a.*, b.name as overtime_type'))
            ->join(DB::raw('ref_overtime_types as b'), 'b.id', '=', 'a.id_overtime_type');

        $overtime =  DB::table(DB::raw('t_employee_submissions a'))
            ->selectRaw('a.*, e.* , d.firstname, d.lastname, d.id_branch, d.branch_name')
            ->joinSub($proposeEmployee, 'd', function ($join) {
                $join->on('a.id_employee', '=', 'd.id')
                    ->whereRaw('d.year_started <= DATE(a.created_at)')
                    ->where(function ($sub) {
                        $sub->whereRaw('d.year_finished >= DATE(a.created_at)')
                            ->orWhere('d.year_finished', null);
                    });
            })
            ->joinSub($ovt_detail, 'e', function ($join) {
                $join->on('a.id', '=', 'e.id_submission');
            })
            ->where('a.id_submission_type', '=', $id_submission_type)
            ->where('a.status', '=', $status);

        $search = $param->search;
        if ($search) {
            $overtime->where(function ($query) use ($search) {
                $query->where('e.code', 'LIKE', '%' . $search . '%');
                $query->orWhere('d.firstname', 'LIKE', '%' . $search . '%');
                $query->orWhere('d.lastname', 'LIKE', '%' . $search . '%');
            });
        }

        if ($param->checkedBranch) {
            $overtime->where('d.id_branch', $param->checkedBranch);
        }

        if ($param->sort) {
            return $overtime->orderBy('e.' . $param->sort, $param->sortdir);
        }
        return $overtime;
    }

    public static function getPermitList($id_submission_type, $param, $start_date, $end_date)
    {
        $db = \DB::connection('opis_db')->getDatabaseName();
        $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
            ->select(DB::raw('a.id, a.firstname, a.lastname, b.year_started, b.year_finished, c.id as id_branch, c.branch_name, d.id_department, e.department_name, b.id_position'))
            ->join(DB::raw($db . '.emp_history as b'), 'a.id', '=', 'b.id_employee')
            ->join(DB::raw($db . '.m_branches as c'), 'c.id', '=', 'b.id_branch')
            ->join(DB::raw($db . '.ref_positions as d'), 'd.id', '=', 'b.id_position')
            ->join(DB::raw($db . '.m_departments as e'), 'd.id_department', '=', 'e.id');

        $permit_detail = DB::table(DB::raw('d_permits a'))
            ->select(DB::raw('a.*, b.name as permit_type'))
            ->join(DB::raw('ref_permit_type as b'), 'b.id', '=', 'a.id_permit_type');

        $permit = DB::table(DB::raw('t_employee_submissions a'))
            ->selectRaw('a.*, e.*, d.firstname, d.lastname, d.id_branch, d.branch_name, d.department_name, d.id_department, g.id as id_attachment, g.real_name, g.name as attach_name,d.id_position')
            // ->selectRaw('a.*, b.status as status_approver, b.msg, e.*, d.firstname, d.lastname, d.id_branch, d.branch_name, d.department_name, d.id_department, f.firstname as fname_approver, f.lastname as lname_approver, g.id as id_attachment, g.real_name, g.name as attach_name')
            ->joinSub($proposeEmployee, 'd', function ($join) {
                $join->on('a.id_employee', '=', 'd.id')
                    ->whereRaw('d.year_started <= DATE(a.created_at)')
                    ->where(function ($sub) {
                        $sub->whereRaw('d.year_finished >= DATE(a.created_at)')
                            ->orWhere('d.year_finished', null);
                    });
            })
            ->joinSub($permit_detail, 'e', function ($join) {
                $join->on('a.id', '=', 'e.id_submission');
            })
            // ->join(DB::raw('d_submission_approvals as b'), 'b.id_submission', '=', 'a.id')
            // ->joinSub($proposeEmployee, 'f', function ($join) {
            //     $join->on('b.id_employee', '=', 'f.id')
            //         ->whereRaw('f.year_started < a.created_at')
            //         ->where(function ($sub) {
            //             $sub->whereRaw('f.year_finished > a.created_at')
            //                 ->orWhere('f.year_finished', null);
            //         });
            // })
            ->leftJoin(DB::raw('d_submission_attachments as g'), 'g.id_submission', '=', 'a.id')
            ->where('a.id_submission_type', '=', $id_submission_type)
            ->whereIn('e.hrd_status', ['submit', 'approve'])
            ->orderByRaw("FIELD(e.hrd_status,'submit','revisi','approve')");

        if ($start_date) {
            $permit->whereBetween('e.from', [$start_date->toDateString(), $end_date->toDateString()]);
        }
        $search = $param->search;
        if ($search) {
            $permit->where(function ($query) use ($search) {
                $query->where('e.code', 'LIKE', '%' . $search . '%');
                $query->orwhere('d.firstname', 'LIKE', '%' . $search . '%');
                $query->orWhere('d.lastname', 'LIKE', '%' . $search . '%');
            });
        }


        if ($param->checkedBranch) {
            $permit->where('d.id_branch', $param->checkedBranch);
        }

        if ($param->sort) {
            return $permit->orderBy('e.' . $param->sort, $param->sortdir);
        }
        return $permit;
    }

    public static function getPermitListCount($id_submission_type)
    {
        $permit_detail = DB::table(DB::raw('d_permits a'))
            ->select(DB::raw('a.*, b.name as permit_type'))
            ->join(DB::raw('ref_permit_type as b'), 'b.id', '=', 'a.id_permit_type');

        $permit = DB::table(DB::raw('t_employee_submissions a'))
            ->joinSub($permit_detail, 'b', function ($join) {
                $join->on('a.id', '=', 'b.id_submission');
            })
            ->where('a.id_submission_type', '=', $id_submission_type)
            ->where('b.hrd_status', '=', 'submit');

        return $permit;
    }

    public static function getSubmissionPermitDetail($id_submission_type, $param, $status = null, $id_employee = null)
    {
        $employee_submission = Self::select('*')->where('id_submission_type', $id_submission_type)
            ->with('dpermit')
            ->with('attachment')
            ->whereHas('dpermit', function (Builder $query) use ($param) {
                if ($param->search) {
                    $query->where('code', 'LIKE', '%' . $param->search . '%');
                }
                if ($param->permit_type) {
                    if (is_array($param->permit_type)) {
                        $query->whereIn('id_permit_type', $param->permit_type);
                    } else {
                        $query->where('id_permit_type', $param->permit_type);
                    }
                }
            })
            ->with(['permit_type' => function ($permit_type) {
                return $permit_type->select('name');
            }]);

        if ($param->permit_status) {
            if (is_array($param->permit_status)) {
                $employee_submission->whereIn('status', $param->permit_status);
            } else {
                $employee_submission->where('status', $param->permit_status);
            }
        } else {
            if (is_array($status)) {
                $employee_submission->whereIn('status', $status);
            } else {
                $employee_submission->where('status', $status);
            }
        }

        if ($id_employee) {
            $employee_submission->where('id_employee', $id_employee);
        }

        if ($param->sort) {
            return $employee_submission->orderBy($param->sort, $param->sortdir);
        }

        return $employee_submission->orderBy('created_at', 'desc');
    }

    public static function getLeavePreview($id_submission)
    {
        $submission = Self::find($id_submission);
        return Self::with(['approvers' => function ($approver) use ($submission) {
            return $approver->with(['employee' => function ($employee) use ($submission) {
                return $employee->select('id', 'firstname', 'lastname')->with(['emp_history' => function ($position_now) use ($submission) {
                    return $position_now->with(['position' => function ($position) {
                        return $position->with('department');
                    }])->with('branch')
                        ->where('year_started', '<=', Carbon::parse($submission->created_at)->toDateString())
                        ->where(function ($sub) use ($submission) {
                            $sub->where('year_finished', '>=', Carbon::parse($submission->created_at)->toDateString())
                                ->orWhere('year_finished', null);
                        });
                }])
                    ->with(['user' => function ($user) {
                        return $user->with('config');
                    }]);
            }])->orderBy('idx', 'asc');
        }])
            ->with(['dleave' => function ($leave) {
                $leave->with(['handoverEmp' => function ($handover) {
                    return $handover->select('id', 'firstname', 'lastname');
                }])
                    ->with('ref_leave_type')->with('emp_leave_quota');
            }])
            ->with('attachment')
            // ->with(['leave_type' => function ($leave_type) {
            //     return $leave_type->select('name');
            // }])
            ->where('id', $id_submission)->first();
    }

    public static function getPermitPreview($id_submission)
    {
        $submission = Self::find($id_submission);
        return Self::with(['approvers' => function ($approver) use ($submission) {
            return $approver->with(['employee' => function ($employee) use ($submission) {
                return $employee->select('id', 'firstname', 'lastname')->with(['emp_history' => function ($position_now) use ($submission) {
                    return $position_now->with(['position' => function ($position) {
                        return $position->with('department');
                    }])->with('branch')
                        ->where('year_started', '<=', Carbon::parse($submission->created_at)->toDateString())
                        ->where(function ($sub) use ($submission) {
                            $sub->where('year_finished', '>=', Carbon::parse($submission->created_at)->toDateString())
                                ->orWhere('year_finished', null);
                        });
                }])->with(['user' => function ($user) {
                    return $user->with('config');
                }]);
            }])->orderBy('idx', 'asc');
        }])
            ->with('dpermit')
            ->with('attachment')
            ->with('proposeemployee')
            ->with('permit_type')->where('id', $id_submission)->first();
    }

    public static function getOvertimePreview($id_submission)
    {
        $submission = Self::find($id_submission);
        return Self::with(['approvers' => function ($approver) use ($submission) {
            return $approver->with(['employee' => function ($employee) use ($submission) {
                return $employee->select('id', 'firstname', 'lastname')->with(['emp_history' => function ($position_now) use ($submission) {
                    return $position_now->with(['position' => function ($position) {
                        return $position->with('department');
                    }])->with('branch')
                        ->where('year_started', '<=', Carbon::parse($submission->created_at)->toDateString())
                        ->where(function ($sub) use ($submission) {
                            $sub->where('year_finished', '>=', Carbon::parse($submission->created_at)->toDateString())
                                ->orWhere('year_finished', null);
                        });
                }])->with(['user' => function ($user) {
                    return $user->with('config');
                }]);
            }])->orderBy('idx', 'asc');
        }])
            ->with(['dovertime' => function ($dovertime) {
                $dovertime->with('members');
            }])
            ->with('attachment')
            ->with('proposeemployee')
            ->with('overtime_type')->where('id', $id_submission)->first();
    }

    public static function getLeaveWithLastApprover($id_submission_type, $id_employee, $status, $param = null)
    {
        $db = \DB::connection('opis_db')->getDatabaseName();
        if ($status == 'approve') {

            $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
                ->select(DB::raw('a.id, a.firstname, a.lastname, b.year_started, b.year_finished, c.id as id_branch, c.branch_name'))
                ->join(DB::raw($db . '.emp_history as b'), 'a.id', '=', 'b.id_employee')
                ->join(DB::raw($db . '.m_branches as c'), 'c.id', '=', 'b.id_branch');

            $dleave = DB::table(DB::raw('d_leaves a'))
                ->select(DB::raw('a.*, b.name type_name'))
                ->join(DB::raw('ref_leave_types as b'), 'b.id', '=', 'a.id_ref_leave_type');


            $leave =  DB::table(DB::raw('t_employee_submissions a'))
                ->selectRaw('a.*, e.code, e.status_bl, e.type_name, c.id id_approver, c.status status_approver, d.firstname, d.lastname, d.id_branch, d.branch_name, d.year_started, d.year_finished')
                ->joinSub($proposeEmployee, 'd', function ($join) {
                    $join->on('a.id_employee', '=', 'd.id')
                        ->whereRaw('d.year_started <= DATE(a.created_at)')
                        ->where(function ($sub) {
                            $sub->whereRaw('d.year_finished >= DATE(a.created_at)')
                                ->orWhere('d.year_finished', null);
                        });
                })
                ->join(DB::raw('d_submission_approvals as c'), 'a.id', '=', 'c.id_submission')
                // ->join(DB::raw('d_leaves as e'), 'a.id', '=', 'e.id_submission')
                ->joinSub($dleave, 'e', function ($join) {
                    $join->on('e.id_submission', '=', 'a.id');
                })
                ->where('a.id_submission_type', '=', $id_submission_type)
                ->where('c.status', '=', $status)
                ->where('c.id_employee', $id_employee)
                ->where('e.approve_handover', true);
            // ->orderBy('a.id', 'desc');

            if ($param != null) {
                $search = $param->search;
                if ($search) {
                    $leave->where(function ($query) use ($search) {
                        $query->where('e.code', 'LIKE', '%' . $search . '%');
                    });
                }

                if ($param->sort) {
                    return $leave->orderBy($param->sort, $param->sortdir);
                }
            }

            return $leave;
        } else {
            $lastApprover = DB::table('d_submission_approvals')
                ->select(DB::raw('MIN(idx) as min_idx, id_submission'))
                ->where('status', $status)
                ->groupBy('id_submission');

            $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
                ->select(DB::raw('a.id, a.firstname, a.lastname, b.year_started, b.year_finished, c.id as id_branch, c.branch_name'))
                ->join(DB::raw($db . '.emp_history as b'), 'a.id', '=', 'b.id_employee')
                ->join(DB::raw($db . '.m_branches as c'), 'c.id', '=', 'b.id_branch');

            $dleave = DB::table(DB::raw('d_leaves a'))
                ->select(DB::raw('a.*, b.name type_name'))
                ->join(DB::raw('ref_leave_types as b'), 'b.id', '=', 'a.id_ref_leave_type')
                ->leftJoin(DB::raw('d_employee_leave_quotas as c'), 'c.id', '=', 'a.id_d_emp_leave_quota');

            $leave =  DB::table(DB::raw('t_employee_submissions a'))
                ->selectRaw('a.*, e.code, e.status_bl, e.type_name, c.id id_approver, c.status status_approver , d.firstname, d.lastname, d.id_branch, d.branch_name, d.year_started, d.year_finished')
                ->joinSub($lastApprover, 'b', function ($join) {
                    $join->on('a.id', '=', 'b.id_submission');
                })
                ->joinSub($proposeEmployee, 'd', function ($join) {
                    $join->on('a.id_employee', '=', 'd.id')
                        ->whereRaw('d.year_started <= DATE(a.created_at)')
                        ->where(function ($sub) {
                            $sub->whereRaw('d.year_finished >= DATE(a.created_at)')
                                ->orWhere('d.year_finished', null);
                        });
                })
                ->join(DB::raw('d_submission_approvals as c'), 'a.id', '=', 'c.id_submission')
                ->joinSub($dleave, 'e', function ($join) {
                    $join->on('e.id_submission', '=', 'a.id');
                })
                // ->join(DB::raw('d_leaves as e'), 'a.id', '=', 'e.id_submission')
                ->whereColumn('b.min_idx', '=', 'c.idx')
                ->where('a.status', '=', $status)
                ->where('c.id_employee', $id_employee);
            // ->orderBy('a.id', 'desc');

            if ($param != null) {
                $search = $param->search;
                if ($search) {
                    $leave->where(function ($query) use ($search) {
                        $query->where('e.code', 'LIKE', '%' . $search . '%');
                    });
                }

                if ($param->sort) {
                    return $leave->orderBy($param->sort, $param->sortdir);
                }
            }

            return $leave;
        }
    }

    public static function getPermitWithLastApprover($id_submission_type, $id_employee, $status, $param = null)
    {
        $db = \DB::connection('opis_db')->getDatabaseName();
        if ($status == 'approve') {

            $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
                ->select(DB::raw('a.id, a.firstname, a.lastname, b.year_started, b.year_finished, c.id as id_branch, c.branch_name'))
                ->join(DB::raw($db . '.emp_history as b'), 'a.id', '=', 'b.id_employee')
                ->join(DB::raw($db . '.m_branches as c'), 'c.id', '=', 'b.id_branch');

            $permit =  DB::table(DB::raw('t_employee_submissions a'))
                ->selectRaw('a.*, e.code, c.id id_approver, c.status status_approver, d.firstname, d.lastname, d.id_branch, d.branch_name, d.year_started, d.year_finished')
                ->joinSub($proposeEmployee, 'd', function ($join) {
                    $join->on('a.id_employee', '=', 'd.id')
                        ->whereRaw('d.year_started <= DATE(a.created_at)')
                        ->where(function ($sub) {
                            $sub->whereRaw('d.year_finished >= DATE(a.created_at)')
                                ->orWhere('d.year_finished', null);
                        });
                })
                ->join(DB::raw('d_submission_approvals as c'), 'a.id', '=', 'c.id_submission')
                ->join(DB::raw('d_permits as e'), 'a.id', '=', 'e.id_submission')
                ->where('a.id_submission_type', '=', $id_submission_type)
                ->where('c.status', '=', $status)
                ->where('c.id_employee', $id_employee);
            // ->orderBy('a.id', 'desc');

            if ($param != null) {
                $search = $param->search;
                if ($search) {
                    $permit->where(function ($query) use ($search) {
                        $query->where('e.code', 'LIKE', '%' . $search . '%');
                    });
                }

                if ($param->sort) {
                    return $permit->orderBy($param->sort, $param->sortdir);
                }
            }

            return $permit;
        } else {
            $lastApprover = DB::table('d_submission_approvals')
                ->select(DB::raw('MIN(idx) as min_idx, id_submission'))
                ->where('status', $status)
                ->groupBy('id_submission');

            $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
                ->select(DB::raw('a.id, a.firstname, a.lastname, b.year_started, b.year_finished, c.id as id_branch, c.branch_name'))
                ->join(DB::raw($db . '.emp_history as b'), 'a.id', '=', 'b.id_employee')
                ->join(DB::raw($db . '.m_branches as c'), 'c.id', '=', 'b.id_branch');

            $permit =  DB::table(DB::raw('t_employee_submissions a'))
                ->selectRaw('a.*,e.code,c.id id_approver, c.status status_approver , d.firstname, d.lastname, d.id_branch, d.branch_name, d.year_started, d.year_finished')
                ->joinSub($lastApprover, 'b', function ($join) {
                    $join->on('a.id', '=', 'b.id_submission');
                })
                ->joinSub($proposeEmployee, 'd', function ($join) {
                    $join->on('a.id_employee', '=', 'd.id')
                        ->whereRaw('d.year_started <= DATE(a.created_at)')
                        ->where(function ($sub) {
                            $sub->whereRaw('d.year_finished >= DATE(a.created_at)')
                                ->orWhere('d.year_finished', null);
                        });
                })
                ->join(DB::raw('d_submission_approvals as c'), 'a.id', '=', 'c.id_submission')
                ->join(DB::raw('d_permits as e'), 'a.id', '=', 'e.id_submission')
                ->whereColumn('b.min_idx', '=', 'c.idx')
                ->where('a.status', '=', $status)
                ->where('c.id_employee', $id_employee);
            // ->orderBy('a.id', 'desc');

            if ($param != null) {
                $search = $param->search;
                if ($search) {
                    $permit->where(function ($query) use ($search) {
                        $query->where('e.code', 'LIKE', '%' . $search . '%');
                    });
                }
                if ($param->sort) {
                    return $permit->orderBy($param->sort, $param->sortdir);
                }
            }

            return $permit;
        }
    }

    public static function getOvertimeWithLastApprover($id_submission_type, $id_employee, $status, $param = null)
    {
        $db = \DB::connection('opis_db')->getDatabaseName();

        $dovertime = DB::table(DB::raw('d_overtimes a'))
            ->select(DB::raw('a.*, b.name type_name'))
            ->join(DB::raw('ref_overtime_types as b'), 'b.id', '=', 'a.id_overtime_type');

        $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
            ->select(DB::raw('a.id, a.firstname, a.lastname, b.year_started, b.year_finished, c.id as id_branch, c.branch_name'))
            ->join(DB::raw($db . '.emp_history as b'), 'a.id', '=', 'b.id_employee')
            ->join(DB::raw($db . '.m_branches as c'), 'c.id', '=', 'b.id_branch');

        $overtime =  DB::table(DB::raw('t_employee_submissions a'))
            ->selectRaw('a.*, e.code, e.type_name, c.id id_approver, c.status status_approver, d.firstname, d.lastname, d.id_branch, d.branch_name, d.year_started, d.year_finished')
            ->joinSub($proposeEmployee, 'd', function ($join) {
                $join->on('a.id_employee', '=', 'd.id')
                    ->whereRaw('d.year_started <= DATE(a.created_at)')
                    ->where(function ($sub) {
                        $sub->whereRaw('d.year_finished >= DATE(a.created_at)')
                            ->orWhere('d.year_finished', null);
                    });
            })
            ->join(DB::raw('d_submission_approvals as c'), 'a.id', '=', 'c.id_submission')
            ->joinSub($dovertime, 'e', function ($join) {
                $join->on('e.id_submission', '=', 'a.id');
            })
            ->where('a.id_submission_type', '=', $id_submission_type)
            ->where('c.status', '=', $status)
            ->where('c.id_employee', $id_employee);
        // ->orderBy('a.id', 'desc');

        if ($status != 'approve') {
            $lastApprover = DB::table('d_submission_approvals')
                ->select(DB::raw('MIN(idx) as min_idx, id_submission'))
                ->where('status', $status)
                ->groupBy('id_submission');

            $overtime->joinSub($lastApprover, 'b', function ($join) {
                $join->on('a.id', '=', 'b.id_submission');
            });
        }

        if ($param != null) {
            $search = $param->search;
            if ($search) {
                $overtime->where(function ($query) use ($search) {
                    $query->where('e.code', 'LIKE', '%' . $search . '%');
                });
            }

            if ($param->sort) {
                return $overtime->orderBy($param->sort, $param->sortdir);
            }
        }

        return $overtime;
    }

    public static function getBlockLeavePermitWithLastApprover($id_submission_type, $id_employee, $status, $param = null)
    {
        $db = \DB::connection('opis_db')->getDatabaseName();
        if ($status == 'approve') {

            $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
                ->select(DB::raw('a.id, a.firstname, a.lastname'));

            $block_leave =  DB::table(DB::raw('t_employee_submissions a'))
                ->selectRaw('a.*, e.title, e.amount, e.reason, c.id id_approver, c.status status_approver, c.msg, d.firstname fname_propose, d.lastname lname_propose, f.firstname, f.lastname')
                ->joinSub($proposeEmployee, 'd', function ($join) {
                    $join->on('a.id_employee', '=', 'd.id');
                })
                ->join(DB::raw('d_submission_approvals as c'), 'a.id', '=', 'c.id_submission')
                ->joinSub($proposeEmployee, 'f', function ($join) {
                    $join->on('c.id_employee', '=', 'f.id');
                })
                ->join(DB::raw('d_block_leave_permits as e'), 'a.id', '=', 'e.id_submission')
                ->where('a.id_submission_type', '=', $id_submission_type)
                ->where('c.status', '=', $status)
                ->where('c.id_employee', $id_employee);
            // ->orderBy('a.id', 'desc');

            if ($param != null) {
                $search = $param->search;
                if ($search) {
                    $block_leave->where(function ($query) use ($search) {
                        $query->where('e.title', 'LIKE', '%' . $search . '%');
                    });
                }

                if ($param->sort) {
                    return $block_leave->orderBy($param->sort, $param->sortdir);
                }
            }

            return $block_leave;
        } else {
            $lastApprover = DB::table('d_submission_approvals')
                ->select(DB::raw('MIN(idx) as min_idx, id_submission'))
                ->where('status', $status)
                ->groupBy('id_submission');

            $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
                ->select(DB::raw('a.id, a.firstname, a.lastname'));

            $block_leave = DB::table(DB::raw('t_employee_submissions a'))
                ->selectRaw('a.*, e.title, e.amount, e.reason, c.id id_approver, c.status status_approver , d.firstname fname_propose, d.lastname lname_propose, f.firstname, f.lastname')
                ->joinSub($lastApprover, 'b', function ($join) {
                    $join->on('a.id', '=', 'b.id_submission');
                })
                ->joinSub($proposeEmployee, 'd', function ($join) {
                    $join->on('a.id_employee', '=', 'd.id');
                })
                ->join(DB::raw('d_submission_approvals as c'), 'a.id', '=', 'c.id_submission')
                ->joinSub($proposeEmployee, 'f', function ($join) {
                    $join->on('c.id_employee', '=', 'f.id');
                })
                ->join(DB::raw('d_block_leave_permits as e'), 'a.id', '=', 'e.id_submission')
                ->whereColumn('b.min_idx', '=', 'c.idx')
                ->where('a.status', '=', $status)
                ->where('c.id_employee', $id_employee);
            // ->orderBy('a.id', 'desc');

            if ($param != null) {
                $search = $param->search;
                if ($search) {
                    $block_leave->where(function ($query) use ($search) {
                        $query->where('e.title', 'LIKE', '%' . $search . '%');
                    });
                }
                if ($param->sort) {
                    return $block_leave->orderBy($param->sort, $param->sortdir);
                }
            }

            return $block_leave;
        }
    }

    public static function getLeaveDetailWithCurrentApprover($id, $id_current_approver)
    {
        $leave = Self::find($id);
        return Self::with(['approvers' => function ($approver) use ($leave) {
            return $approver->with(['employee' => function ($employee) use ($leave) {
                return $employee->select('id', 'firstname', 'lastname')->with(['emp_history' => function ($position_now) use ($leave) {
                    return $position_now->with(['position' => function ($position) {
                        return $position->with('department');
                    }])->with('branch')
                        ->where('year_started', '<=', Carbon::parse($leave->created_at)->toDateString())
                        ->where(function ($sub) use ($leave) {
                            $sub->where('year_finished', '>=', Carbon::parse($leave->created_at)->toDateString())
                                ->orWhere('year_finished', null);
                        });
                }])
                    ->with(['user' => function ($user) {
                        return $user->with('config');
                    }]);
            }])->orderBy('idx', 'asc');
        }])

            ->with(['approver' => function ($approver) use ($id_current_approver) {
                return $approver->where('id_employee', $id_current_approver);
            }])
            ->with(['dleave' => function ($leave) {
                $leave->with(['handoverEmp' => function ($handover) {
                    return $handover->select('id', 'firstname', 'lastname');
                }])
                    ->with('ref_leave_type')->with('emp_leave_quota');
            }])
            ->with('attachment')
            // ->with(['leave_type' => function ($leave_type) {
            //     return $leave_type->select('name');
            // }])
            ->where('id', $id)->first();
    }

    public static function getPermitDetailWithCurrentApprover($id, $id_current_approver)
    {
        $permit = Self::find($id);
        return Self::with(['approvers' => function ($approver) use ($permit) {
            return $approver->with(['employee' => function ($employee) use ($permit) {
                return $employee->select('id', 'firstname', 'lastname')->with(['emp_history' => function ($position_now) use ($permit) {
                    return $position_now->with(['position' => function ($position) {
                        return $position->with('department');
                    }])->with('branch')
                        ->where('year_started', '<=', Carbon::parse($permit->created_at)->toDateString())
                        ->where(function ($sub) use ($permit) {
                            $sub->where('year_finished', '>=', Carbon::parse($permit->created_at)->toDateString())
                                ->orWhere('year_finished', null);
                        });
                }])->with(['user' => function ($user) {
                    return $user->with('config');
                }]);
            }])->orderBy('idx', 'asc');
        }])

            ->with(['approver' => function ($approver) use ($id_current_approver) {
                return $approver->where('id_employee', $id_current_approver);
            }])
            ->with('dpermit')
            ->with('attachment')
            ->with(['permit_type' => function ($permit_type) {
                return $permit_type->select('name');
            }])
            ->where('id', $id)->first();
    }

    public static function getOvertimeDetailWithCurrentApprover($id, $id_current_approver)
    {
        $leave = Self::find($id);
        return Self::with(['approvers' => function ($approver) use ($leave) {
            return $approver->with(['employee' => function ($employee) use ($leave) {
                return $employee->select('id', 'firstname', 'lastname')->with(['emp_history' => function ($position_now) use ($leave) {
                    return $position_now->with(['position' => function ($position) {
                        return $position->with('department');
                    }])->with('branch')
                        ->where('year_started', '<=', Carbon::parse($leave->created_at)->toDateString())
                        ->where(function ($sub) use ($leave) {
                            $sub->where('year_finished', '>=', Carbon::parse($leave->created_at)->toDateString())
                                ->orWhere('year_finished', null);
                        });
                }])
                    ->with(['user' => function ($user) {
                        return $user->with('config');
                    }]);
            }])->orderBy('idx', 'asc');
        }])

            ->with(['approver' => function ($approver) use ($id_current_approver) {
                return $approver->where('id_employee', $id_current_approver);
            }])
            ->with(['dovertime' => function ($dovertime) {
                $dovertime->with('members');
            }])
            ->with('attachment')
            ->with(['overtime_type' => function ($permit_type) {
                return $permit_type->select('name');
            }])
            ->where('id', $id)->first();
    }

    public static function getUsedLeaveNow($id_submission_type, $id_employee, $type, $id_emp_leave_quota = null)
    {
        // annual used

        $leave_type_now = DB::table(DB::raw('d_leaves a'))
            ->select(DB::raw('a.*'))
            ->join(DB::raw('ref_leave_types as b'), 'b.id', '=', 'a.id_ref_leave_type')
            ->where('b.alias', $type);
        if ($type == 'AL') {
            $leave_type_now->where('a.id_d_emp_leave_quota', $id_emp_leave_quota);
        }

        $used_now = DB::table(DB::raw('t_employee_submissions a'))
            ->joinSub($leave_type_now, 'b', function ($join) {
                $join->on('a.id', '=', 'b.id_submission');
            })
            ->where('a.id_employee', $id_employee)
            ->where('a.id_submission_type', $id_submission_type)
            ->where('b.status_bl', false)
            ->groupBy('a.id_employee')
            ->whereNotIn('a.status', ['edit', 'reject'])->first(
                [
                    DB::raw(($type == 'AL') ? 'sum(b.use) as used_leave' : 'count(b.use) as used_leave')
                ]
            );

        if (!$used_now) {
            return 0;
        }
        return (int) $used_now->used_leave;
    }
    public static function getUsedUnlockBlockLeaveNow($id_submission_type, $id_employee, $empLeaveQuota, $status)
    {
        // annual used

        // $block_leave_permits = DB::table(DB::raw('d_block_leave_permits a'))
        //     ->select(DB::raw('a.*'))
        //     ->join(DB::raw('d_employee_leave_quotas as b'), 'b.id', '=', 'a.id_d_emp_leave_quota')
        //     // ->join(DB::raw('ref_annual_periods as c'), 'c.id', '=', 'b.id_ref_annual_period')
        //     ->where('b.start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'))
        //     ->where('b.expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));

        if ($status == 'approve') {
            $used_now = DB::table(DB::raw('t_employee_submissions a'))
                ->join(DB::raw('d_block_leave_permits as b'), 'a.id', '=', 'b.id_submission')
                // ->joinSub($block_leave_permits, 'b', function ($join) {
                //     $join->on('a.id', '=', 'b.id_submission');
                // })
                ->where('a.id_employee', $id_employee)
                ->where('b.id_d_emp_leave_quota', $empLeaveQuota->id)
                ->where('a.id_submission_type', $id_submission_type)
                ->where('a.status', $status)
                ->groupBy('a.id_employee')->first(
                    DB::raw(
                        'sum(b.amount) as unlocked_bl'
                    )
                );
        } else {
            $used_now = DB::table(DB::raw('t_employee_submissions a'))
                ->join(DB::raw('d_block_leave_permits as b'), 'a.id', '=', 'b.id_submission')
                // ->joinSub($block_leave_permits, 'b', function ($join) {
                //     $join->on('a.id', '=', 'b.id_submission');
                // })
                ->where('a.id_employee', $id_employee)
                ->where('b.id_d_emp_leave_quota', $empLeaveQuota->id)
                ->where('a.id_submission_type', $id_submission_type)
                ->whereNotIn('a.status', $status)
                ->groupBy('a.id_employee')->first(
                    DB::raw(
                        'sum(b.amount) as unlocked_bl'
                    )
                );
        }

        if (!$used_now) {
            return 0;
        }
        return (int) $used_now->unlocked_bl;
    }

    public static function getSubmissionUnlockBlockLeave($id_submission_type, $id_employee, $empLeaveQuota)
    {
        $db = \DB::connection('opis_db')->getDatabaseName();
        // $block_leave_permits = DB::table(DB::raw('d_block_leave_permits a'))
        //     ->select(DB::raw('a.*'))
        //     ->join(DB::raw('d_employee_leave_quotas as b'), 'b.id', '=', 'a.id_d_emp_leave_quota')
        //     // ->join(DB::raw('ref_annual_periods as c'), 'c.id', '=', 'b.id_ref_annual_period')
        //     ->where('b.start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'))
        //     ->where('b.expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));

        return DB::table(DB::raw('t_employee_submissions a'))
            ->select('*')
            ->join(DB::raw('d_block_leave_permits as b'), 'b.id_submission', '=', 'a.id')
            // ->joinSub($block_leave_permits, 'b', function ($join) {
            //     $join->on('a.id', '=', 'b.id_submission');
            // })
            ->join(DB::raw('d_submission_approvals as c'), 'a.id', '=', 'c.id_submission')
            ->join(DB::raw($db . '.m_employees as d'), 'c.id_employee', '=', 'd.id')
            ->where('a.id_employee', $id_employee)
            ->where('b.id_d_emp_leave_quota', $empLeaveQuota->id)
            ->where('a.id_submission_type', $id_submission_type)
            ->whereNotIn('a.status', ['edit'])
            ->get();
    }

    // public static function getLeaveReport($param, $last_month = null, $month_now = null)
    // {
    //     $id_submission_leave_type = Ref_Submission_Type::select('id')->where('alias', 'LSM')->first();
    //     $id_submission_permit_type = Ref_Submission_Type::select('id')->where('alias', 'PSM')->first();
    //     $db = \DB::connection('opis_db')->getDatabaseName();
    //     $position_now = DB::table(DB::raw($db . '.emp_history a'))
    //         ->select(DB::raw('a.id_employee, a.id_branch, a.year_started, a.year_finished, b.branch_name, c.position_name , d.id id_department, d.department_name'))
    //         ->join(DB::raw($db . '.m_branches as b'), 'a.id_branch', '=', 'b.id')
    //         ->join(DB::raw($db . '.ref_positions c'), 'c.id', '=', 'a.id_position')
    //         ->join(DB::raw($db . '.m_departments d'), 'd.id', '=', 'c.id_department')
    //         ->where('a.year_started', '<', Carbon::now())
    //         ->where('a.year_finished', '>', Carbon::now())
    //         ->orWhereNull('a.year_finished')
    //         // ->where(function ($query) {
    //         //     $query->where('a.year_started', '<', Carbon::now())
    //         //         ->where('a.year_finished', '>', Carbon::now());
    //         // })
    //         // ->orWhere(function ($query) {
    //         //     $query->where('a.year_started', '<', Carbon::now())
    //         //         ->where('a.year_finished', null);
    //         // })
    //         ->where('b.branch_name', '<>', 'NULL')
    //         ->where(function ($query) {
    //             $query->where('c.position_name', 'NOT LIKE', '%KOMISARIS%');
    //         });

    //     // if ($param->selectedYear == null) {
    //     //     $year_period = Carbon::now()->year;
    //     // } else {
    //     //     $year_period = $param->selectedYear;
    //     // }
    //     $emp_leave_quota = DB::table(DB::raw('d_employee_leave_quotas'))
    //         ->select('*');
    //     if ($param->selectedYear) {
    //         $emp_leave_quota->whereYear('start_date', $param->selectedYear);
    //     } else {
    //         $emp_leave_quota->where('start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'))
    //             ->where('expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));
    //     }

    //     // $annual_leave_period = RefAnnualPeriod::getAnnualPeriod($param->selectedYear);
    //     // $annual_period = ($param->selectedYear) ? RefAnnualPeriod::where('year', $param->selectedYear)->first() : RefAnnualPeriod::where('start_date', '<', Carbon::now()->isoFormat('YYYY-MM-DD'))->where('expired_date', '>', Carbon::now()->isoFormat('YYYY-MM-DD'))->first();

    //     $annual_used_now = DLeave::getUsedLeaveReport($id_submission_leave_type['id'], 'AL', $param->selectedYear);
    //     $maternity_used_now = DLeave::getUsedLeaveReport($id_submission_leave_type['id'], 'ML');
    //     $used_mass_leave = DDeductMassLeave::getUsedMassLeave($emp_leave_quota);
    //     $unlocked_block_leave = DBlockLeavePermit::getUsedUnlockBlockLeave($emp_leave_quota);
    //     $used_block_leave = DLeave::getUsedBlockLeaveReport($id_submission_leave_type['id'], $param->selectedYear);
    //     $used_cut_leave_permit = DPermit::getCutLeavePermitReport($id_submission_permit_type['id'], $emp_leave_quota);
    //     $getCutLeaveAttendance = DEmployeeAttendance::getCutLeaveAttendanceReport($emp_leave_quota);
    //     $used_cut_leave_attendance = $getCutLeaveAttendance['used_cut_leave_attendance'];
    //     $used_cut_leave_in_row_attendance = $getCutLeaveAttendance['used_cut_leave_in_row_attendance'];
    //     $unpaid_leave_permit = DPermit::getUnpaidLeavePermitReport($id_submission_permit_type['id'], $emp_leave_quota, $last_month, $month_now);
    //     $getUnpaidLeaveAttendance = DEmployeeAttendance::getUnpaidLeaveAttendanceReport($emp_leave_quota, $last_month, $month_now);
    //     $unpaid_absent = $getUnpaidLeaveAttendance['unpaid_absent'];
    //     $unpaid_absent_in_row = $getUnpaidLeaveAttendance['unpaid_absent_in_row'];

    //     $proposeEmployee = DB::table(DB::raw($db . '.m_employees a'))
    //         ->select(DB::raw('a.id, a.firstname, a.lastname, a.gender,
    //         b.branch_name, b.position_name, c.used_leave used_annual_leave,
    //         d.quota quota_leave, d.bl_quota, d.start_date, d.expired_date, e.used_leave used_maternity_leave,
    //         f.unlocked_bl, g.used_block_leave, g.total_block_leave,
    //         h.used_cut_leave_permit, i.used_cut_leave_attendance,
    //         j.unpaid_leave_permit, k.unpaid_absent, l.unpaid_absent_in_row, m.used_cut_leave_in_row_attendance, n.used_mass_leave'))
    //         ->joinSub($position_now, 'b', function ($join) {
    //             $join->on('b.id_employee', '=', 'a.id');
    //         })
    //         ->leftJoinSub($emp_leave_quota, 'd', function ($join) {
    //             $join->on('d.id_employee', '=', 'a.id');
    //         })
    //         ->leftJoinSub($annual_used_now, 'c', function ($join) {
    //             $join->on('c.id_d_emp_leave_quota', '=', 'd.id');
    //         })
    //         ->leftJoinSub($maternity_used_now, 'e', function ($join) {
    //             $join->on('e.id_employee', '=', 'a.id');
    //         })
    //         ->leftJoinSub($unlocked_block_leave, 'f', function ($join) {
    //             $join->on('f.id_d_emp_leave_quota', '=', 'd.id');
    //         })
    //         ->leftJoinSub($used_block_leave, 'g', function ($join) {
    //             $join->on('g.id_d_emp_leave_quota', '=', 'd.id');
    //         })
    //         ->leftJoinSub($used_cut_leave_permit, 'h', function ($join) {
    //             $join->on('h.id_d_emp_leave_quota', '=', 'd.id');
    //         })
    //         ->leftJoinSub($used_cut_leave_attendance, 'i', function ($join) {
    //             $join->on('i.id_employee', '=', 'a.id');
    //         })
    //         ->leftJoinSub($unpaid_leave_permit, 'j', function ($join) {
    //             $join->on('j.id_d_emp_leave_quota', '=', 'd.id');
    //         })
    //         ->leftJoinSub($unpaid_absent, 'k', function ($join) {
    //             $join->on('k.id_employee', '=', 'a.id');
    //         })
    //         ->leftJoinSub($unpaid_absent_in_row, 'l', function ($join) {
    //             $join->on('l.id_employee', '=', 'a.id');
    //         })
    //         ->leftJoinSub($used_cut_leave_in_row_attendance, 'm', function ($join) {
    //             $join->on('m.id_employee', '=', 'a.id');
    //         })
    //         ->leftJoinSub($used_mass_leave, 'n', function ($join) {
    //             $join->on('n.id_d_emp_leave_quota', '=', 'd.id');
    //         })
    //         ->whereNull('a.terminated_at');

    //     $search = $param->search;
    //     if ($search) {
    //         $proposeEmployee->where(function ($query) use ($search) {
    //             $query->orWhere('a.firstname', 'LIKE', '%' . $search . '%');
    //             $query->orWhere('a.lastname', 'LIKE', '%' . $search . '%');
    //         });
    //     }
    //     if ($param->checkedBranch) {
    //         $proposeEmployee->where('b.id_branch', $param->checkedBranch);
    //     }
    //     if ($param->checkedDepartment) {
    //         $proposeEmployee->where('b.id_department', $param->checkedDepartment);
    //     }
    //     return $proposeEmployee->orderBy('b.id_department');
    // }

    public static function getLeaveReport($param, $last_month = null, $month_now = null, $include_positions = [])
    {
        $id_submission_leave_type = Ref_Submission_Type::select('id')->where('alias', 'LSM')->first();
        $id_submission_permit_type = Ref_Submission_Type::select('id')->where('alias', 'PSM')->first();
        $db = \DB::connection('opis_db')->getDatabaseName();
        $position_now = DB::table(DB::raw($db . '.emp_history a'))
            ->select(DB::raw('a.id_employee, a.id_branch, a.year_started, a.year_finished, a.id_position, b.branch_name, c.position_name, d.id id_department, d.department_name'))
            ->join(DB::raw($db . '.m_branches as b'), 'a.id_branch', '=', 'b.id')
            ->join(DB::raw($db . '.ref_positions c'), 'c.id', '=', 'a.id_position')
            ->join(DB::raw($db . '.m_departments d'), 'd.id', '=', 'c.id_department')
            ->where('a.year_started', '<=', Carbon::now()->toDateString())
            ->where('a.year_finished', '>=', Carbon::now()->toDateString())
            ->orWhereNull('a.year_finished')
            ->where('b.branch_name', '<>', 'NULL')
            ->where(function ($query) {
                $query->where('c.position_name', 'NOT LIKE', '%KOMISARIS%');
            });

        $employee = DB::table(DB::raw($db . '.m_employees a'))
            ->select(DB::raw('a.firstname, a.lastname, a.gender, a.terminated_at, b.id_employee, b.id_branch, b.year_started, b.year_finished, b.branch_name, b.position_name, b.id_department, b.department_name, b.id_position'))
            ->joinSub($position_now, 'b', function ($join) {
                $join->on('b.id_employee', '=', 'a.id');
            })->whereNull('a.terminated_at')
            ->where(
                function ($query) {
                    $query->where('nik', '<>', '');
                    $query->orWhereNull('nik');
                }
            );


        if ($param->adminBranch) {
            $employee->whereIn('id_position', $include_positions);
        }

        $leave_quota = DB::table(DB::raw('d_employee_leave_quotas'))
            ->select('*');
        if ($param->selectedYear) {
            $leave_quota->whereYear('start_date', $param->selectedYear);
        } else {
            $leave_quota->where('start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'))
                ->where('expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));
        }

        $annual_used_now = DLeave::getUsedLeaveReport($id_submission_leave_type['id'], 'AL', $param->selectedYear);
        $maternity_used_now = DLeave::getUsedLeaveReport($id_submission_leave_type['id'], 'ML', $param->selectedYear);
        $outside_dependent_used_now = DLeave::getUsedLeaveReport($id_submission_leave_type['id'], 'LOD', $param->selectedYear);
        $used_mass_leave = DDeductMassLeave::getUsedMassLeave($leave_quota);
        $unlocked_block_leave = DBlockLeavePermit::getUsedUnlockBlockLeave($leave_quota);
        $used_block_leave = DLeave::getUsedBlockLeaveReport($id_submission_leave_type['id'], $param->selectedYear);
        $used_cut_leave_permit = DPermit::getCutLeavePermitReport($id_submission_permit_type['id'], $leave_quota);
        $getCutLeaveAttendance = DEmployeeAttendance::getCutLeaveAttendanceReport($leave_quota);
        $used_cut_leave_attendance = $getCutLeaveAttendance['used_cut_leave_attendance'];
        $used_cut_leave_in_row_attendance = $getCutLeaveAttendance['used_cut_leave_in_row_attendance'];
        $unpaid_leave_permit = DPermit::getUnpaidLeavePermitReport($id_submission_permit_type['id'], $leave_quota, $last_month, $month_now);
        $getUnpaidLeaveAttendance = DEmployeeAttendance::getUnpaidLeaveAttendanceReport($leave_quota, $last_month, $month_now);
        $unpaid_absent = $getUnpaidLeaveAttendance['unpaid_absent'];
        $unpaid_absent_in_row = $getUnpaidLeaveAttendance['unpaid_absent_in_row'];

        $emp_leave_quota = DB::table(DB::raw('d_employee_leave_quotas a'))
            ->select(DB::raw('b.id_employee, b.firstname, b.lastname, b.gender,
                b.branch_name, b.position_name, c.used_leave used_annual_leave,
                a.quota quota_leave, a.bl_quota, a.start_date, a.expired_date, a.is_special, d.used_leave used_maternity_leave,
                e.unlocked_bl, f.used_block_leave, f.total_block_leave,
                g.used_cut_leave_permit, h.used_cut_leave_attendance,
                i.unpaid_leave_permit, j.unpaid_absent, k.unpaid_absent_in_row, l.used_cut_leave_in_row_attendance, m.used_mass_leave, n.used_leave used_outside_dependent_leave'))
            ->joinSub($employee, 'b', function ($join) {
                $join->on('b.id_employee', '=', 'a.id_employee');
            })
            ->leftJoinSub($annual_used_now, 'c', function ($join) {
                $join->on('c.id_d_emp_leave_quota', '=', 'a.id');
            })
            ->leftJoinSub($maternity_used_now, 'd', function ($join) {
                $join->on('d.id_employee', '=', 'b.id_employee');
            })
            ->leftJoinSub($unlocked_block_leave, 'e', function ($join) {
                $join->on('e.id_d_emp_leave_quota', '=', 'a.id');
            })
            ->leftJoinSub($used_block_leave, 'f', function ($join) {
                $join->on('f.id_d_emp_leave_quota', '=', 'a.id');
            })
            ->leftJoinSub($used_cut_leave_permit, 'g', function ($join) {
                $join->on('g.id_d_emp_leave_quota', '=', 'a.id');
            })
            ->leftJoinSub($used_cut_leave_attendance, 'h', function ($join) {
                $join->on('h.id_employee', '=', 'b.id_employee');
            })
            ->leftJoinSub($unpaid_leave_permit, 'i', function ($join) {
                $join->on('i.id_d_emp_leave_quota', '=', 'a.id');
            })
            ->leftJoinSub($unpaid_absent, 'j', function ($join) {
                $join->on('j.id_employee', '=', 'b.id_employee');
            })
            ->leftJoinSub($unpaid_absent_in_row, 'k', function ($join) {
                $join->on('k.id_employee', '=', 'b.id_employee');
            })
            ->leftJoinSub($used_cut_leave_in_row_attendance, 'l', function ($join) {
                $join->on('l.id_employee', '=', 'b.id_employee');
            })
            ->leftJoinSub($used_mass_leave, 'm', function ($join) {
                $join->on('m.id_d_emp_leave_quota', '=', 'a.id');
            })
            ->leftJoinSub($outside_dependent_used_now, 'n', function ($join) {
                $join->on('n.id_employee', '=', 'b.id_employee');
            })
            ->whereNull('b.terminated_at');

        if ($param->selectedYear) {
            $emp_leave_quota->whereYear('a.start_date', $param->selectedYear);
        } else {
            $emp_leave_quota->where('a.start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'))
                ->where('a.expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));
        }

        $search = $param->search;
        if ($search) {
            $emp_leave_quota->where(function ($query) use ($search) {
                $query->orWhere('b.firstname', 'LIKE', '%' . $search . '%');
                $query->orWhere('b.lastname', 'LIKE', '%' . $search . '%');
            });
        }
        if ($param->checkedBranch) {
            $emp_leave_quota->where('b.id_branch', $param->checkedBranch);
        }
        if ($param->checkedDepartment) {
            $emp_leave_quota->where('b.id_department', $param->checkedDepartment);
        }
        return $emp_leave_quota->orderBy('b.id_department');
    }

    public static function getCurrentLeaveOutsideDependents($id_employee)
    {
        $current_maternity = Self::whereHas('dleave', function ($dleave) {
            $dleave->whereHas('ref_leave_type', function ($leave_type) {
                $leave_type->where('alias', 'LOD');
            });
        })->where('status', 'approve')->where('id_employee', $id_employee)->latest()
            ->first();

        return $current_maternity;
    }

    public static function getUsedBlockLeave($id_submission_type, $id_employee, $empLeaveQuota)
    {
        $used_block_leave = DB::table(DB::raw('d_leaves a'))
            ->select(DB::raw('a.*'))
            ->join(DB::raw('ref_leave_types as b'), 'b.id', '=', 'a.id_ref_leave_type')
            ->leftJoin(DB::raw('d_employee_leave_quotas as c'), 'c.id', '=', 'a.id_d_emp_leave_quota')
            ->where('a.status_bl', true)
            ->where('b.alias', 'AL')
            ->where('a.id_d_emp_leave_quota', $empLeaveQuota->id);
        // ->where('c.start_date', '<=', Carbon::now()->isoFormat('YYYY-MM-DD'))
        // ->where('c.expired_date', '>=', Carbon::now()->isoFormat('YYYY-MM-DD'));

        $submission = DB::table(DB::raw('t_employee_submissions a'))
            ->joinSub($used_block_leave, 'b', function ($join) {
                $join->on('a.id', '=', 'b.id_submission');
            })
            ->where('a.id_employee', $id_employee)
            ->where('a.id_submission_type', $id_submission_type)
            ->groupBy('a.id_employee')
            ->whereNotIn('a.status', ['edit', 'reject'])->first(
                DB::raw('b.use, count(b.use) as total')
            );

        return $submission;
    }


    public static function getActiveSubmissionOvertimeByEmployee(Employee $employee)
    {
        $overtimeSubmissionType = Ref_Submission_Type::select('id')->where('alias', 'OSM')->first();
        return self::whereHas('dovertime', function ($dovertime) use ($employee) {
            $dovertime
                ->whereJsonContains('members', (string) $employee->id)
                ->whereJsonContains('date_range', \Carbon\CarbonImmutable::today()->toDateString());
        })
            ->where('id_submission_type', $overtimeSubmissionType->id)
            ->where(function ($query) {
                $query->where('status', 'approve')->orWhere('status', 'submit')->whereHas('dovertime', fn ($dovertime) => $dovertime->where('id_overtime_type', 1));
            });
    }
    /**
     * The "booted" method of the model.
     *
     * @return void
     */
    protected static function booted()
    {
        static::deleting(function ($tEmployeeSubmission) {

            $tEmployeeSubmission->dleave()->delete();
            $tEmployeeSubmission->dpermit()->delete();
            $tEmployeeSubmission->dblockleavepermit()->delete();
            $tEmployeeSubmission->dovertime()->delete();

            $tEmployeeSubmission->approver()->each(function ($approver) {
                $approver->delete(); // <-- direct deletion
            });

            //delete attachment
            $tEmployeeSubmission->attachment()->get()->each->delete();
        });

        static::created(function ($tEmployeeSubmission) {
            $employee = Employee::getWithPositionNowById($tEmployeeSubmission);
            if ($employee->emp_history->position->department['alias'] == 'BOD') {
                return;
            }

            $level = null;
            $idSubmissionType = $tEmployeeSubmission->id_submission_type;
            $appConfig = AppConfig::first();
            $submissionTypeLvl = [
                'LSM' => 'leave_lvl',
                'PSM' => 'permit_lvl',
                'BLSM' => 'permit_lvl',
                'OSM' => 'permit_lvl',
            ];

            $refSubmissionType = Ref_Submission_Type::find($idSubmissionType);
            if ($refSubmissionType) $level = $appConfig[$submissionTypeLvl[$refSubmissionType->alias]];
            if ($level) {
                // $employeeLevel = EmployeeLevel::where('id_employee', $tEmployeeSubmission->id_employee)->first();
                // $approver = $employeeLevel->ancestors->pluck('id_employee');
                $positionLevel = PositionLevel::getAncestorsDescendantsByIdEmployee($tEmployeeSubmission->id_employee);
                $getEmployeeHistory = PositionLevel::getEmployeeHistory($tEmployeeSubmission->id_employee);
                if ($positionLevel) {
                    $ancestors = $positionLevel->ancestors->pluck('position.positions_now.*')->collapse();
                    $ancestors = $ancestors->filter(fn ($ancestor) => $ancestor->branch_scope ? in_array($getEmployeeHistory['employee_branch']->id, $ancestor->branch_scope) : true);
                    $approver = $ancestors->pluck('id_employee');
                    $index = 0;
                    foreach ($approver->toArray() as $value) {
                        $arrayApprover = [
                            'id_submission'         => $tEmployeeSubmission->id,
                            'id_employee'           => $value,
                            'idx'                   => $index + 1,
                            'status'                => 'edit',
                        ];
                        if (
                            $index + 1 == $level
                        ) {
                            if ($value) {
                                DSubmissionApproval::create($arrayApprover);
                                $index++;
                            }
                        } else if ($index < $level) {
                            if ($value) DSubmissionApproval::create($arrayApprover);
                            $index++;
                        }
                    }
                }
            }
        });
    }
}
