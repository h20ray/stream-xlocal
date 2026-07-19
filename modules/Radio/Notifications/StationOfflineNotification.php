<?php

namespace Modules\Radio\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Modules\Radio\Models\RadioStation;

class StationOfflineNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public RadioStation $station,
        public int $healthScore,
        public string $message
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'station_id' => $this->station->id,
            'name' => $this->station->name,
            'score' => $this->healthScore,
            'message' => $this->message,
            'title' => "Station Warning: {$this->station->name} health is at {$this->healthScore}%",
        ];
    }
}
