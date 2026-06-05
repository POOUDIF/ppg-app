<?php

namespace App\Policies;

use App\Models\RefWorkingHour;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class RefWorkingHourPolicy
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
        //
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\User  $user
     * @param  \App\RefWorkingHour  $refWorkingHour
     * @return mixed
     */
    public function view(User $user, RefWorkingHour $refWorkingHour)
    {
        //
    }

    /**
     * Determine whether the user can create models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function create(User $user)
    {
        //
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\RefWorkingHour  $refWorkingHour
     * @return mixed
     */
    public function update(User $user)
    {
        //
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\RefWorkingHour  $refWorkingHour
     * @return mixed
     */
    public function delete(User $user)
    {
        //
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param  \App\User  $user
     * @param  \App\RefWorkingHour  $refWorkingHour
     * @return mixed
     */
    public function restore(User $user, RefWorkingHour $refWorkingHour)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\RefWorkingHour  $refWorkingHour
     * @return mixed
     */
    public function forceDelete(User $user, RefWorkingHour $refWorkingHour)
    {
        //
    }
}
