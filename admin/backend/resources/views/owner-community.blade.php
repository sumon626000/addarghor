<x-admin.owner-layout :title="__('board.title')">
    @php
        $label = fn ($bn, $en) => app()->isLocale('bn') ? $bn : $en;
        $types = [
            'announcement' => $label('ঘোষণা', 'Announcement'),
            'question' => $label('আজকের প্রশ্ন', 'Question'),
            'discussion' => $label('বইয়ের আলোচনা', 'Book discussion'),
            'poll' => $label('মতামত ভোট', 'Poll'),
            'reading' => $label('সাপ্তাহিক পাঠচক্র', 'Reading circle'),
            'deed' => $label('ভালো কাজ', 'Good deed'),
        ];
    @endphp
    <section class="owner-panel">
        <h2>{{ $label('পোস্ট প্রকাশ', 'Publish a post') }}</h2>
        <form method="post" action="{{ route('owner.community.create') }}" class="owner-form">
            @csrf
            <label>{{ $label('ধরন', 'Type') }}
                <select name="kind" required>
                    @foreach (array_diff_key($types, ['deed' => true]) as $value => $caption)
                        <option value="{{ $value }}" @selected(old('kind') === $value)>{{ $caption }}</option>
                    @endforeach
                </select>
            </label>
            <div class="owner-form-grid">
                <label>বাংলা শিরোনাম <input name="title_bn" maxlength="160" required value="{{ old('title_bn') }}"></label>
                <label>English title <input name="title_en" maxlength="160" required value="{{ old('title_en') }}"></label>
                <label>বাংলা পোস্ট <textarea name="body_bn" maxlength="3000" required rows="5">{{ old('body_bn') }}</textarea></label>
                <label>English post <textarea name="body_en" maxlength="3000" required rows="5">{{ old('body_en') }}</textarea></label>
                <label>পোলের বাংলা অপশন, প্রতি লাইনে একটি <textarea name="options_bn" maxlength="600" rows="4">{{ old('options_bn') }}</textarea></label>
                <label>English poll options, one per line <textarea name="options_en" maxlength="600" rows="4">{{ old('options_en') }}</textarea></label>
                <label>{{ $label('অনুষ্ঠান আইডি', 'Event ID') }} <input type="number" name="event_id" min="1" value="{{ old('event_id') }}"></label>
                <label>{{ $label('আলোচনা গ্রুপ আইডি', 'Discussion group ID') }} <input type="number" name="group_id" min="1" value="{{ old('group_id') }}"></label>
            </div>
            <label><input type="checkbox" name="pinned" value="1" @checked(old('pinned'))> {{ $label('পিন করুন', 'Pin post') }}</label>
            <x-admin.confirmation-fields />
            <div class="owner-form-actions"><button>{{ $label('প্রকাশ', 'Publish') }}</button></div>
        </form>
    </section>
    <section class="owner-panel">
        <h2>{{ $label('পোস্ট ও পর্যালোচনা', 'Posts and moderation') }}</h2>
        <p><a href="{{ route('moderation.index') }}">{{ __('moderation.title') }}</a></p>
        <div class="owner-records">
            @foreach ($posts as $post)
                <article class="owner-record">
                    <h3>#{{ $post->id }} · {{ app()->isLocale('bn') ? $post->title_bn : $post->title_en }}</h3>
                    <p>{{ $types[$post->kind] }} · {{ \App\Admin\InterfaceLabels::state($post->state) }}
                        @if ($post->pinned) · {{ $label('পিন করা', 'Pinned') }} @endif
                    </p>
                    <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ app()->isLocale('bn') ? $post->body_bn : $post->body_en }}</p>
                    @unless ($post->state === 'hidden')
                        <form method="post" action="{{ route('owner.community.change', $post->id) }}" class="owner-form">
                            @csrf
                            <select name="action" aria-label="{{ $label('পোস্টের কাজ', 'Post action') }}">
                                @if ($post->state === 'pending')
                                    <option value="approve">{{ $label('অনুমোদন ও প্রকাশ', 'Approve and publish') }}</option>
                                @else
                                    <option value="{{ $post->pinned ? 'unpin' : 'pin' }}">{{ $post->pinned ? $label('পিন সরান', 'Unpin') : $label('পিন করুন', 'Pin') }}</option>
                                @endif
                                <option value="hide">{{ $label('পোস্ট লুকান', 'Hide post') }}</option>
                            </select>
                            <x-admin.confirmation-fields />
                            <div class="owner-form-actions"><button>{{ $label('সংরক্ষণ', 'Save') }}</button></div>
                        </form>
                    @endunless
                </article>
            @endforeach
        </div>
        {{ $posts->links('components.admin.pagination') }}
    </section>
</x-admin.owner-layout>
