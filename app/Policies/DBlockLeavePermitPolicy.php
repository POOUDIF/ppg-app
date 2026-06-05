<?php

namespace App\Policies;

use App\DBlockLeavePermit;
use App\Models\DSubmissionApproval;
use App\Models\TEmployeeSubmission;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DBlockLeavePermitPolicy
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
        $role = ['user'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\User  $user
     * @param  \App\DBlockLeavePermit  $dBlockLeavePermit
     * @return mixed
     */
    public function view(User $user)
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
        $role = ['user'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\DBlockLeavePermit  $dBlockLeavePermit
     * @return mixed
     */
    public function update(User $user)
    {
        //
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\DBlockLeavePermit  $dBlockLeavePermit
     * @return mixed
     */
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

    public function propose(User $user, $tEmployeeSubmission)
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
}
