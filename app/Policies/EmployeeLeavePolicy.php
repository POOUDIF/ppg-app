<?php

namespace App\Policies;

use App\Models\DLeave;
use App\Models\DSubmissionApproval;
use App\Models\TEmployeeSubmission;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeLeavePolicy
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

    public function actionHandover(User $user, DLeave $dLeave)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $dLeave->handover);
            }
            return true;
        }
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\User  $user
     * @param  \App\DLeave  $dLeave
     * @return mixed
     */
    public function viewDetailApproval(User $user, TEmployeeSubmission $submission)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $submission->approver->id_employee);
            }
            return true;
        }
    }

    public function view(User $user)
    {
        $role = ['user', 'admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function viewReport(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can create models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function create(User $user)
    {
        $role = ['user', 'admin'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\DLeave  $dLeave
     * @return mixed
     */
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

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\DLeave  $dLeave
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

    public function propose(User $user, $submission)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $submission->id_employee);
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
