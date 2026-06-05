<?php

namespace App\Policies;

use App\Models\EmployeeDevice;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeDevicePolicy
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
        $role = ['super'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can CRUD models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function action(User $user)
    {
        $role = ['super'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can CRUD models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function viewUserApi(User $user)
    {
        $role = ['user'];
        return in_array($user->roles, $role);
    }
}
