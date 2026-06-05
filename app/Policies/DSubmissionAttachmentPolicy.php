<?php

namespace App\Policies;

use App\Models\DSubmissionAttachment;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DSubmissionAttachmentPolicy
{
    use HandlesAuthorization;

    protected $administrator = ['admin', 'super'];

    public function attachSubmission(User $user, DSubmissionAttachment $dSubmissionAttachment)
    {

        // return true if admin
        if (in_array($user->roles, $this->administrator)) return true;
        $pluckedidemployee = $dSubmissionAttachment->tEmployeeSubmision->approvers->pluck('id_employee');
        $pluckedidemployee->push($dSubmissionAttachment->tEmployeeSubmision->id_employee);
        return $pluckedidemployee->contains($user->employee->id);
    }
}
