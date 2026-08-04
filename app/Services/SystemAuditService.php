<?php

namespace App\Services;

use App\Models\SystemAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class SystemAuditService
{
    private const SENSITIVE_KEYS = [
        'password',
        'remember_token',
        'approval_token',
        'captcha_token',
        'captcha_answer',
    ];

    public function record(
        Request $request,
        string $event,
        string $description,
        ?Model $subject = null,
        ?array $before = null,
        ?array $after = null,
        ?User $actor = null
    ): SystemAuditLog {
        $actor ??= $request->user();

        return SystemAuditLog::create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'actor_email' => $actor?->email,
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'before_values' => $this->sanitize($before),
            'after_values' => $this->sanitize($after),
            'ip_hash' => $request->ip() ? hash('sha256', (string) $request->ip()) : null,
            'user_agent' => str($request->userAgent())->limit(500)->toString() ?: null,
        ]);
    }

    private function sanitize(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        foreach (self::SENSITIVE_KEYS as $key) {
            unset($values[$key]);
        }

        return $values;
    }
}
