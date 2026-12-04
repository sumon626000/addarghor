<?php

namespace App\Services;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PrivateChatAccess
{
    public function validateMember(User $member): void
    {
        app(DiscussionAccess::class)->member($member);
    }

    public function participants(int $member): Builder
    {
        return DB::table('private_threads')->where(fn (Builder $query) => $query->where('first_user_id', $member)->orWhere('second_user_id', $member));
    }

    public function thread(User $member, int $id, bool $write = false): object
    {
        $this->validateMember($member);
        $query = $this->participants($member->id)->where('id', $id);
        $row = ($write ? $query->lockForUpdate() : $query)->first();
        abort_if($row === null, 404);
        $other = $this->other($row, $member->id);
        abort_if($this->blocked($member->id, $other), 404);
        $peer = User::query()->find($other);
        abort_unless($peer?->hasRole(StaffRole::Member), 404);
        $this->validateMember($peer);

        return $row;
    }

    public function other(object $thread, int $member): int
    {
        return (int) ($thread->first_user_id === $member ? $thread->second_user_id : $thread->first_user_id);
    }

    public function blocked(int $first, int $second): bool
    {
        return DB::table('member_blocks')->whereIn('user_id', [$first, $second])
            ->whereIn('blocked_user_id', [$first, $second])->whereColumn('user_id', '!=', 'blocked_user_id')->exists();
    }

    public function minor(User $person): bool
    {
        return $person->dob !== null && Carbon::parse($person->dob)->isAfter(now()->subYears(18)->startOfDay());
    }
}
