<?php

namespace App\Policies;

use App\Models\EmployeeAttachment;
use App\Models\EmployeeLevel;
use App\Models\PositionLevel;
use App\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeAttachmentPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function viewAny(User $user, Int $subordinate = null)
    {
        $role = ['user', 'admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                if ($subordinate) {
                    $positionLevel = PositionLevel::getAncestorsDescendantsByIdEmployee($user->id_employee);
                    if (!$positionLevel) return false;
                    return $positionLevel->descendants->pluck('position.positions_now.*.id_employee')->collapse()->contains(fn ($id_employee) => $id_employee === $subordinate);

                    // $employeeLevel = EmployeeLevel::where('id_employee',  $user->id_employee)->first();
                    // return $employeeLevel->descendants->contains(
                    //     function ($value) use ($subordinate) {
                    //         return $value->id_employee === $subordinate;
                    //     }
                    // );
                }
                return true;
            }
            return true;
        }
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\User  $user
     * @param  \App\EmployeeAttachment  $employeeAttachment
     * @return mixed
     */
    public function profileViewAny(User $user)
    {
        //
        $role = ['user'];
        return in_array($user->roles, $role);
    }

    /**
     * Determine whether the user can create models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function create(User $user, Int $id_employee)
    {
        $role = ['admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $id_employee) && (!$user->config || is_null($user->config->limit_edit) || Carbon::now() <= $user->config->limit_edit);
            }
            return true;
        }
    }

    public function action(User $user, Int $id_employee)
    {
        $role = ['admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $id_employee) && (!$user->config || is_null($user->config->limit_edit) || Carbon::now() <= $user->config->limit_edit);
            }
            return true;
        }
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\EmployeeAttachment  $employeeAttachment
     * @return mixed
     */
    public function update(User $user, EmployeeAttachment $employeeAttachment)
    {
        // di admin
        // semua achievement bisa diupdate
        // khusus untuk user profile hanya dia sendiri
        $role = ['admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $employeeAttachment->id_employee) && (!$user->config || is_null($user->config->limit_edit) || Carbon::now() <= $user->config->limit_edit);
            }
            return true;
        }
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\EmployeeAttachment  $employeeAttachment
     * @return mixed
     */
    public function delete(User $user, EmployeeAttachment $employeeAttachment)
    {
        // di admin
        // semua achievement bisa diupdate
        // khusus untuk user profile hanya dia sendiri
        $role = ['admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                return ($user->id_employee == $employeeAttachment->id_employee) && (!$user->config || is_null($user->config->limit_edit) || Carbon::now() <= $user->config->limit_edit);
            }
            return true;
        }
    }

    public function download(User $user, EmployeeAttachment $employeeAttachment, Int $subordinate = null)
    {
        $role = ['user', 'admin', 'super'];
        if (in_array($user->roles, $role)) {
            if ($user->roles === 'user') {
                if ($subordinate) {
                    $positionLevel = PositionLevel::getAncestorsDescendantsByIdEmployee($user->id_employee);
                    if (!$positionLevel) return false;
                    return $positionLevel->descendants->pluck('position.positions_now.*.id_employee')->collapse()->contains(fn ($id_employee) => $id_employee === $subordinate);

                    // $employeeLevel = EmployeeLevel::where('id_employee',  $user->id_employee)->first();
                    // return $employeeLevel->descendants->contains(
                    //     function ($value) use ($subordinate) {
                    //         return $value->id_employee === $subordinate;
                    //     }
                    // );
                }
                return $user->id_employee == $employeeAttachment->id_employee;
            }
            return true;
        }
    }
}
