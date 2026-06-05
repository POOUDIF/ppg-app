<?php

namespace App\Events;

use App\AppConfig;
use App\Console\Commands\ReviewingEmployeeAttendance;
use App\Models\DEmployeeAttendance;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OnReviewingEmployeeAttendance
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @return void
     * @param \App\Models\Employee $employee
     * @param \Carbon\CarbonImmutable $fromDate
     * @param \Carbon\CarbonImmutable $toDate
     */
    public Employee $employee;
    public int  $attendanceFoulAccumulate, $attendanceAbsentLimit, $lateInMin;
    public array $attendanceTypesAbsent, $attendanceTypesPresent, $excludeEmployees;
    public array|null $countedResult;
    public CarbonImmutable $fromDate, $toDate;
    public bool $isAutoWarningLetter, $autoPublishAndSendEmail;
    public ReviewingEmployeeAttendance $command;

    public function __construct(ReviewingEmployeeAttendance $command, Employee $employee, CarbonImmutable $fromDate, CarbonImmutable $toDate)
    {
        $appConfig = AppConfig::first();

        $this->isAutoWarningLetter = true;
        $this->autoPublishAndSendEmail = $appConfig->wl_auto_publish_and_send_email ? $appConfig->wl_auto_publish_and_send_email : false;
        // role config
        // $this->attendanceLateLimit = $appConfig->wl_min_late_accumulate ? $appConfig->wl_min_late_accumulate : 5;
        $this->attendanceFoulAccumulate = $appConfig->attendance_foul_accumulate ? $appConfig->attendance_foul_accumulate : 5;
        $this->lateInMin = $appConfig->wl_max_late_tolerance ? $appConfig->wl_max_late_tolerance : 15;
        $this->attendanceTypesAbsent = [10, 11, 12, 13];
        $this->attendanceTypesPresent = [2, 3, 4, 9];
        $this->excludeEmployees = $appConfig->wl_exclude_employee ? $appConfig->wl_exclude_employee : [];

        $this->employee = $employee;
        $this->fromDate = $fromDate;
        $this->toDate = $toDate;

        // kalau dari console
        $this->command = $command ?? null;

        $this->countedResult = $this->countingAttendanceEmployee();
    }

    private function countingAttendanceEmployee()
    {
        // return jika id employee tidak ada di excludeEmployees
        if (in_array($this->employee->id, $this->excludeEmployees)) {
            $this->command->info('excluded Employee', $this->employee->id);
            return;
        }
        // hitung kehadiran yang telat
        $late = DEmployeeAttendance::where('id_employee', $this->employee->id)
            ->with('reqUpdateAttendance')
            ->whereBetween('attendance_date', [$this->toDate, $this->fromDate])
            ->where(function ($query) {
                $query->where('late_in', '>', $this->lateInMin)
                    ->whereIn('id_type', $this->attendanceTypesPresent);
            })
            ->where(function ($query) {
                $query->whereHas('submission', function ($submission) {
                    $submission->where('status', '!=', 'approve');
                })
                    ->orWhere('id_submission', null);
            })
            ->where(function ($query) {
                $query->whereHas('reqUpdateAttendance', function ($reqUpdateAttendance) {
                    $reqUpdateAttendance->where('status', '!=', 'approve');
                })
                    ->orWhereDoesntHave('reqUpdateAttendance');
            })
            ->get();
        $countedLate = $late->count();

        // hitung kehadiran yang lupa checkout
        $forgotCheckout = DEmployeeAttendance::where('id_employee', $this->employee->id)->with('reqUpdateAttendance')
            ->where(fn($query) => $query->whereBetween('attendance_date', [$this->toDate, $this->fromDate])->where('id_type', 3))
            ->where(
                fn($query) => $query->whereHas('reqUpdateAttendance', fn($q) => $q->where('status', '!=', 'approve'))->orDoesntHave('reqUpdateAttendance')
            )
            ->get();
        $countedForgotCheckout = $forgotCheckout->count();

        // hitung kehadiran yang absen
        $absent = DEmployeeAttendance::where('id_employee', $this->employee->id)->with('reqUpdateAttendance')
            ->whereBetween('attendance_date', [$this->toDate, $this->fromDate])->doesntHave('reqUpdateAttendance')
            ->whereIn('id_type', $this->attendanceTypesAbsent)->get();
        $countedAbsent = $absent->count();

        return [
            'late' => $late,
            'forgotCheckout' => $forgotCheckout,
            'absent' => $absent,
            'countedLate' => $countedLate ?? 0,
            'countedForgotCheckout' => $countedForgotCheckout ?? 0,
            'countedAbsent' => $countedAbsent ?? 0,
            'total' => intval($countedLate) + intval($countedForgotCheckout) + intval($countedAbsent),
        ];
    }
}
