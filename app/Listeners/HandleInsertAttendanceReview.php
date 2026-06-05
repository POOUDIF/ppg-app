<?php

namespace App\Listeners;

use App\Models\DEmployeeAttendanceReview;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleInsertAttendanceReview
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
        // $event->command->info('test');
        // insert into table attendance review
        // $dEmployeeAttendanceReview = DEmployeeAttendanceReview::create([
        //     'id_employee' => $event->employee->id,
        //     'total_violation' => $event->countedLate,
        //     'month_period' => $event->oneMonthAgo->format('Ym'),
        // ]);

        // kalau tidak ada countedResult
        if (is_null($event->countedResult)) return;

        $dEmployeeAttendanceReview = DEmployeeAttendanceReview::updateOrCreate(
            ['id_employee' => $event->employee->id, 'month_period' => $event->toDate->format('Ym')],
            ['total_absent' => $event->countedResult['absent'], 'total_late' => $event->countedResult['late']]
        );
    }
}
