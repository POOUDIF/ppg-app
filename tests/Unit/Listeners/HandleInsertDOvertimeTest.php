<?php

namespace Tests\Unit;

use App\Events\OnDOvertimeStored;
use App\Listeners\HandleInsertDOvertime;
use App\Models\DOvertime;
use App\Models\TEmployeeSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\TestCase;

class HandleInsertDOvertimeTest extends TestCase
{
    /**
     * A basic unit test example.
     *
     * @return void
     */

    public function testCreateAndDispatchEvent()
    {
        Event::fake([OnDOvertimeStored::class]);

        $request = Request::create('/', 'POST', [
            'type' => 1,
            'purpose' => 'test',
            'members' => ['59'],
            'date_range' => ['2023-05-22'],
            'detail'    => 'test'
        ]);
        $mockTEmployeeSubmission = Mockery::mock(TEmployeeSubmission::class);
        $mockTEmployeeSubmission->shouldReceive('find')
            ->with(73)
            ->andReturn((object) [
                'id' => 73
            ]);
        event(new OnDOvertimeStored($request, $mockTEmployeeSubmission));

        Event::assertDispatched(OnDOvertimeStored::class, function ($event) use ($mockTEmployeeSubmission) {
            return $event->tEmployeeSubmission === $mockTEmployeeSubmission;
        });
        Mockery::close();
    }

    // public function testHandleInsertDOvertime()
    // {
    //     // Trigger the event
    //     $request = Request::create('/', 'POST', [
    //         'type' => 1,
    //         'purpose' => 'test',
    //         'members' => ['59'],
    //         'date_range' => ['2023-05-22'],
    //         'detail'    => 'test'
    //     ]);
    //     $mockTEmployeeSubmission = Mockery::mock(TEmployeeSubmission::class);
    //     $mockTEmployeeSubmission->shouldReceive('find')
    //         ->with(73)
    //         ->andReturn($mockTEmployeeSubmission);

    //     event(new OnDOvertimeStored($request, $mockTEmployeeSubmission));
    //     // Get the event dispatcher instance
    //     $dispatcher = app(Dispatcher::class);

    //     // Get the listeners registered for the event
    //     $listeners = $dispatcher->getListeners(OnDOvertimeStored::class);

    //     // Assert that the listener is registered
    //     dd($listeners);
    //     $this->assertContains(HandleInsertDOvertime::class, $listeners);
    // }

    public function testListener()
    {
        factory(TEmployeeSubmission::class)->create();

        // DB::connection()->disableQueryLog();
        $request = Request::create('/', 'POST', [
            'type' => 1,
            'purpose' => 'test',
            'members' => ['59'],
            'date_range' => ['2023-05-22'],
            'detail'    => 'test'
        ]);

        $tEmployeeSubmissionId = 1;

        $mockItem = $request;
        $mockItem->merge(['id_submission' => $tEmployeeSubmissionId]);

        $mockDOvertime = $this->partialMock(DOvertime::class);
        $mockDOvertime->shouldReceive('create')
            ->with($mockItem->all())->andReturn($this->mock(DOvertime::class));

        // Create an instance of the listener
        $listener = new HandleInsertDOvertime();

        // Set up the event data
        $event = new OnDOvertimeStored($request, new TEmployeeSubmission([
            'id' => $tEmployeeSubmissionId,
        ]));

        // Invoke the listener's handle method
        $listener->handle($event);
    }
}
