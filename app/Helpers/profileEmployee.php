<?php

use App\Models\DDeductMassLeave;
use App\Models\DEmployeeAttendance;
use App\Models\DEmployeeLeaveQuota;
use App\Models\DPermit;
use App\Models\Ref_Submission_Type;
use App\Models\RefHoliday;
use App\Models\TEmployeeSubmission;
use Carbon\Carbon;

function getIdEmployee($id_employee)
{
    if (!$id_employee && auth()->user()->roles == 'user')
        return $id_employee = auth()->user()->id_employee;
}


function getEmployeeLeaveQuotas(Int $idEmployee, Carbon $currentDate = null, $orderOldest = true)
{
    if (!$currentDate)
        $currentDate = Carbon::now();
    $refSubmission = Ref_Submission_Type::where('alias', 'LSM')->first();
    // jika quota annual leave periode sebelumnya diekstensi
    $defaultEmpLeaveQuota = (object)[
        'id' => null,
        'bl_quota' => 0,
        'quota'    => 0,
        'is_special'    => false,
        'start_date' => Carbon::parse('0000-00-00'),
        'expired_date' => Carbon::parse(
            '0000-00-00'
        ),
    ];
    // maka quota yang digunakan adalah periode sebelumnya
    $dEmployeeLeaveQuota = DEmployeeLeaveQuota::getLeaveQuotaByIdEmployee($idEmployee, $currentDate);
    ($orderOldest) ? $dEmployeeLeaveQuota->oldest() : $dEmployeeLeaveQuota->latest();
    $empLeaveQuota = $dEmployeeLeaveQuota->first() ?? $defaultEmpLeaveQuota;

    $currentLeaveOutsideDependent = TEmployeeSubmission::getCurrentLeaveOutsideDependents($idEmployee);
    $used_annual_leave_now = TEmployeeSubmission::getUsedLeaveNow($refSubmission->id, $idEmployee, 'AL', $empLeaveQuota->id);
    $used_block_leave = TEmployeeSubmission::getUsedBlockLeave($refSubmission->id, $idEmployee, $empLeaveQuota);
    $used_unlock_block_leave_approved = TEmployeeSubmission::getUsedUnlockBlockLeaveNow(Ref_Submission_Type::where('alias', 'BLSM')->first()->id, $idEmployee, $empLeaveQuota, 'approve');
    $used_unlock_block_leave_progress = TEmployeeSubmission::getUsedUnlockBlockLeaveNow(Ref_Submission_Type::where('alias', 'BLSM')->first()->id, $idEmployee, $empLeaveQuota, ['edit', 'reject']);
    $used_maternity_leave_now = TEmployeeSubmission::getUsedLeaveNow($refSubmission->id, $idEmployee, 'ML');
    $used_mass_leave = DDeductMassLeave::getUsedMassLeaveProfile($empLeaveQuota);
    $used_cut_leave_annual_permit = (int) DPermit::getCutLeaveAnnual($idEmployee, $empLeaveQuota, $currentDate->isoFormat('YYYY-MM-DD'))->sum('use_cut_leave');
    $used_cut_leave_annual_permit_profile = (int) DPermit::getCutLeaveAnnual($idEmployee, $empLeaveQuota)->sum('use_cut_leave');
    $unpaid_leave_permit = DPermit::getUnpaidLeaveMonthNow($idEmployee);
    // $getCutLeaveAnnual = DEmployeeAttendance::getCutLeaveAnnual($idEmployee);
    // $used_cut_leave_annual_attendance = $getCutLeaveAnnual['absent'];
    // $used_cut_leave_annual_in_row_attendance = $getCutLeaveAnnual['absent_in_row'];
    $getUnpaidLeaveAttendance = DEmployeeAttendance::getUnpaidLeaveMonthNow($idEmployee);
    $unpaid_leave_attendance = $getUnpaidLeaveAttendance['unpaid_absent'];
    $unpaid_leave_in_row_attendance = $getUnpaidLeaveAttendance['unpaid_absent_in_row'];

    $remainBlockLeave = $empLeaveQuota->bl_quota - $used_unlock_block_leave_progress;
    $remainAnnualQuotas = $empLeaveQuota->quota + $used_unlock_block_leave_approved - ($empLeaveQuota->bl_quota + $used_annual_leave_now + $used_mass_leave + $used_cut_leave_annual_permit);
    $remainAnnualQuotasProfile = $empLeaveQuota->quota + $used_unlock_block_leave_approved - ($empLeaveQuota->bl_quota + $used_annual_leave_now + $used_mass_leave + $used_cut_leave_annual_permit_profile);

    //jika semua quota annual leave periode sebelumnya yang diekstensi sudah digunakan
    //maka quota yang digunakan adalah periode terkini
    if (($remainAnnualQuotasProfile <= 0 && ($used_block_leave != null)) || ($remainAnnualQuotasProfile <= 0 && $empLeaveQuota->is_special)) {
        $empLeaveQuota = DEmployeeLeaveQuota::getLeaveQuotaByIdEmployee($idEmployee)->latest()->first();
        $used_annual_leave_now = TEmployeeSubmission::getUsedLeaveNow($refSubmission->id, $idEmployee, 'AL', $empLeaveQuota->id);
        $used_mass_leave = DDeductMassLeave::getUsedMassLeaveProfile($empLeaveQuota);
        $used_cut_leave_annual_permit = (int) DPermit::getCutLeaveAnnual($idEmployee, $empLeaveQuota, $currentDate->isoFormat('YYYY-MM-DD'))->sum('use_cut_leave');
        $used_cut_leave_annual_permit_profile = (int) DPermit::getCutLeaveAnnual($idEmployee, $empLeaveQuota)->sum('use_cut_leave');
        $used_unlock_block_leave_approved = TEmployeeSubmission::getUsedUnlockBlockLeaveNow(Ref_Submission_Type::where('alias', 'BLSM')->first()->id, $idEmployee, $empLeaveQuota, 'approve');
        $used_unlock_block_leave_progress = TEmployeeSubmission::getUsedUnlockBlockLeaveNow(Ref_Submission_Type::where('alias', 'BLSM')->first()->id, $idEmployee, $empLeaveQuota, ['edit', 'reject']);
        $remainBlockLeave = $empLeaveQuota->bl_quota - $used_unlock_block_leave_progress;
        $remainAnnualQuotas = $empLeaveQuota->quota + $used_unlock_block_leave_approved - ($empLeaveQuota->bl_quota + $used_annual_leave_now + $used_mass_leave + $used_cut_leave_annual_permit);
        $remainAnnualQuotasProfile = $empLeaveQuota->quota + $used_unlock_block_leave_approved - ($empLeaveQuota->bl_quota + $used_annual_leave_now + $used_mass_leave + $used_cut_leave_annual_permit_profile);
    }
    // $remainAnnualQuotas = $empLeaveQuota->quota + $used_unlock_block_leave_approved - ($empLeaveQuota->bl_quota + $used_annual_leave_now + $used_mass_leave + $used_cut_leave_annual_permit + $used_cut_leave_annual_attendance + $used_cut_leave_annual_in_row_attendance);
    // $remainAnnualQuotasProfile = $empLeaveQuota->quota + $used_unlock_block_leave_approved - ($empLeaveQuota->bl_quota + $used_annual_leave_now + $used_mass_leave + $used_cut_leave_annual_permit_profile + $used_cut_leave_annual_attendance + $used_cut_leave_annual_in_row_attendance);

    return [
        'empLeaveQuota' => $empLeaveQuota,
        'currentLeaveOutsideDependent' => $currentLeaveOutsideDependent,
        'used_annual_leave_now' => $used_annual_leave_now,
        'used_block_leave' => $used_block_leave,
        'used_unlock_block_leave_approved' => $used_unlock_block_leave_approved,
        'used_unlock_block_leave_progress' => $used_unlock_block_leave_progress,
        'used_maternity_leave_now' => $used_maternity_leave_now,
        'used_mass_leave' => $used_mass_leave,
        'used_cut_leave_annual_permit' => $used_cut_leave_annual_permit,
        'used_cut_leave_annual_permit_profile' => $used_cut_leave_annual_permit_profile,
        'unpaid_leave_permit' => $unpaid_leave_permit,
        // 'used_cut_leave_annual_attendance' => $used_cut_leave_annual_attendance,
        // 'used_cut_leave_annual_in_row_attendance' => $used_cut_leave_annual_in_row_attendance,
        'unpaid_leave_attendance' => $unpaid_leave_attendance,
        'unpaid_leave_in_row_attendance' => $unpaid_leave_in_row_attendance,
        'remainBlockLeave' => $remainBlockLeave,
        'remainAnnualQuotas' => $remainAnnualQuotas,
        'remainAnnualQuotasProfile' => $remainAnnualQuotasProfile,
    ];
}
