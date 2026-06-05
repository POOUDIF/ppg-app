<?php

namespace App\Console\Commands;

use App\Models\DEmployeeAttendance;
use App\Models\PushToken;
use Illuminate\Console\Command;
use ExpoSDK\Expo;
use ExpoSDK\ExpoMessage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CheckReminder extends Command
{
    protected $signature = 'attendance:check-reminder
                                {--in : Send notification for check in.}
                                {--out : Send notification for check out.}';

    protected $description = 'Push Notification to user reminder check in/out';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $opt_in = $this->option('in');
        $opt_out = $this->option('out');
        $message = '';

        if (!$opt_in && !$opt_out) return;

        $dEmployeeAttendanceModel = DEmployeeAttendance::where('attendance_date', Carbon::today()->toDateString())->whereIn('id_type', [1, 3]);

        if ($opt_in) {
            $dEmployeeAttendanceModel->whereNull('check_in_datetime')->whereNull('check_out_datetime');
            $message = "Hope you're ready for a fantastic day ahead! 👍 Don't forget to check in your presence.";
            $dEmployeeAttendance = $dEmployeeAttendanceModel->get();
            $this->sendNotification($dEmployeeAttendance, $message);
        }

        if ($opt_out) {
            $dEmployeeAttendanceModel->whereNotNull('check_in_datetime')->whereNull('check_out_datetime');
            $message = "Hope you had a productive day! It looks like you forgot to check out for attendance today.";
            $dEmployeeAttendance = $dEmployeeAttendanceModel->get();
            $this->sendNotification($dEmployeeAttendance, $message);
        }
    }

    private function sendNotification($dEmployeeAttendance, $message)
    {

        $recipients = $dEmployeeAttendance->reduce(function ($recipients, $employeeAttendance) use ($message) {
            if ($employeeAttendance->employee->user && $employeeAttendance->employee->user->pushTokens) {
                $pushTokens = $employeeAttendance->employee->user->pushTokens->pluck('token');

                $pushTokens->each(function ($token) use ($employeeAttendance, $recipients, $message) {
                    $recipients->push(
                        new ExpoMessage([
                            'title' => "Hello {$employeeAttendance->employee->firstname} 👋",
                            'body' => $message,
                            'to' => $token,
                        ])
                    );
                });
            }
            return $recipients;
        }, collect([]));

        $recipients->chunk(50)->each(function ($batch) {
            try {
                $expo = new Expo(null, ['verify' => false]);
                $response = $expo->send($batch->toArray())->push();
                // Handle the Expo response
                $this->handleExpoResponse($response);
            } catch (\Exception $e) {
                Log::error("Notification sending failed: " . $e->getMessage());
            }
            sleep(10); // Avoid hitting rate limits
        });
    }

    private function handleExpoResponse($response)
    {
        if ($response->getData()) {
            foreach ($response->getData() as $result) {
                if (isset($result['status']) && $result['status'] === 'error') {
                    $error = $result['details']['error'] ?? null;
                    $token = $result['details']['expoPushToken']  ?? null;
                    if ($error === 'DeviceNotRegistered' && $token) {
                        Log::info("Removing invalid token: $token");
                        PushToken::where('token', $token)->delete();
                    }
                }
            }
        }
    }
}
