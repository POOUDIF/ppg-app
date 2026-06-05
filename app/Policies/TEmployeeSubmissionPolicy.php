<?php

namespace App\Policies;

use App\Models\DSubmissionApproval;
use App\Models\Employee;
use App\Models\EmployeeLevel;
use App\Models\PositionLevel;
use App\Models\TEmployeeSubmission;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TEmployeeSubmissionPolicy
{
    use HandlesAuthorization;

    public function view(User $user, TEmployeeSubmission $tEmployeeSubmission)
    {
        // dd($tEmployeeSubmission);
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $tEmployeeSubmission->id_employee);
            }
            return true;
        }
    }

    public function viewAny(User $user, Int $subordinate = null)
    {
        $role = ['user', 'admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                if ($subordinate) {
                    $positionLevel = PositionLevel::getAncestorsDescendantsByIdEmployee($user->id_employee);
                    if (!$positionLevel) return false;
                    return $positionLevel->descendants->pluck('position.positions_now.*.id_employee')->collapse()->contains(fn ($id_employee) => $id_employee === $subordinate);

                    // $employeeLevel = EmployeeLevel::where('id_employee',  $user->id_employee)->first();
                    // return $employeeLevel->ancestors->contains(
                    //     function ($value) use ($subordinate) {
                    //         return $value->id_employee === $subordinate;
                    //     }
                    // );
                }
                return true;
            }
            return true;
        }
    }

    public function viewAnyList(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function profileViewAny(User $user)
    {
        $role = ['user', 'admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function create(User $user)
    {
        $role = ['user'];
        return in_array($user->roles, $role);
    }

    public function createLeaveBOD(User $user, Int $id_employee = null)
    {
        $role = ['super', 'admin', 'user'];

        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                $employee = Employee::where('id', $id_employee)->with(['position_now' => function ($position_now) {
                    return $position_now->with(['position' => function ($position) {
                        return $position->with('department');
                    }]);
                }])->first();

                if ($employee->position_now->position->department->alias == 'BOD') {
                    return true;
                }
                return false;
            } else {
                return true;
            }
            return false;
        }
        return false;
    }

    public function action(User $user)
    {
        $role = ['user'];
        return in_array($user->roles, $role);
    }

    public function sendDraft(User $user, TEmployeeSubmission $tEmployeeSubmission)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $tEmployeeSubmission->id_employee);
            }
            return true;
        }
    }
    public function update(User $user, TEmployeeSubmission $tEmployeeSubmission)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $tEmployeeSubmission->id_employee);
            }
            return true;
        }
    }

    public function delete(User $user, TEmployeeSubmission $tEmployeeSubmission)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $tEmployeeSubmission->id_employee);
            }
            return true;
        }
    }

    public function propose(User $user, TEmployeeSubmission $tEmployeeSubmission)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $tEmployeeSubmission->id_employee);
            }
            return true;
        }
    }
    public function approving(User $user, DSubmissionApproval $dSubmissionApproval)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $dSubmissionApproval->id_employee);
            }
            return true;
        }
    }

    public function detailApprover(User $user, TEmployeeSubmission $tEmployeeSubmission)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                if ($tEmployeeSubmission->approvers) {
                    $tEmployeeSubmission->approvers->contains('id_employee', $user->id_employee);
                }
            }
            return true;
        }
    }
}
