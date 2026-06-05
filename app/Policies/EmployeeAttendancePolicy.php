<?php

namespace App\Policies;

use App\Models\DEmployeeAttendance;
use App\Models\Employee;
use App\Models\EmployeeLevel;
use App\Models\PositionLevel;
use App\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeAttendancePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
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
                    // return $employeeLevel->descendants->contains(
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

    public function viewApprovalAny(User $user)
    {
        $role = ['user'];
        return in_array($user->roles, $role);
    }

    public function export(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function viewListRandom(User $user)
    {
        $role = ['user'];
        $employeesBod = Employee::getEmployeesBOD();
        return in_array($user->roles, $role) && $employeesBod->contains('id', $user->id_employee);
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\User  $user
     * @param  \App\EmployeeAttachment  $employeeAttachment
     * @return mixed
     */
    public function profileViewAny(User $user)
    {
        $role = ['user'];
        return in_array($user->roles, $role);
    }


    public function adminViewAny(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function checkInOut(User $user)
    {
        $role = ['user'];
        return in_array($user->roles, $role);
    }

    public function requestUpdate(User $user, DEmployeeAttendance $dEmployeeAttendance)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            return $user->id_employee == $dEmployeeAttendance->id_employee;
        }
    }

    public function approval(User $user, DEmployeeAttendance $dEmployeeAttendance)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            $positionLevel = PositionLevel::getChildrens(auth()->user()->id_employee);
            if (!$positionLevel) return false;
            $children = collect([]);
            $arrayFiltered = filterFirstDescendantPositions($positionLevel->descendants->toArray(), 1);
            if ($arrayFiltered) $children = $arrayFiltered->pluck('id_employee');
            return $children->contains(fn ($id_employee) => $id_employee === $dEmployeeAttendance->id_employee);
        }
    }

    public function activation(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function attachment(User $user, DEmployeeAttendance $employeeAttendance, Int $subordinate = null)
    {
        $role = ['user', 'admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                if ($subordinate) {
                    $positionLevel = PositionLevel::getAncestorsDescendantsByIdEmployee($user->id_employee);
                    if (!$positionLevel) return false;
                    return $positionLevel->descendants->pluck('position.positions_now.*.id_employee')->collapse()->contains(fn ($id_employee) => $id_employee === $subordinate);

                    // $employeeLevel = EmployeeLevel::where('id_employee',  $user->id_employee)->first();
                    // return $employeeLevel->descendants->contains(
                    //     function ($value) use ($subordinate) {
                    //         return $value->id_employee === $subordinate;
                    //     }
                    // );
                }
                return $user->id_employee == $employeeAttendance->id_employee;
            }
            return true;
        }
    }

    public function viewReport(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }
}
