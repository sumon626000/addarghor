<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public function record(
        string $action,
        ?Model $target = null,
        array $before = [],
        array $after = [],
        ?User $actor = null,
        ?string $ipAddress = null,
        ?string $actorLabel = null,
    ): AuditLog {
        $authenticatedUser = Auth::user();
        $actor ??= $authenticatedUser instanceof User && $authenticatedUser->isStaff()
            ? $authenticatedUser
            : null;

        return AuditLog::query()->create([
            'staff_user_id' => $actor?->getKey(),
            'actor_name' => $actor?->name
                ?? $actorLabel
                ?? (app()->runningInConsole() ? 'Console operator' : 'System'),
            'action' => $action,
            'target_type' => $target?->getMorphClass(),
            'target_id' => $target?->getKey() === null ? null : (string) $target->getKey(),
            'before_state' => $this->sanitize($before),
            'after_state' => $this->sanitize($after),
            'ip_address' => $ipAddress ?? (app()->runningInConsole() ? null : request()->ip()),
            'created_at' => now(),
        ]);
    }

    private function sanitize(array $state): array
    {
        $sensitiveKeyPattern = '/password|secret|token|credential|recovery|api[_-]?key/i';

        foreach ($state as $key => $value) {
            if (preg_match($sensitiveKeyPattern, (string) $key) === 1) {
                $state[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $state[$key] = $this->sanitize($value);
            }
        }

        return $state;
    }
}
