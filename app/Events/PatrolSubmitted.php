<?php
namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PatrolSubmitted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $patrolLog;

    /**
     * Create a new event instance.
     */
    public function __construct($patrolLog)
    {
        // Load relasi agar Vue bisa membaca nama satpam & nama posnya
        $this->patrolLog = $patrolLog->load(['user', 'checkpoint']);
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        // Kita pakai channel public dulu biar gampang
        return [
            new Channel('patrol-channel'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'patrol.new'; // Nama event yang akan ditangkap Vue
    }
}
