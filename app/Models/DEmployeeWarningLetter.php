<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use PhpOffice\PhpSpreadsheet\Calculation\Logical\Boolean;

class DEmployeeWarningLetter extends Model
{
    protected $connection = 'mysql';
    use SoftDeletes;
    protected $guarded = [];

    protected $casts = [
        'warning_list' => 'array',
        'is_active' => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee')->select('id', 'firstname', 'lastname', 'email', 'nik');
    }

    public function warningLetterCategory()
    {
        return $this->belongsTo(WarningLetterCategory::class, 'id_warning_letter_category');
    }

    public function warningLetterDetails()
    {
        return $this->hasMany(DEmployeeWlDetail::class, 'id_d_employee_wl');
    }

    public static function getActiveEmployeeWarningLetterByIdEmployee($value)
    {
        return Self::where('id_employee', $value)->where('is_active', true)->with([
            'warningLetterCategory'
        ])->first();
    }

    public static function getEmployeeWarningLetterbyIdFull($value)
    {
        return Self::where('id', $value)->with([
            'warningLetterCategory'
        ])->with(['employee' => function ($query) {
            $query->with(['position_now' => function ($position_now) {
                $position_now->with(['position' => function ($position) {
                    $position->with('department');
                }])->with('branch');
            }]);
        }])->firstOrFail();
    }

    public static function getEmployeeWarningLetters($param, $startDate = null, $endDate = null)
    {
        $dEmployeeWarningLetter = Self::with(['warningLetterCategory', 'employee', 'warningLetterDetails']);

        $tab = "unpublish";

        if ($param->tab) {
            $tab = $param->tab;
        }

        if ($tab == 'published') {
            $dEmployeeWarningLetter->whereNotNull('published_at');
        }
        if ($tab == 'unpublish') {
            $dEmployeeWarningLetter->whereNull('published_at');
        }


        if ($param->checkedBranch) {
            $checkedBranch = $param->checkedBranch;
            $employeeBranch = Employee::with('position_now')->whereHas('position_now', function ($query) use ($checkedBranch) {
                return $query->where('id_branch', $checkedBranch);
            })->whereNull('terminated_at')->where('non_employee', false)->get();

            $dEmployeeWarningLetter->whereIn('id_employee', $employeeBranch->pluck('id'));
        }

        if ($param->selected) {
            if ($param->selected == 'month') {
                $dEmployeeWarningLetter->where(function ($query) use ($startDate) {
                    $query->where('active_from', '>=', $startDate);
                });
            }

            if ($param->selected == 'date') {
                $dEmployeeWarningLetter->where(function ($query) use ($startDate, $endDate) {
                    $query->where('active_from', '>=', $startDate);
                    $query->where('active_from', '<=', $endDate);
                });
            }
        }

        if ($param->sort) {
            return $dEmployeeWarningLetter->orderBy($param->sort, $param->sortdir);
        }

        return $dEmployeeWarningLetter->orderBy('id', 'ASC');
    }

    public static function getEmployeeWarningLetterByEmployee($param, ?Employee $employee, bool $only_published = false, $startDate = null, $endDate = null)
    {
        $dEmployeeWarningLetter = Self::with(['warningLetterCategory', 'employee', 'warningLetterDetails']);

        if ($only_published) {
            $dEmployeeWarningLetter->whereNotNull('published_at');
        }

        if ($employee) {
            $dEmployeeWarningLetter->where('id_employee', $employee->id);
        }

        if ($param->selected) {
            $dEmployeeWarningLetter->where(function ($query) use ($startDate, $endDate) {
                $query->where('active_from', '<=', $startDate);
                $query->where('active_until', '>=', $endDate);
            });
            // $dEmployeeWarningLetter->where(function ($query) use ($param) {
            //     $query->where('firstname', 'LIKE', '%' . $param->search . '%');
            //     $query->orWhere('lastname', 'LIKE', '%' . $param->search . '%');
            //     $query->orWhere('nik', 'LIKE', '%' . $param->search . '%');
            // });
        }

        if ($param->status) {
            if ($param->status == 'active') {
                $dEmployeeWarningLetter->where('is_active', true);
            } else {
                $dEmployeeWarningLetter->where('is_active', false);
            }
        }

        if ($param->sort) {
            return $dEmployeeWarningLetter->orderBy($param->sort, $param->sortdir);
        }

        return $dEmployeeWarningLetter->orderBy('created_at', 'desc');
    }

    protected static function booted()
    {
        static::created(
            function ($dEmployeeWarningLetter) {
                $dEmployeeWarningLetter->doc_no = 'HR-PNSMT/' . \Str::upper(\Str::random(6)) . '/' . Carbon::now()->format('dmy');
                $dEmployeeWarningLetter->save();
                if ($dEmployeeWarningLetter->is_active) {
                    self::where('id', '!=', $dEmployeeWarningLetter->id)->where('id_employee', $dEmployeeWarningLetter->id_employee)->update(['is_active' => false]);
                }
            }
        );

        static::updated(function ($dEmployeeWarningLetter) {
            if ($dEmployeeWarningLetter->is_active) {
                self::where('id', '!=', $dEmployeeWarningLetter->id)->where('id_employee', $dEmployeeWarningLetter->id_employee)->update(['is_active' => false]);
            }
        });
    }
}
