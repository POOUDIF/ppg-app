<?php

namespace App\Policies;

use App\Models\EmployeeLevel;
use App\Models\PositionLevel;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PositionLevelPolicy
{
    use HandlesAuthorization;

    public function view(User $user)
    {
        $role = ['admin', 'super'];
        if (in_array($user->roles, $role)) {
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
                }
                return true;
            }
            return true;
        }
    }

    public function profileViewAny(User $user)
    {
        $role = ['user'];
        return in_array($user->roles, $role);
    }

    public function create(User $user)
    {
        //
        $roles = ['admin', 'super'];
        return in_array($user->roles, $roles);
    }

    public function update(User $user, PositionLevel $employeeLevel)
    {
        //
        $roles = ['admin', 'super'];
        return in_array($user->roles, $roles);
    }

    public function delete(User $user, PositionLevel $employeeLevel)
    {
        //
        $roles = ['admin', 'super'];
        return in_array($user->roles, $roles);
    }

    public function restore(User $user, PositionLevel $employeeLevel)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\EmployeeLevel  $employeeLevel
     * @return mixed
     */
    public function forceDelete(User $user, PositionLevel $employeeLevel)
    {
        //
    }
}
