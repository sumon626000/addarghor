<?php

namespace App\Http\Controllers;

use App\Navigation\NavigationConfiguration;
use App\Admin\SensitiveAction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use JsonException;

final class NavigationConfigurationController
{
    public function published()
    {
        $id = DB::table('adda_navigation_state')->where('id', 1)->value('published_id');
        $config = $id === null ? NavigationConfiguration::defaults() : $this->configuration($id);

        $articles = array_values(array_intersect(
            array_column(array_filter($config['items'], fn ($item) => $item['visible']), 'id'),
            ['terms', 'privacy', 'about'],
        ));
        if ($articles !== []) {
            $published = DB::table('adda_pages')->whereIn('slug', $articles)
                ->whereIn('state', ['published', 'scheduled'])->where('publish_at', '<=', time())
                ->pluck('slug')->all();
            foreach ($config['items'] as &$item) {
                if (in_array($item['id'], $articles, true) && ! in_array($item['id'], $published, true)) {
                    $item['visible'] = false;
                }
            }
            unset($item);
        }

        foreach ($config['items'] as &$item) {
            if ($item['id'] === 'group') {
                $item['enabled'] = config('adda.group_chat_enabled') && ($id === null || $item['enabled']);
            } elseif ($item['id'] === 'chat') {
                $item['enabled'] = config('adda.direct_chat_enabled')
                    && (int) config('adda.direct_chat_retention_days') > 0
                    && ($id === null || $item['enabled']);
            }
        }
        unset($item);

        return response()->json(['version' => (int) $id, 'config' => $config])
            ->header('Cache-Control', 'public, max-age=60');
    }

    public function editor(Request $request)
    {
        $this->authorizeOwner($request);
        $state = DB::table('adda_navigation_state')->where('id', 1)->first();

        return view('owner-navigation', [
            'state' => $state,
            'config' => $state->draft_id ? $this->configuration($state->draft_id) : (
                $state->published_id ? $this->configuration($state->published_id) : NavigationConfiguration::defaults()
            ),
            'history' => DB::table('adda_navigation_versions')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function change(Request $request)
    {
        $this->authorizeOwner($request);
        $data = $request->validate([
            'operation' => ['required', 'in:draft,publish,restore,rollback'],
            'config' => ['required_if:operation,draft', 'nullable', 'string', 'max:25000'],
            'version' => ['nullable', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
            'password' => ['required', 'string', 'max:1024'],
        ]);
        SensitiveAction::verify($request->user(), $data['password']);

        DB::transaction(function () use ($request, $data): void {
            $state = DB::table('adda_navigation_state')->where('id', 1)->lockForUpdate()->first();
            $action = $data['operation'];
            $source = in_array($action, ['publish', 'rollback'], true) ? ($data['version'] ?? null) : null;
            if ($action === 'publish') {
                abort_unless($source !== null && (int) $source === (int) $state->draft_id, 409);
            }
            if ($action === 'rollback') {
                abort_unless($source && DB::table('adda_navigation_versions')->where('id', $source)
                    ->whereIn('action', ['publish','restore','rollback'])->exists(), 404);
            }

            $configuration = match ($action) {
                'draft' => $this->decodeDraft($data['config']),
                'restore' => NavigationConfiguration::defaults(),
                default => $this->configuration((int) $source),
            };
            $version = DB::table('adda_navigation_versions')->insertGetId([
                'configuration' => json_encode(NavigationConfiguration::validate($configuration), JSON_THROW_ON_ERROR),
                'action' => $action,
                'admin_id' => $request->user()->id,
                'reason' => $data['reason'],
                'source_id' => $source,
                'created_at' => now(),
            ]);
            DB::table('adda_navigation_state')->where('id', 1)->update($action === 'draft'
                ? ['draft_id' => $version]
                : ['published_id' => $version, 'draft_id' => null]);
        }, 3);

        return back()->with('status', 'admin.navigation_saved');
    }

    private function authorizeOwner(Request $request): void
    {
        abort_unless(config('adda.admin_enabled') && $request->user()?->enabled && $request->user()?->role === 'owner', 403);
    }

    private function configuration(int $id): array
    {
        return json_decode(DB::table('adda_navigation_versions')->where('id', $id)->value('configuration'), true, flags: JSON_THROW_ON_ERROR);
    }

    private function decodeDraft(string $value): array
    {
        try {
            $decoded = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
            if (is_array($decoded)) {
                return $decoded;
            }
        } catch (JsonException) {
        }
        throw ValidationException::withMessages(['config' => 'Enter a valid navigation JSON object.']);
    }
}
