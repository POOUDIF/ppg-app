<?php

namespace App\Policies;

use App\AppConfig;
use App\Models\DEmployeeAgenda;
use App\Models\DEmpSubAgenda;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DEmpSubAgendaPolicy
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
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\User  $user
     * @param  \App\DEmpSubAgenda  $dEmpSubAgenda
     * @return mixed
     */
    public function view(User $user, DEmpSubAgenda $dEmpSubAgenda)
    {
        //
    }

    /**
     * Determine whether the user can create models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function create(User $user, DEmployeeAgenda $DEmployeeAgenda)
    {
        $role = ['user'];
        $appConfig = AppConfig::all();
        if (in_array($user->roles, $role)) {
            return (in_array($user->employee->position_now->id_branch, $appConfig[0]->agenda_branch_rule) && ($user->id_employee === $DEmployeeAgenda->id_employee));
        } else {
            return false;
        }
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\DEmpSubAgenda  $dEmpSubAgenda
     * @return mixed
     */
    public function update(User $user, DEmpSubAgenda $dEmpSubAgenda)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            $dEmployeeAgenda = DEmployeeAgenda::where('id', $dEmpSubAgenda->id_emp_agenda)->first();
            return ($user->id_employee === $dEmployeeAgenda->id_employee);
        } else {
            return false;
        }
    }

    public function resync(User $user, DEmpSubAgenda $dEmpSubAgenda)
    {
        if ($user->roles === 'user') {
            $dEmployeeAgenda = DEmployeeAgenda::where('id', $dEmpSubAgenda->id_emp_agenda)->first();
            return $user->id_employee === $dEmployeeAgenda->id_employee;
        }
        return true;
    }

    public function checkInOut(User $user, DEmpSubAgenda $dEmpSubAgenda)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            $dEmployeeAgenda = DEmployeeAgenda::where('id', $dEmpSubAgenda->id_emp_agenda)->first();
            return ($user->id_employee === $dEmployeeAgenda->id_employee);
        } else {
            return false;
        }
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\DEmpSubAgenda  $dEmpSubAgenda
     * @return mixed
     */
    public function delete(User $user, DEmployeeAgenda $employeeAgenda)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            return ($user->id_employee === $employeeAgenda->id_employee);
        } else {
            return false;
        }
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param  \App\User  $user
     * @param  \App\DEmpSubAgenda  $dEmpSubAgenda
     * @return mixed
     */
    public function restore(User $user, DEmpSubAgenda $dEmpSubAgenda)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\DEmpSubAgenda  $dEmpSubAgenda
     * @return mixed
     */
    public function forceDelete(User $user, DEmpSubAgenda $dEmpSubAgenda)
    {
        //
    }
}
