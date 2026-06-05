<?php

namespace App\Policies;

use App\Models\DEmployeeWarningLetter;
use App\Models\Employee;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DEmployeeWarningLetterPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        //
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function viewEmployee(User $user, Employee $employee)
    {
        $role = ['admin', 'super', 'user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $employee->id);
            }
            return true;
        }
    }

    public function previewEditEmailPunishment(User $user)
    {
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function previewEmailPunishment(User $user, DEmployeeWarningLetter $dEmployeeWarningLetter)
    {
        $role = ['admin', 'super', 'user'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $dEmployeeWarningLetter->id_employee);
            }
            return true;
        }
    }

    public function create(User $user)
    {
        //
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function update(User $user)
    {
        //
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function delete(User $user)
    {
        //
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function deleteChecked(User $user)
    {
        //
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function publish(User $user)
    {
        //
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }

    public function publishChecked(User $user)
    {
        //
        $role = ['admin', 'super'];
        return in_array($user->roles, $role);
    }
}
