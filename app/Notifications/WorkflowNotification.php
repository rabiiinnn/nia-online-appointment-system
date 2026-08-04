<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WorkflowNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly array $payload) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->payload['category'] ?? 'system',
            'event' => $this->payload['event'] ?? 'updated',
            'title' => $this->payload['title'] ?? 'System update',
            'message' => $this->payload['message'] ?? 'A record requires your attention.',
            'priority' => $this->payload['priority'] ?? 'information',
            'audible' => (bool) ($this->payload['audible'] ?? false),
            'url' => $this->payload['url'] ?? '/dashboard',
            'appointment_id' => $this->payload['appointment_id'] ?? null,
            'appointment_code' => $this->payload['appointment_code'] ?? null,
            'internal_request_id' => $this->payload['internal_request_id'] ?? null,
            'actor_id' => $this->payload['actor_id'] ?? null,
            'occurred_at' => $this->payload['occurred_at'] ?? now()->toIso8601String(),
        ];
    }
}
