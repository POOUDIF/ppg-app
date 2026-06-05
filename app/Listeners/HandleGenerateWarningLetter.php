<?php

namespace App\Listeners;

use App\Models\DEmployee;
use App\Models\DEmployeeWarningLetter;
use App\Models\DEmployeeWlDetail;
use App\Models\WarningLetterCategory;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class HandleGenerateWarningLetter
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  object  $event
     * @return void
     */
    public function handle($event)
    {
        if ($event->isAutoWarningLetter) {

            // kalau tidak ada countedResult
            if (is_null($event->countedResult)) return;

            // kalau tidak ada pelanggaran sama sekali / kurang dari jumlah akumulasi pelanggaran
            // return
            if ($event->countedResult['countedLate'] < $event->attendanceFoulAccumulate && $event->countedResult['countedAbsent'] < $event->attendanceFoulAccumulate) {
                return;
            }

            $messageDetail = [];
            $employeeWlDetail = [];
            // $employee_position = ($event->employee->position_now) ? "{$event->employee->position_now->position->position_name} - {$event->employee->position_now->branch->branch_name}" : "NULL";

            $periodId = $event->toDate->locale('id')->format('F Y');

            if ($event->countedResult['countedLate'] > 0) {
                // get Active warning letter
                $messageId = "Telat absensi sebanyak {$event->countedResult['countedLate']} kali dalam periode review attendance {$periodId}.";
                array_push(
                    $messageDetail,
                    $messageId
                );

                // hitung untuk detail warning letter (late)
                $late = $event->countedResult['late']->toArray();
                // merge ke employeeWlDetail
                $employeeWlDetail = array_merge(
                    $employeeWlDetail,
                    array_map(function ($item) {
                        $late_in = $item['req_update_attendance'] ? $item['req_update_attendance']['late_in'] . " (Update Attendance)" : $item['late_in'];
                        return new DEmployeeWlDetail([
                            'id_d_employee_attendance' => $item['id'],
                            'attendance_date' => $item['attendance_date'],
                            'violation_message' => "Telat Absensi selama {$late_in} menit"
                        ]);
                    }, $late)
                );
            }
            // if ($event->countedResult['countedForgotCheckout'] > 0) {
            //     // get Active warning letter
            //     $messageId = "Tidak absensi pulang sebanyak {$event->countedResult['countedForgotCheckout']} kali dalam periode review attendance {$periodId}.";
            //     array_push(
            //         $messageDetail,
            //         $messageId
            //     );

            //     // hitung untuk detail warning letter (ForgotCheckout)
            //     $forgotCheckout = $event->countedResult['forgotCheckout']->toArray();
            //     // merge ke employeeWlDetail
            //     $employeeWlDetail = array_merge(
            //         $employeeWlDetail,
            //         array_map(function ($item) {
            //             return new DEmployeeWlDetail([
            //                 'id_d_employee_attendance' => $item['id'],
            //                 'attendance_date' => $item['attendance_date'],
            //                 'violation_message' => "Tidak absensi pulang"
            //             ]);
            //         }, $forgotCheckout)
            //     );
            // }
            if ($event->countedResult['countedAbsent'] > 0) {
                $messageId = "Tidak absen sebanyak {$event->countedResult['countedAbsent']} kali dalam periode review attendance {$periodId}.";
                array_push(
                    $messageDetail,
                    $messageId
                );

                // hitung untuk detail warning letter (Absent)
                $absent = $event->countedResult['absent']->toArray();
                // merge ke employeeWlDetail
                $employeeWlDetail = array_merge($employeeWlDetail, array_map(function ($item) {
                    return new DEmployeeWlDetail([
                        'id_d_employee_attendance' => $item['id'],
                        'attendance_date' => $item['attendance_date'],
                        'violation_message' => "Tidak hadir"
                    ]);
                }, $absent));
            }

            // if ($event->countedResult['total'] > 0) {
            //     $messageId = "Total pelanggaran lebih dari {$event->attendanceFoulAccumulate} yaitu sebanyak {$event->countedResult['total']} kali dalam periode review attendance {$periodId}.";
            //     array_push(
            //         $messageDetail,
            //         $messageId
            //     );
            // }

            // insert to 
            // publish warning letter
            // $event->command->table(['id'], $messageDetail);
            $event->command->info('set SP/ST to ' . $event->employee->nik . ' ' . $event->employee->firstname);

            $fromDate = $event->fromDate->format('Y-m-d');
            $dEmployeeWarningLetter = DEmployeeWarningLetter::with('warningLetterCategory')->where('id_employee', $event->employee->id)->where(function ($query) use ($fromDate) {
                $query->where('active_from', '<=', $fromDate)->where('active_until', '>=', $fromDate);
            })->where('is_active', true)->first();

            $dEmployeeWarningLetterData = [];
            $punishmentMailDetails = [];

            // kalau ada warning letter
            if ($dEmployeeWarningLetter) {
                $dEmployeeWarningLetter->is_active = false;
                $dEmployeeWarningLetter->save();
                $parent = $dEmployeeWarningLetter->warningLetterCategory->parent;

                $active_from = CarbonImmutable::parse($dEmployeeWarningLetter->active_from);
                $active_until = CarbonImmutable::parse($dEmployeeWarningLetter->active_until);
                array_push(
                    $messageDetail,
                    "Sedang dalam periode aktif {$dEmployeeWarningLetter->warningLetterCategory->name} yaitu dari {$active_from->locale('id')->format('d F Y')} sampai {$active_until->locale('id')->format('d F Y')}"
                    // 'en' => "Currently in the active {$dEmployeeWarningLetter->warningLetterCategory->name} period, which is from {$active_from->format('F d, Y')} to {$active_until->format('F d, Y')}.",
                );

                $activeFrom = $event->fromDate->addDay()->format('Y-m-d');
                $activeUntil = $event->fromDate->addDay()->addMonths($parent ? $parent->active_month : $dEmployeeWarningLetter->active_month)->format('Y-m-d');

                $dEmployeeWarningLetterData = [
                    'id_warning_letter_category' => $parent ? $parent->id : $dEmployeeWarningLetter->warningLetterCategory->id,
                    'warning_list' => $messageDetail,
                    'is_active' => false,
                ];

                if ($event->autoPublishAndSendEmail) {
                    $dEmployeeWarningLetterData['published_at'] =  Carbon::now();
                    $dEmployeeWarningLetterData['is_active'] =  true;
                }

                $createdDEmployeeWarningLetter = DEmployeeWarningLetter::updateOrCreate(['id_employee' => $event->employee->id, 'active_from' => $activeFrom, 'active_until' => $activeUntil], $dEmployeeWarningLetterData);
            } else {
                $leafWarningLetterCategory = WarningLetterCategory::isLeaf()->first();
                $activeFrom = $event->fromDate->addDay()->format('Y-m-d');
                $activeUntil = $event->fromDate->addDay()->addMonths($leafWarningLetterCategory->active_month)->format('Y-m-d');

                $dEmployeeWarningLetterData = [
                    'id_warning_letter_category' => $leafWarningLetterCategory->id,
                    'warning_list' => $messageDetail,
                ];

                if ($event->autoPublishAndSendEmail) {
                    if ($event->autoPublishAndSendEmail) {
                        $dEmployeeWarningLetterData['published_at'] =  Carbon::now();
                        $dEmployeeWarningLetterData['is_active'] =  true;
                    }
                }

                $createdDEmployeeWarningLetter = DEmployeeWarningLetter::updateOrCreate(['id_employee' => $event->employee->id, 'active_from' => $activeFrom, 'active_until' => $activeUntil], $dEmployeeWarningLetterData);
            }

            // insert warning letter detail
            $createdDEmployeeWarningLetter->warningLetterDetails()->delete();
            $createdDEmployeeWarningLetter->warningLetterDetails()->saveMany($employeeWlDetail);

            // send email
            if ($event->autoPublishAndSendEmail) {
                $punishmentMailDetails = [
                    'subject'        => "SHF HRIS - Punishment {$createdDEmployeeWarningLetter->doc_no}",
                    'title'          => $createdDEmployeeWarningLetter->warningLetterCategory->name,
                    'fullname'       => $createdDEmployeeWarningLetter->employee->fullname,
                    'nik'            => $createdDEmployeeWarningLetter->employee->nik,
                    'position'       => $createdDEmployeeWarningLetter->employee->position_now->position->position_name ?? '',
                    'message_detail' => $createdDEmployeeWarningLetter->warning_list,
                    'active_from'    => Carbon::parse($createdDEmployeeWarningLetter->active_from)->translatedFormat('d F Y'),
                    'active_until'   => Carbon::parse($createdDEmployeeWarningLetter->active_until)->translatedFormat('d F Y'),
                    'active_month'   => $createdDEmployeeWarningLetter->warningLetterCategory->active_month,
                    'published_at'   =>  Carbon::parse($createdDEmployeeWarningLetter->published_at)->translatedFormat('d F Y'),
                    'doc_no'         => $createdDEmployeeWarningLetter->doc_no,
                    'show_link'      => true,
                    'url_detail'     => route('profile.warning-letter.index-employee'),
                ];
                Mail::to($event->employee->email)->send(new \App\Mail\PunishmentMail($punishmentMailDetails));
            }
        }
    }
}
