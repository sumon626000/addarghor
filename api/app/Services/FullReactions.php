<?php

namespace App\Services;

use App\Models\FullProduct;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FullReactions
{
    public function put(Request $request, string $scope, object $message): void
    {
        app(FullFeatures::class)->authorize($request->user(), 'gamification');
        $data = $request->validate(['emoji' => ['nullable', 'in:❤️,👍,👏,🙂'],
            'product' => ['nullable', 'regex:/\Afull-[a-z0-9_-]{1,43}\z/', 'prohibits:emoji']]);
        $member = $request->user();
        $emoji = $data['emoji'] ?? null;
        $product = null;
        if (isset($data['product'])) {
            app(FullStore::class)->validateEmoji('[[e:'.$data['product'].']]', $member);
            $product = FullProduct::query()->where('code', $data['product'])->where('type', 'emoji')->value('id');
            abort_if($product === null, 422);
            $emoji = 'paid';
        } elseif ($emoji !== null) {
            abort_unless(app(PublicConfiguration::class)->snapshot()['flags']['unicode_emoji'], 403);
        }
        $key = ['message_id' => $message->id, 'user_id' => $member->id];
        $table = DB::table($this->table($scope));
        if ($emoji === null) {
            $table->where($key)->delete();
        } else {
            $table->upsert([$key + ['emoji' => $emoji, 'product_id' => $product]], array_keys($key), ['emoji', 'product_id']);
            $notify = $scope !== 'group' || DB::table('discussion_members')->where('group_id', $message->group_id)
                ->where('user_id', $message->user_id)->where('status', 'approved')->where('notifications_muted', false)->exists();
            if ($notify && $message->user_id !== null && $message->user_id !== $member->id) {
                app(MemberNotices::class)->record($message->user_id, 'full_reaction',
                    'full-reaction:'.$scope.':'.$message->id.':'.$member->id);
            }
        }
    }

    public function counts(string $scope, Collection $items, User $member): Collection
    {
        $features = app(FullFeatures::class);
        if (! $features->enabled('gamification') || $items->isEmpty()) {
            return collect();
        }
        $table = DB::table($this->table($scope).' as reaction')
            ->leftJoin('full_products as item', 'item.id', '=', 'reaction.product_id')
            ->whereIn('reaction.message_id', $items->pluck('id'))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('member_blocks')
                ->where(fn ($pair) => $pair->where('user_id', $member->id)->whereColumn('blocked_user_id', 'reaction.user_id'))
                ->orWhere(fn ($pair) => $pair->where('blocked_user_id', $member->id)->whereColumn('user_id', 'reaction.user_id')));
        if (! $features->enabled('shop_emoji')) {
            $table->whereNull('reaction.product_id')->where('reaction.emoji', '!=', 'paid');
        }
        if (! app(PublicConfiguration::class)->snapshot()['flags']['unicode_emoji']) {
            $table->whereNotNull('reaction.product_id');
        }

        return $table->selectRaw('reaction.message_id, reaction.emoji, item.code, count(*) as total')
            ->groupBy('reaction.message_id', 'reaction.emoji', 'item.code')->get()->groupBy('message_id')
            ->map(fn ($rows) => $rows->map(fn ($row) => ['emoji' => $row->code !== null ? '[[e:'.$row->code.']]' : $row->emoji,
                'count' => (int) $row->total])->values());
    }

    private function table(string $scope): string
    {
        return $scope === 'private' ? 'full_private_reactions' : 'full_reactions';
    }
}
