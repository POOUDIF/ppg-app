<?php

namespace App\Events;

use App\Models\DEmpSubAgenda;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OnSubAgendaCompleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $subAgenda;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(DEmpSubAgenda $subAgenda)
    {
        $this->subAgenda = $subAgenda;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('channel-name');
    }
}
