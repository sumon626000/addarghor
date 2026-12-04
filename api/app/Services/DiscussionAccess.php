<?php

namespace App\Services;

use App\Enums\StaffPermission;
use App\Models\DiscussionGroup;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class DiscussionAccess
{
    public function member(User $user): array
    {
        $account = app(MemberSessions::class)->account($user);
        abort_unless($account['status'] === 'active' && $account['profile_complete'] && ! $account['membership_required'], 403);

        return $account;
    }

    public function active(DiscussionGroup $group, User $user): object
    {
        $this->member($user);
        abort_unless($group->published, 404);
        $entry = $this->entries($group, $user->id)->where('status', 'approved')->first();
        abort_if($entry === null, 403);

        return $entry;
    }

    public function entries(DiscussionGroup $group, ?int $user = null): Builder
    {
        return DB::table('discussion_members')->where('group_id', $group->id)
            ->when($user !== null, fn (Builder $query) => $query->where('user_id', $user));
    }

    public function decide(DiscussionGroup $group, int $member, string $state, User $actor): void
    {
        $staff = $actor->hasPermissionTo(StaffPermission::ManageGroups);
        if (! $staff) {
            $this->active($group, $actor);
            abort_unless($group->owner_id === $actor->id && $state !== 'removed', 403);
        }

        DB::transaction(function () use ($group, $member, $state, $actor, $staff): void {
            $group = DiscussionGroup::query()->lockForUpdate()->findOrFail($group->id);
            if (! $staff) {
                $this->active($group, $actor);
                abort_unless($group->owner_id === $actor->id, 403);
            }
            $entry = $this->entries($group, $member)->first();
            abort_if($entry === null || $member === $group->owner_id, 404);
            if ($entry->status === $state) {
                return;
            }
            abort_if($state === 'removed' ? $entry->status !== 'approved' : $entry->status !== 'pending', 409);
            if ($state === 'approved') {
                abort_if($this->entries($group)->where('status', 'approved')->count() >= $group->capacity, 409);
            }
            $this->entries($group, $member)->update(['status' => $state, 'updated_at' => now()]);
            if ($staff) {
                app(AuditLogger::class)->record('group.member_'.$state, $group, after: ['member_id' => $member], actor: $actor);
            }
        }, 3);
    }
}
