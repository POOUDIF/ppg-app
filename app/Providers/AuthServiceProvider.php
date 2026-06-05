<?php

namespace App\Providers;

use App\AppConfig;
use App\Models\Branch;
use App\Models\DBlockLeavePermit;
use App\Models\DEmployeeAgenda;
use App\Models\DEmployeeAttendance;
use App\Models\DEmployeeContract;
use App\Models\DEmployeeLeaveQuota;
use App\Models\DEmployeeWarningLetter;
use App\Models\DEmpSubAgenda;
use App\Models\Department;
use App\Models\DLeave;
use App\Models\DOvertime;
use App\Models\DPermit;
use App\Models\DSubmissionAttachment;
use App\Models\Employee;
use App\Models\EmployeeAchievement;
use App\Models\EmployeeAttachment;
use App\Models\EmployeeDepedent;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEmergencyCt;
use App\Models\EmployeeExperience;
use App\Models\EmployeeLevel;
use App\Policies\EmployeeAchievementPolicy;
use App\Policies\EmployeeAttachmentPolicy;
use App\Policies\EmployeeDepedentPolicy;
use App\Policies\EmployeeEducationPolicy;
use App\Policies\EmployeeEmergencyCtPolicy;
use App\Policies\EmployeeExperiencePolicy;
use App\Policies\EmployeeLevelPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\UserPolicy;
use App\Models\Employee_History;
use App\Models\EmployeeDevice;
use App\Models\EmployeeTraining;
use App\Models\PositionLevel;
use App\Models\Ref_Position;
use App\Models\RefAnnualPeriod;
use App\Models\Ref_Submission_Type;
use App\Models\RefBranchLocation;
use App\Models\RefHoliday;
use App\Models\RefWorkingHour;
use App\Models\TEmployeeSubmission;
use App\Models\WarningLetterCategory;
use App\Policies\AppConfigPolicy;
use App\Policies\BranchPolicy;
use App\Policies\DBlockLeavePermitPolicy;
use App\Policies\DEmployeeContractPolicy;
use App\Policies\DEmployeeWarningLetterPolicy;
use App\Policies\DEmpSubAgendaPolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\DSubmissionAttachmentPolicy;
use App\Policies\EmployeeAgendaPolicy;
use App\Policies\EmployeeAttendancePolicy;
use App\Policies\EmployeeDevicePolicy;
use App\Policies\EmployeeHistoryPolicy;
use App\Policies\EmployeeLeavePolicy;
use App\Policies\EmployeeLeaveQuotaPolicy;
use App\Policies\EmployeeOvertimePolicy;
use App\Policies\EmployeePermitPolicy;
use App\Policies\EmployeeTrainingPolicy;
use App\Policies\PositionLevelPolicy;
use App\Policies\PositionPolicy;
use App\Policies\RefHolidayPolicy;
use App\Policies\RefAnnualPeriodPolicy;
use App\Policies\RefBranchLocationPolicy;
use App\Policies\RefSubmissionTypePolicy;
use App\Policies\RefWorkingHourPolicy;
use App\Policies\TEmployeeSubmissionPolicy;
use App\Policies\WarningLetterCategoryPolicy;
use App\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        // 'App\Model' => 'App\Policies\ModelPolicy',
        Employee::class => EmployeePolicy::class,
        EmployeeAchievement::class => EmployeeAchievementPolicy::class,
        EmployeeAttachment::class => EmployeeAttachmentPolicy::class,
        EmployeeDepedent::class => EmployeeDepedentPolicy::class,
        EmployeeEducation::class => EmployeeEducationPolicy::class,
        EmployeeEmergencyCt::class => EmployeeEmergencyCtPolicy::class,
        EmployeeExperience::class => EmployeeExperiencePolicy::class,
        EmployeeLevel::class => EmployeeLevelPolicy::class,
        User::class => UserPolicy::class,
        Employee_History::class => EmployeeHistoryPolicy::class,
        EmployeeTraining::class => EmployeeTrainingPolicy::class,
        RefAnnualPeriod::class => RefAnnualPeriodPolicy::class,
        Ref_Submission_Type::class => RefSubmissionTypePolicy::class,
        DEmployeeAttendance::class => EmployeeAttendancePolicy::class,
        RefWorkingHour::class => RefWorkingHourPolicy::class,
        RefHoliday::class => RefHolidayPolicy::class,
        EmployeeDevice::class => EmployeeDevicePolicy::class,
        TEmployeeSubmission::class => TEmployeeSubmissionPolicy::class,
        DEmployeeContract::class => DEmployeeContractPolicy::class,
        RefBranchLocation::class => RefBranchLocationPolicy::class,
        AppConfig::class => AppConfigPolicy::class,
        DLeave::class => EmployeeLeavePolicy::class,
        DPermit::class => EmployeePermitPolicy::class,
        DOvertime::class => EmployeeOvertimePolicy::class,
        DBlockLeavePermit::class => DBlockLeavePermitPolicy::class,
        DSubmissionAttachment::class => DSubmissionAttachmentPolicy::class,
        DEmployeeLeaveQuota::class => EmployeeLeaveQuotaPolicy::class,
        PositionLevel::class => PositionLevelPolicy::class,
        WarningLetterCategory::class => WarningLetterCategoryPolicy::class,
        DEmployeeAgenda::class => EmployeeAgendaPolicy::class,
        DEmpSubAgenda::class => DEmpSubAgendaPolicy::class,
        DEmployeeWarningLetter::class => DEmployeeWarningLetterPolicy::class,
        Department::class => DepartmentPolicy::class,
        Ref_Position::class => PositionPolicy::class,
        Branch::class => BranchPolicy::class
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();
    }
}
