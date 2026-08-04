<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentNote;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AppointmentNotificationService
{
    public function requested(Appointment $appointment): void
    {
        $this->send(
            $appointment,
            $this->operationalRecipients($appointment),
            'appointment_requested',
            'New appointment request',
            "Appointment {$appointment->appointment_code} requires review.",
            'action',
            true
        );
    }

    public function assigned(Appointment $appointment, ?User $actor = null): void
    {
        $this->send(
            $appointment,
            $this->operationalRecipients($appointment),
            'appointment_assigned',
            'Appointment assigned',
            "Appointment {$appointment->appointment_code} has been assigned to your office.",
            'action',
            true,
            $actor
        );
    }

    public function forwarded(Appointment $appointment, ?User $actor = null): void
    {
        $this->send(
            $appointment,
            $this->operationalRecipients($appointment),
            'appointment_forwarded',
            'Appointment forwarded',
            "Appointment {$appointment->appointment_code} has been forwarded to your office.",
            'action',
            true,
            $actor
        );
    }

    public function statusChanged(
        Appointment $appointment,
        string $event,
        string $title,
        string $message,
        string $priority = 'action',
        bool $audible = true,
        ?User $actor = null
    ): void {
        $this->send(
            $appointment,
            $this->operationalRecipients($appointment),
            $event,
            $title,
            $message,
            $priority,
            $audible,
            $actor
        );
    }

    public function noteAdded(Appointment $appointment, AppointmentNote $note, User $actor): void
    {
        $recipients = match ($note->type) {
            'briefing' => $appointment->staff ? collect([$appointment->staff]) : collect(),
            'follow_up' => $note->recipient ? collect([$note->recipient]) : collect(),
            'meeting_outcome' => $this->activeSecretariesFor($appointment->staff),
            'coordination', 'visitor_instruction' => $this->operationalRecipients($appointment),
            default => collect(),
        };

        if ($recipients->isEmpty()) {
            return;
        }

        $label = match ($note->type) {
            'briefing' => 'Meeting briefing added',
            'follow_up' => 'Follow-up action assigned',
            'meeting_outcome' => 'Meeting outcome recorded',
            'visitor_instruction' => 'Visitor instructions updated',
            default => 'Appointment coordination updated',
        };

        $audible = in_array($note->type, ['briefing', 'follow_up'], true);

        $this->send(
            $appointment,
            $recipients,
            "appointment_note_{$note->type}",
            $label,
            "{$label} for appointment {$appointment->appointment_code}.",
            $audible ? 'action' : 'information',
            $audible,
            $actor
        );
    }

    public function followUpCompleted(AppointmentNote $note, User $actor): void
    {
        $note->loadMissing(['appointment', 'author']);

        if (! $note->appointment || ! $note->author) {
            return;
        }

        $this->send(
            $note->appointment,
            collect([$note->author]),
            'appointment_follow_up_completed',
            'Follow-up completed',
            "A follow-up for appointment {$note->appointment->appointment_code} was completed.",
            'information',
            false,
            $actor
        );
    }

    private function operationalRecipients(Appointment $appointment): Collection
    {
        $appointment->loadMissing('staff.officerSecretaries');

        if ($appointment->staff) {
            return collect([$appointment->staff])
                ->merge($this->activeSecretariesFor($appointment->staff));
        }

        if (! $appointment->department_id) {
            return collect();
        }

        return User::query()
            ->where('is_active', true)
            ->where('department_id', $appointment->department_id)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['department_admin', 'receptionist']))
            ->get();
    }

    private function activeSecretariesFor(?User $officer): Collection
    {
        if (! $officer) {
            return collect();
        }

        return $officer->officerSecretaries()
            ->where('users.is_active', true)
            ->wherePivot('is_active', true)
            ->where(function ($query) {
                $query->whereNull('officer_secretary_assignments.valid_from')
                    ->orWhere('officer_secretary_assignments.valid_from', '<=', today());
            })
            ->where(function ($query) {
                $query->whereNull('officer_secretary_assignments.valid_until')
                    ->orWhere('officer_secretary_assignments.valid_until', '>=', today());
            })
            ->get();
    }

    private function send(
        Appointment $appointment,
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
            ->filter(fn (User $recipient) => $appointment->isAccessibleBy($recipient))
            ->unique('id')
            ->values();

        if ($recipients->isEmpty()) {
            return;
        }

        try {
            Notification::sendNow($recipients, new WorkflowNotification([
                'category' => 'appointment',
                'event' => $event,
                'title' => $title,
                'message' => $message,
                'priority' => $priority,
                'audible' => $audible,
                'url' => route('admin.appointments.show', $appointment, false),
                'appointment_id' => $appointment->id,
                'appointment_code' => $appointment->appointment_code,
                'actor_id' => $actor?->id,
            ]));
        } catch (Throwable $exception) {
            Log::error('Appointment in-app notification could not be recorded.', [
                'appointment_id' => $appointment->id,
                'event' => $event,
                'recipient_ids' => $recipients->pluck('id')->all(),
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
