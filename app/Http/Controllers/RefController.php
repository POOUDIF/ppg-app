<?php

namespace App\Http\Controllers;

use App\Http\Resources\EmployeeSelectResource;
use App\Http\Resources\RefBranchResource;
use App\Http\Resources\RefDepartmentResource;
use App\Http\Resources\RefAnnualPeriodResource;
use App\Http\Resources\RefOvertimeTypeResource;
use App\Http\Resources\RefPermitTypeResource;
use App\Http\Resources\RefPositionResource;
use App\Http\Resources\RefTitleResource;
use App\Http\Resources\RefWorkingHourOptResource;
use App\Http\Resources\RefWorkingHourResource;
use App\Models\Branch;
use App\Models\DEmployeeLeaveQuota;
use App\Models\Department;
use App\Models\DSubmissionAttachment;
use App\Models\Employee;
use App\Models\EmployeeLevel;
use App\Models\PositionLevel;
use App\Models\Ref_Position;
use App\Models\Ref_Submission_Type;
use App\Models\RefAnnualPeriod;
use App\Models\Ref_Title;
use App\Models\RefLeaveType;
use App\Models\RefOvertimeType;
use App\Models\RefPermitType;
use App\Models\RefWorkingHour;
use App\Models\RefWorkingHourOpt;
use App\Models\TEmployeeSubmission;
use App\Models\WarningLetterCategory;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use phpDocumentor\Reflection\Types\Boolean;

class RefController extends Controller
{
    public function getTitle()
    {
        return RefTitleResource::collection(Ref_Title::all());
    }

    public function getBranch()
    {
        return RefBranchResource::collection(Branch::where('branch_name', '!=', 'NULL')->orderBy('branch_name', 'asc')->get());
    }

    public function getDepartment()
    {
        return RefDepartmentResource::collection(Department::where('department_name', '!=', 'NULL')->orderBy('department_name', 'asc')->get());
    }

    public function getPosition()
    {
        return RefPositionResource::collection(Ref_Position::all());
    }
    public function getPositionSelectLevel()
    {
        return RefPositionResource::collection(Ref_Position::whereNotIn('id', PositionLevel::all('id_position'))->get());
    }

    public function getAllEmployee()
    {
        return EmployeeSelectResource::collection(Employee::where('id', '!=', auth()->user()->id_employee)->whereNull('terminated_at')->where('non_employee', false)->get());
    }

    public function getAllEmployeeWithDescendants()
    {
        $employees = Employee::where('id', '!=', auth()->user()->id_employee)->whereNull('terminated_at')->where('non_employee', false);
        $level = PositionLevel::getAncestorsDescendantsByIdEmployee(auth()->user()->id_employee);
        // $level = EmployeeLevel::where('id_employee', auth()->user()->id_employee)->first();
        $employees->whereIn('id', ($level) ? [...$level->descendants->pluck('position.positions_now.*.id_employee')->collapse(), ...$level->siblings->pluck('position.positions_now.*.id_employee')->collapse(), ...$level->position->positions_now->pluck('id_employee')] : []);
        // $employees->whereIn('id', [...$level->children->pluck('id_employee'), ...$level->siblings->pluck('id_employee')]);
        return EmployeeSelectResource::collection($employees->get());
    }

    public function getAllEmployeeBOD()
    {
        return Employee::getEmployeesBOD();
    }

    public function getAnnualPeriodByDate($date)
    {
        $dataType =
            RefAnnualPeriodResource::collection(RefAnnualPeriod::where('start_date', '<', $date)->where('expired_date', '>', $date)->get());

        return $dataType;
    }

    public function getAnnualPeriod()
    {
        $dataType =
            RefAnnualPeriodResource::collection(RefAnnualPeriod::where('year', '>=', CarbonImmutable::now()->subYear()->year)->get());

        return $dataType;
    }

    public function getLeaveQuotaByIdEmployee($id_employee)
    {
        $dataEmpLeaveQuota = DEmployeeLeaveQuota::getLeaveQuotaByIdEmployee($id_employee)->get();
        return $dataEmpLeaveQuota;
    }

    public function getLeaveType(Request $request)
    {
        if ($request->gender == 'L' || $request->monthOfWork < 12) {
            $dataType = RefLeaveType::where('alias', '<>', 'ML')->get();
            return $dataType;
        }
        $dataType = RefLeaveType::get();
        return $dataType;
    }

    public function getPermitType()
    {
        return RefPermitTypeResource::collection(RefPermitType::get());
    }

    public function getOvertimeType()
    {
        return RefOvertimeTypeResource::collection(RefOvertimeType::get());
    }

    public function getWorkingHourOpt()
    {
        return RefWorkingHourOptResource::collection(RefWorkingHourOpt::all());
    }

    public function getWorkingHour()
    {
        return RefWorkingHourResource::collection(RefWorkingHour::all());
    }

    public function getWorkingHourActive()
    {
        return RefWorkingHourResource::collection(RefWorkingHour::where('active', true)->get());
    }

    public function getAttachment($id_submission)
    {
        return DSubmissionAttachment::where('id_submission', $id_submission)->first();
    }

    public function getWarningLetterCategories()
    {
        return RefWorkingHourResource::collection(WarningLetterCategory::all());
    }

    public function getSubmissionDate($id_employee)
    {
        $id_ref_submission_permit = Ref_Submission_Type::where('alias', 'PSM')->first()->id;
        $id_ref_submission_leave = Ref_Submission_Type::where('alias', 'LSM')->first()->id;
        // $id_ref_submission_overtime = Ref_Submission_Type::where('alias', 'OSM')->first()->id;

        return [
            'dataLeaveDate' => TEmployeeSubmission::getSubmissionDate($id_ref_submission_leave, 'd_leaves', $id_employee)->get(),
            'dataPermitDate' => TEmployeeSubmission::getSubmissionDate($id_ref_submission_permit, 'd_permits', $id_employee)->get(),
            // 'dataPermitDate' => TEmployeeSubmission::getSubmissionDate($id_ref_submission_overtime, 'd_overtimes', $id_employee)->get(),
        ];
    }
}
