<?php

namespace App\Providers;

use App\Events\OnAcceptHandoverLeave;
use App\Events\OnActionSubmission;
use App\Events\OnDLeaveStored;
use App\Events\OnDLeaveUpdated;
use App\Events\OnDOvertimeStored;
use App\Events\OnDOvertimeUpdated;
use App\Events\OnDPermitStored;
use App\Events\OnDPermitUpdated;
use App\Events\OnLoggingActivity;
use App\Events\OnRejectHandoverLeave;
use App\Events\OnReviewingEmployeeAttendance;
use App\Events\OnSubAgendaCompleted;
use App\Listeners\HandleAcceptHandoverLeave;
use App\Listeners\HandleActionSubmission;
use App\Listeners\HandleInsertAttendanceReview;
use App\Listeners\HandleInsertDLeave;
use App\Listeners\HandleInsertDOvertime;
use App\Listeners\HandleInsertDPermit;
use App\Listeners\HandleLoggingActivity;
use App\Listeners\HandleGenerateWarningLetter;
use App\Listeners\HandleRejectHandoverLeave;
use App\Listeners\SyncToHopesHdlr;
use App\Listeners\HandleUpdateDBusinessTrip;
use App\Listeners\HandleUpdateDLeave;
use App\Listeners\HandleUpdateDOvertime;
use App\Listeners\HandleUpdateDPermit;
use App\Listeners\HandleUploadSubmissionAttachement;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        OnDLeaveStored::class => [
            HandleInsertDLeave::class,
            HandleUploadSubmissionAttachement::class
        ],
        OnDLeaveUpdated::class => [
            HandleUpdateDLeave::class,
            HandleUploadSubmissionAttachement::class
        ],
        OnAcceptHandoverLeave::class => [
            HandleAcceptHandoverLeave::class
        ],
        OnRejectHandoverLeave::class => [
            HandleRejectHandoverLeave::class
        ],
        OnDPermitStored::class => [
            HandleInsertDPermit::class,
            HandleUploadSubmissionAttachement::class
        ],
        OnDOvertimeStored::class => [
            HandleInsertDOvertime::class,
            HandleUploadSubmissionAttachement::class
        ],
        OnDPermitUpdated::class => [
            HandleUpdateDPermit::class,
            HandleUploadSubmissionAttachement::class
        ],
        OnDOvertimeUpdated::class => [
            HandleUpdateDOvertime::class,
            HandleUploadSubmissionAttachement::class
        ],
        OnActionSubmission::class => [
            HandleActionSubmission::class
        ],
        OnLoggingActivity::class => [
            HandleLoggingActivity::class
        ],

        // HOPES sync when sub-agenda is completed
        OnSubAgendaCompleted::class => [
            SyncToHopesHdlr::class
        ],

        // attendance warning letter event
        OnReviewingEmployeeAttendance::class => [
            HandleInsertAttendanceReview::class,
            HandleGenerateWarningLetter::class
        ]
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        //
    }
}
