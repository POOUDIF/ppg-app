<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use ExpoSDK\Expo;
use ExpoSDK\ExpoMessage;

class pushNotificationTest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'push-notification:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Testing Push notifikasi';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $messages = [
            new ExpoMessage([
                'title' => 'Notification for default recipients',
                'body' => 'Because "to" property is not defined',
            ]),
            new ExpoMessage([
                'title' => 'Notification for default recipients',
                'body' => 'Because "to" property is not defined',
            ]),
        ];

        /**
         * These recipients are used when ExpoMessage does not have "to" set
         */
        $defaultRecipients = [
            'ExponentPushToken[IHT_6pI_kf3EamJhuFZ0Ze]',
            'ExponentPushToken[SkyN1UAafo0TvE1BXlNVJy]'
        ];

        $message = (new ExpoMessage([
            'title' => 'initial title',
            'body' => 'initial body',
            'to' => 'ExponentPushToken[IHT_6pI_kf3EamJhuFZ0Ze]'
        ]))
            ->setChannelId('default')
            ->playSound();

        // (new Expo(null, ['verify' => false]))->send($messages)->to($defaultRecipients)->push();
        (new Expo(null, ['verify' => false]))->send(new ExpoMessage([
            'title' => 'Notification for default recipients',
            'body' => 'Because "to" property is not defined',
        ]))->to($defaultRecipients)->push();

        $this->info('Notification sent');
        // return response()->json(['message' => 'Notification sent']);
    }
}
