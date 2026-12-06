<x-admin.owner-layout :title="__('admin.website_content')" :description="__('admin.cms_description')">
    @foreach (collect([null])->concat($pages->items()) as $page)
        <section class="owner-panel">
            <details class="owner-editor" @if (! $page) open @endif>
                <summary>{{ $page?->{app()->isLocale('en') ? 'title_en' : 'title_bn'} ?? __('admin.new_page') }}</summary>
                <form class="owner-form" method="post" action="{{ url('/owner/cms') }}" autocomplete="off">
                    @csrf
                    <label>URL slug <input name="slug" required value="{{ $page?->slug }}" @readonly($page !== null)></label>
                    <div class="owner-form-grid">
                        @foreach (['bn', 'en'] as $locale)
                            <label>{{ __('admin.title_'.$locale) }} <input name="title_{{ $locale }}" required value="{{ $page?->{'title_'.$locale} }}"></label>
                        @endforeach
                        @foreach (['bn', 'en'] as $locale)
                            <label>{{ __('admin.body_'.$locale) }} <textarea name="body_{{ $locale }}" required>{{ $page?->{'body_'.$locale} }}</textarea></label>
                        @endforeach
                        <label>{{ __('admin.publishing_status') }}
                            <select name="state">
                                @foreach (['draft' => __('admin.draft'), 'scheduled' => __('admin.scheduled'), 'published' => __('admin.published'), 'archived' => __('admin.archived')] as $state => $label)
                                    <option value="{{ $state }}" @selected(($page?->state ?? 'draft') === $state)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>{{ __('admin.publish_at') }} <input type="number" name="publish_at" value="{{ $page?->publish_at }}"></label>
                    </div>
                    <x-admin.confirmation-fields :reason="false" />
                    <div class="owner-form-actions"><button>{{ __('admin.save_page') }}</button></div>
                </form>
                @if ($page)
                    <details class="owner-details owner-panel-stack">
                        <summary>{{ __('admin.restore_previous') }}</summary>
                        <form class="owner-form owner-inline-form" method="post" action="{{ url('/owner/cms/'.$page->id.'/rollback') }}" autocomplete="off">
                            @csrf
                            <x-admin.confirmation-fields :reason="false" />
                            <div class="owner-form-actions"><button class="owner-danger">{{ __('admin.restore_revision') }}</button></div>
                        </form>
                    </details>
                @endif
            </details>
        </section>
    @endforeach
    {{ $pages->links('components.admin.pagination') }}
</x-admin.owner-layout>
