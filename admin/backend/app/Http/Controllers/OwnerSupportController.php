<?php

namespace App\Http\Controllers;

use App\Admin\SensitiveAction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class OwnerSupportController
{
    public function index(Request $request)
    {
        $this->owner($request);
        $state = $request->validate(['state' => ['nullable', 'in:open,reopened,resolved,closed']])['state'] ?? null;
        $tickets = DB::table('adda_tickets')->when($state, fn ($q) => $q->where('state', $state))
            ->orderByDesc('updated_at')->orderByDesc('id')->paginate(25)->withQueryString();

        return response()->view('owner-support', compact('tickets', 'state'))->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, int $id)
    {
        $this->owner($request);
        $ticket = DB::table('adda_tickets')->where('id', $id)->first();
        abort_unless($ticket, 404);
        $messages = DB::table('adda_ticket_messages')->where('ticket_id', $id)->orderByDesc('id')->paginate(30);
        $requestId = (string) Str::uuid();

        return response()->view('owner-support', compact('ticket', 'messages', 'requestId'))->header('Cache-Control', 'no-store');
    }

    public function reply(Request $request, int $id)
    {
        $this->owner($request);
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'body' => ['required', 'string', 'max:4000'],
            'resolve' => ['sometimes', 'boolean'],
            'password' => ['required', 'string', 'max:1024'],
        ]);
        SensitiveAction::verify($request->user(), $data['password']);
        DB::transaction(function () use ($request, $id, $data): void {
            $query = DB::table('adda_tickets')->where('id', $id);
            $ticket = $query->lockForUpdate()->first();
            abort_unless($ticket, 404);
            $existing = DB::table('adda_ticket_messages')->where('ticket_id', $id)
                ->where('request_id', $data['request_id'])->first();
            if ($existing) {
                abort_unless($existing->actor === 'admin' && $existing->body === $data['body'], 409);
                return;
            }
            abort_unless(in_array($ticket->state, ['open', 'reopened'], true), 409);
            $now = now();
            $next = ($data['resolve'] ?? false) ? 'resolved' : $ticket->state;
            $message = DB::table('adda_ticket_messages')->insertGetId([
                'ticket_id' => $id, 'request_id' => $data['request_id'], 'actor' => 'admin',
                'body' => $data['body'], 'created_at' => $now, 'updated_at' => $now,
            ]);
            $query->update(['state' => $next, 'updated_at' => $now]);
            DB::table('adda_notifications')->insert([
                'user_id' => $ticket->user_id, 'dedup_key' => 'support-reply:'.$id.':'.$message,
                'title_bn' => 'সহায়তা টিকিটের উত্তর', 'title_en' => 'Support ticket reply',
                'body_bn' => "টিকিট #{$id}-এর উত্তর দেখতে সহায়তা খুলুন।",
                'body_en' => "Open Support to read the reply to ticket #{$id}.",
                'available_at' => $now,
            ] + \App\Notifications\InboxAlerts::fields('support', $id, $now));
            DB::table('admin_action_log')->insert([
                'admin_id' => $request->user()->id, 'member_id' => $ticket->user_id,
                'action' => 'support.reply', 'reason' => 'Support ticket reply',
                'before' => json_encode(['ticket' => $id, 'state' => $ticket->state], JSON_THROW_ON_ERROR),
                'after' => json_encode(['ticket' => $id, 'state' => $next, 'message' => $message], JSON_THROW_ON_ERROR),
                'created_at' => $now,
            ]);
        }, 3);

        return redirect()->route('owner.support.show', $id)->with('status', __('support.reply_saved'));
    }

    private function owner(Request $request): void
    {
        abort_unless(config('adda.admin_enabled') && $request->user()?->enabled &&
            $request->user()?->role === 'owner', 403);
    }
}
