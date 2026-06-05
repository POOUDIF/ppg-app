<?php

namespace App\Policies;

use App\AppConfig;
use App\Models\DEmployeeAgenda;
use App\Models\Employee;
use App\Models\PositionLevel;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeAgendaPolicy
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
        $appConfig = AppConfig::all();
        return (in_array($user->employee->position_now->id_branch, $appConfig[0]->agenda_branch_rule));
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\User  $user
     * @param  \App\DEmployeeAgenda  $dEmployeeAgenda
     * @return mixed
     */
    public function view(Employee $employee)
    {
        return ($employee->position_now->id_branch != 1);
    }

    public function show(User $user, Employee $employee)
    {
        $role = ['user', 'admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                if ($employee) {
                    if ($user->id_employee === $employee->id) return true;
                    $idPosition = $user->employee->position_now->position->id;
                    $appConfig = AppConfig::first();
                    // dd($idPosition, $appConfig->agenda_position_rule);
                    if (in_array($idPosition, $appConfig->agenda_position_rule)) {
                        return true;
                    }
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

    /**
     * Determine whether the user can create models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function create(User $user)
    {
        $role = ['user'];
        $appConfig = AppConfig::all();
        if (in_array($user->roles, $role)) {
            return (in_array($user->employee->position_now->id_branch, $appConfig[0]->agenda_branch_rule));
        } else {
            return false;
        }
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\DEmployeeAgenda  $dEmployeeAgenda
     * @return mixed
     */
    public function update(User $user, DEmployeeAgenda $dEmployeeAgenda)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            return ($user->id_employee === $dEmployeeAgenda->id_employee);
        } else {
            return false;
        }
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\DEmployeeAgenda  $dEmployeeAgenda
     * @return mixed
     */
    public function delete(User $user, DEmployeeAgenda $dEmployeeAgenda)
    {
        $role = ['user'];
        if (in_array($user->roles, $role)) {
            return ($user->id_employee === $dEmployeeAgenda->id_employee);
        } else {
            return false;
        }
    }

    public function checkInOut(User $user)
    {
        $role = ['user'];
        return in_array($user->roles, $role);
    }
}
