<?php

namespace App\Policies;

use App\AppConfig;
use App\Models\DOvertime;
use App\Models\DSubmissionApproval;
use App\Models\TEmployeeSubmission;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeOvertimePolicy
{
    use HandlesAuthorization;
    protected AppConfig $appConfig;

    public function __construct()
    {
        $this->appConfig = AppConfig::first();
    }

    /**
     * Determine whether the user can view any models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function viewAny(User $user)
    {
        if ($user->roles === 'user') {
            // return $this->isOvertimeEmployeePosition();
            return true;
        } else {
            return false;
        }
    }

    public function sendDraft(User $user, TEmployeeSubmission $tEmployeeSubmission)
    {
        if ($user->roles === 'user') {
            return $this->isOvertimeEmployeePosition();
        }
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\User  $user
     * @param  \App\DOvertime  $dOvertime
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
        $role = ['admin', 'super'];
        if ($user->roles === 'user') {
            return $this->isOvertimeEmployeePosition();
        } else if ($user->roles == 'admin' && $user->id_branch) {
            return false;
        }
        return in_array($user->roles, $role);
    }

    public function viewAnyList(User $user)
    {
        $role = ['admin', 'super'];
        if ($user->roles == 'admin' && $user->id_branch) {
            return false;
        }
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
        if ($user->roles === 'user') {
            return $this->isOvertimeEmployeePosition();
        } else {
            return false;
        }
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\DOvertime  $dOvertime
     * @return mixed
     */
    public function update(User $user, TEmployeeSubmission $tEmployeeSubmission)
    {
        if ($user->roles === 'user') {
            $isOvertimeEmployeePosition = $this->isOvertimeEmployeePosition();
            return ($user->id_employee == $tEmployeeSubmission->id_employee) && $isOvertimeEmployeePosition;
        } else {
            return false;
        }
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\DOvertime  $dOvertime
     * @return mixed
     */
    public function delete(User $user, TEmployeeSubmission $tEmployeeSubmission)
    {
        if ($user->roles === 'user') {
            $isOvertimeEmployeePosition = $this->isOvertimeEmployeePosition();
            return ($user->id_employee == $tEmployeeSubmission->id_employee) && $isOvertimeEmployeePosition;
        }
    }

    public function propose(User $user, $submission)
    {
        if ($user->roles === 'user') {
            $isOvertimeEmployeePosition = $this->isOvertimeEmployeePosition();
            return ($user->id_employee == $submission->id_employee) && $isOvertimeEmployeePosition;
        }
    }

    public function approving(User $user, DSubmissionApproval $dSubmissionApproval)
    {
        if ($user->roles === 'user') {
            return ($user->id_employee == $dSubmissionApproval->id_employee);
        } else {
            return false;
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

    protected function getOvertimeEmployeePosition()
    {
        return $this->appConfig->overtime_employee_position ?? null;
    }

    protected function isOvertimeEmployeePosition()
    {
        $positionId = $this->getUserIdPosition();
        $overtimeEmployeePosition = $this->getOvertimeEmployeePosition();
        if ($overtimeEmployeePosition) {
            return in_array($positionId, $overtimeEmployeePosition);
        }
        return true;
    }

    protected function getUserIdPosition()
    {
        $data = User::getUsersEmployeeInfo();
        return $data->employee->position_now->id_position;
    }
}
