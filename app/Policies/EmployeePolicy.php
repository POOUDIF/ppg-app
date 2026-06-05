<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\EmployeeLevel;
use App\Models\PositionLevel;
use App\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user, Int $subordinate = null)
    {
        $role = ['user', 'admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                if ($subordinate) {
                    $positionLevel = PositionLevel::getAncestorsDescendantsByIdEmployee($user->id_employee);
                    if (!$positionLevel) return false;
                    return $positionLevel->descendants->pluck('position.positions_now.*.id_employee')->collapse()->contains(fn($id_employee) => $id_employee === $subordinate);
                    // $level = EmployeeLevel::where('id_employee', $user->id_employee)->first();

                    // if (!$level) return false;

                    // return $level->descendants->contains(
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

    public function profileView(User $user)
    {
        $role = ['user'];
        return in_array($user->roles, $role);
    }

    public function view(User $user, Employee $employee)
    {

        $role = ['user', 'admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                if ($employee) {
                    $positionLevel = PositionLevel::getAncestorsDescendantsByIdEmployee($user->id_employee);
                    if (!$positionLevel) return false;
                    return $positionLevel->descendants->pluck('position.positions_now.*.id_employee')->collapse()->contains(fn($id_employee) => $id_employee === $employee->id);
                    // $level = EmployeeLevel::where('id_employee', $user->id_employee)->first();

                    // if (!$level) return false;

                    // return $level->descendants->contains(
                    //     function ($value) use ($employee) {
                    //         return $value->id_employee === $employee->id;
                    //     }
                    // );
                }
                return true;
            }
            if ($user->roles === 'admin' && $user->id_branch) {
                if (isset($employee->latest_position) && $employee->latest_position->id_branch !== null) {
                    return $employee->latest_position->id_branch === $user->id_branch || $employee->id_branch === $user->id_branch;
                }
                return false;
            }
            return true;
        }
    }

    public function importExcel(User $user)
    {
        $role = ['admin', 'super'];
        if ($user->roles === 'admin' && $user->id_branch) {
            return false;
        }
        return in_array($user->roles, $role);
    }

    public function exportExcel(User $user, $id_branch = null)
    {
        $role = ['admin', 'super'];

        if ($user->roles === 'admin' && $user->id_branch) {
            return $user->id_branch == $id_branch;
        }

        return in_array($user->roles, $role);
    }

    public function action(User $user)
    {
        $role = ['user', 'admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function create(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function update(User $user, Employee $employee)
    {
        $role = ['user', 'admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $employee->id) && (!$user->config || is_null($user->config->limit_edit) || Carbon::now() <= $user->config->limit_edit);
            }
            if ($user->roles === 'admin' && $user->id_branch) {
                if (isset($employee->latest_position) && $employee->latest_position->id_branch !== null) {
                    return $employee->latest_position->id_branch === $user->id_branch || $employee->id_branch === $user->id_branch;
                }
                return false;
            }
            return true;
        }
    }

    public function terminate(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function delete(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function viewLog(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }
}
