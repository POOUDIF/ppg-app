<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Illuminate\Notifications\Notification;

class FileReadyDownloadNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private $fileUrl, $content;

    /**
     * Create a new notification instance.
     *
     * @param string $fileUrl
     */
    public function __construct(string $fileUrl, array $content)
    {
        $this->content = $content;
        $this->fileUrl = $fileUrl;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['database', 'broadcast'];
    }

    /**
     * Get the array representation of the notification for database storage.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'file_url' => $this->fileUrl,
            'content' => $this->content
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     *
     * @param mixed $notifiable
     * @return BroadcastMessage
     */
    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'file_url' => $this->fileUrl,
            'content' => $this->content
        ]);
    }
}