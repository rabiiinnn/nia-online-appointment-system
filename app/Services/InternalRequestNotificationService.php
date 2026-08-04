<?php

namespace App\Services;

use App\Models\InternalMeetingRequest;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class InternalRequestNotificationService
{
    public function requested(InternalMeetingRequest $request, User $actor): void
    {
        $this->send(
            $request,
            $this->incomingRecipients($request),
            'internal_request_created',
            'Internal meeting request',
            'A new internal meeting request requires review.',
            $request->priority === 'urgent' ? 'urgent' : 'action',
            true,
            $actor
        );
    }

    public function statusChanged(InternalMeetingRequest $request, User $actor): void
    {
        $status = str_replace('_', ' ', $request->status);

        $this->send(
            $request,
            $this->requestParticipants($request),
            "internal_request_{$request->status}",
            'Internal request updated',
            "An internal meeting request was {$status}.",
            in_array($request->status, ['rejected', 'rescheduled'], true) ? 'action' : 'information',
            $request->status === 'rescheduled',
            $actor
        );
    }

    public function forwarded(InternalMeetingRequest $request, User $actor): void
    {
        $this->send(
            $request,
            $this->requestParticipants($request),
            'internal_request_forwarded',
            'Internal request forwarded',
            'An internal meeting request has been forwarded for review.',
            'action',
            true,
            $actor
        );
    }

    private function incomingRecipients(InternalMeetingRequest $request): Collection
    {
        $request->loadMissing('targetUser');

        if ($request->targetUser) {
            return collect([$request->targetUser])
                ->merge($this->activeSecretariesFor($request->targetUser));
        }

        return User::query()
            ->where('is_active', true)
            ->where('department_id', $request->target_department_id)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['department_admin', 'receptionist']))
            ->get();
    }

    private function requestParticipants(InternalMeetingRequest $request): Collection
    {
        $request->loadMissing(['requester', 'targetUser']);

        return collect([$request->requester, $request->targetUser])
            ->merge($this->activeSecretariesFor($request->targetUser));
    }

    private function activeSecretariesFor(?User $officer): Collection
    {
        if (! $officer) {
            return collect();
        }

        return User::whereIn('id', $officer->activeSecretaryIds())->get();
    }

    private function send(
        InternalMeetingRequest $request,
        Collection $recipients,
        string $event,
        string $title,
        string $message,
        string $priority,
        bool $audible,
        ?User $actor = null
    ): void {
        $recipients = $recipients
            ->filter(fn ($recipient) => $recipient instanceof User && $recipient->is_active)
            ->reject(fn (User $recipient) => $actor && $recipient->is($actor))
            ->unique('id')
            ->values();

        if ($recipients->isEmpty()) {
            return;
        }

        try {
            Notification::sendNow($recipients, new WorkflowNotification([
                'category' => 'internal_request',
                'event' => $event,
                'title' => $title,
                'message' => $message,
                'priority' => $priority,
                'audible' => $audible,
                'url' => route('internal-requests.show', $request, false),
                'internal_request_id' => $request->id,
                'actor_id' => $actor?->id,
            ]));
        } catch (Throwable $exception) {
            Log::error('Internal request notification could not be recorded.', [
                'internal_request_id' => $request->id,
                'event' => $event,
                'recipient_ids' => $recipients->pluck('id')->all(),
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
