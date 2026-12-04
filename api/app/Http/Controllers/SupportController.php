<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\HelpArticle;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupportController
{
    public function policies(): JsonResponse
    {
        return ApiResponse::success(['items' => HelpArticle::query()->current()->where('kind', 'policy')->orderBy('code')->get()]);
    }

    public function faq(Request $request): JsonResponse
    {
        $q = $request->validate(['q' => ['sometimes', 'string', 'max:100'], 'category' => ['sometimes', 'string', 'max:60']]);
        $rows = HelpArticle::query()->current()->where('kind', 'faq')->when(isset($q['category']), fn ($row) => $row->where('category', $q['category']));
        if (! empty($q['q'])) {
            $term = '%'.strtr(mb_strtolower($q['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $rows->whereRaw("(lower(cast(title as text)) like ? escape '!' or lower(cast(body as text)) like ? escape '!')", [$term, $term]);
        }
        $page = $rows->orderBy('category')->orderBy('id')->paginate(25);

        return ApiResponse::success(['items' => $page->items(), 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
            'categories' => HelpArticle::query()->current()->where('kind', 'faq')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')]);
    }

    public function consent(Request $request): JsonResponse
    {
        $ids = $request->validate(['articles' => ['required', 'array', 'min:1', 'max:9'], 'articles.*' => ['integer', 'distinct', 'min:1']])['articles'];
        $user = $request->user()->id;
        DB::transaction(function () use ($ids, $user): void {
            $articles = HelpArticle::query()->current()->where('kind', 'policy')->whereIn('id', $ids)->pluck('id');
            abort_if($articles->count() !== count($ids), 409);
            DB::table('help_policy_consents')->insertOrIgnore($articles->map(fn ($id) => [
                'user_id' => $user, 'article_id' => $id, 'accepted_at' => now(),
            ])->all());
        });

        return ApiResponse::success(['required' => HelpArticle::needsConsent($user)]);
    }

    public function pending(Request $request): JsonResponse
    {
        $rows = HelpArticle::query()->current()->where('kind', 'policy')->where('requires_consent', true)
            ->whereNotIn('id', DB::table('help_policy_consents')->where('user_id', $request->user()->id)->select('article_id'))->get();

        return ApiResponse::success(['items' => $rows], headers: ['Cache-Control' => 'no-store']);
    }

    public function tickets(Request $request): JsonResponse
    {
        $page = SupportTicket::query()->where('user_id', $request->user()->id)->orderByDesc('updated_at')->orderByDesc('id')->paginate(20);

        return ApiResponse::success(['items' => $page->items(), 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null],
            headers: ['Cache-Control' => 'no-store']);
    }

    public function ticket(Request $request, int $id): JsonResponse
    {
        $ticket = SupportTicket::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $replies = DB::table('support_replies')->where('ticket_id', $id)->orderBy('id')->paginate(40, ['body', 'created_at']);

        return ApiResponse::success(['ticket' => $ticket, 'replies' => $replies->items(),
            'next_page' => $replies->hasMorePages() ? $replies->currentPage() + 1 : null], headers: ['Cache-Control' => 'no-store']);
    }

    public function submit(Request $request): JsonResponse
    {
        $data = $request->validate(['kind' => ['required', Rule::in(SupportTicket::KINDS)],
            'subject' => ['required', 'string', 'max:160'], 'body' => ['required', 'string', 'max:6000'],
            'book_id' => ['nullable', 'integer', 'exists:library_books,id', 'prohibited_unless:kind,copyright']]);
        $ticket = SupportTicket::query()->create($data + ['user_id' => $request->user()->id]);

        return ApiResponse::success(['id' => $ticket->id], 201);
    }
}
