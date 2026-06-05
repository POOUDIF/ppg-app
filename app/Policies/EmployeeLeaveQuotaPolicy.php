<?php

namespace App\Policies;

use App\Models\DEmployeeLeaveQuota;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeLeaveQuotaPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function viewAny(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\DEmployeeLeaveQuota  $dEmployeeLeaveQuota
     * @return mixed
     */
    public function update(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function filterByBranch(User $user)
    {
        $role = ['admin', 'super'];
        // return false user cabang
        if ($user->roles == 'admin' && $user->id_branch) {
            return false;
        }
        return in_array($user->roles, $role);
    }

    public function filterByDepartment(User $user)
    {
        $role = ['admin', 'super'];
        // return false user cabang
        if ($user->roles == 'admin' && $user->id_branch) {
            return false;
        }
        return in_array($user->roles, $role);
    }
}
