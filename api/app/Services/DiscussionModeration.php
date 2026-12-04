<?php

namespace App\Services;

use App\Enums\StaffPermission;
use App\Events\DiscussionChanged;
use App\Models\DiscussionGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DiscussionModeration
{
    public function update(User $actor, DiscussionGroup $group, string $action, ?int $reference = null, int $duration = 0): void
    {
        abort_unless($actor->hasPermissionTo(StaffPermission::ModerateMessages)
            || $actor->hasPermissionTo(StaffPermission::ManageGroups), 403);

        DB::transaction(function () use ($actor, $group, $action, $reference, $duration): void {
            $group = DiscussionGroup::query()->lockForUpdate()->findOrFail($group->id);
            $before = [];
            if ($action === 'mute') {
                abort_unless($duration >= 0 && $duration <= 24, 422);
                $query = app(DiscussionAccess::class)->entries($group, $reference)->where('status', 'approved');
                abort_if($reference === null || ! (clone $query)->exists(), 404);
                $before['muted_until'] = (clone $query)->value('muted_until');
                $query->update(['muted_until' => $duration > 0 ? now()->addHours($duration) : null]);
            } elseif ($action === 'slow') {
                abort_unless($duration >= 0 && $duration <= 600, 422);
                $before['slow_seconds'] = $group->slow_seconds;
                $group->update(['slow_seconds' => $duration]);
            } elseif ($action === 'pin') {
                if ($reference !== null) {
                    abort_unless(DB::table('discussion_messages')->where('group_id', $group->id)
                        ->where('id', $reference)->whereNull('deleted_at')->exists(), 404);
                }
                $before['pinned_message_id'] = $group->pinned_message_id;
                $group->forceFill(['pinned_message_id' => $reference])->save();
            } elseif (in_array($action, ['report_resolve', 'report_remove'], true)) {
                Gate::forUser($actor)->authorize(StaffPermission::ModerateMessages->value);
                $report = DB::table('discussion_reports')->where('id', $reference)->whereNull('resolved_at')
                    ->whereIn('message_id', DB::table('discussion_messages')->where('group_id', $group->id)->select('id'));
                $messageId = (clone $report)->lockForUpdate()->first()?->message_id;
                abort_unless($report->update(['resolved_at' => now()]), 404);
                if ($action === 'report_remove') {
                    DB::table('discussion_messages')->where('id', $messageId)->whereNull('deleted_at')
                        ->update(['deleted_at' => now(), 'body' => '', 'mentions' => '[]']);
                    if ($group->pinned_message_id === $messageId) {
                        $group->forceFill(['pinned_message_id' => null])->save();
                    }
                }
            } else {
                abort(422);
            }
            app(AuditLogger::class)->record('group.'.$action, $group, $before, ['reference' => $reference, 'duration' => $duration], $actor);
            DiscussionChanged::dispatch($group->id);
        }, 3);
    }
}
