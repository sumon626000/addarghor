<x-admin.owner-layout :title="__('moderation.title')" :restricted="$admin->role !== 'owner'">
    @php
        $t = fn ($bn, $en) => app()->isLocale('bn') ? $bn : $en;
        $states = [
            'submitted' => $t('জমা হয়েছে', 'Submitted'),
            'reviewing' => $t('পর্যালোচনায়', 'In review'),
            'resolved' => $t('সমাধান হয়েছে', 'Resolved'),
            'dismissed' => $t('খারিজ', 'Dismissed'),
        ];
        $scopes = [
            'group' => $t('গ্রুপ মেসেজ', 'Group message'), 'direct' => $t('ব্যক্তিগত মেসেজ', 'Private message'),
            'community' => $t('কমিউনিটি পোস্ট', 'Community post'), 'group_member' => $t('গ্রুপ সদস্য', 'Group member'),
        ];
    @endphp
    @if ($admin->role === 'moderator')
        <form action="{{ route('moderation.logout') }}" method="post" class="owner-form">
            @csrf
            <div class="owner-form-actions"><button>{{ $t('সাইন আউট', 'Sign out') }}</button></div>
        </form>
    @endif
    @isset($report)
        <section class="owner-panel">
            <a href="{{ route('moderation.index') }}">{{ $t('রিপোর্টের তালিকা', 'Report list') }}</a>
            <h2>#{{ $report->id }} · {{ $scopes[$report->scope] }}</h2>
            <p>{{ $states[$report->state] }} · {{ $report->created_at }}</p>
            <h3>{{ $t('রিপোর্টের কারণ', 'Reported reason') }}</h3>
            <p style="overflow-wrap: anywhere; white-space: pre-wrap">{{ $report->reason }}</p>
            <h3>{{ $t('রিপোর্ট করা কনটেন্ট', 'Reported content') }}</h3>
            @if ($report->evidence === 'photo')
                <a href="{{ route('moderation.photo', $report->id) }}">{{ $t('রিপোর্ট করা ছবি খুলুন', 'Open reported photo') }}</a>
            @elseif ($evidence !== null && $evidence !== '')
                <p style="overflow-wrap: anywhere; white-space: pre-wrap">{{ $evidence }}</p>
            @else
                <p>{{ $t('কনটেন্ট আর উপলভ্য নেই।', 'The content is no longer available.') }}</p>
            @endif
        </section>
        @if ($audit->isNotEmpty())
            <section class="owner-panel">
                <h2>{{ $t('সিদ্ধান্তের ইতিহাস', 'Decision history') }}</h2>
                @foreach ($audit as $entry)
                    <article class="owner-record">
                        <p>{{ $entry->reason }}</p>
                        <p class="owner-note">{{ $entry->created_at }}</p>
                    </article>
                @endforeach
            </section>
        @endif
        @if (in_array($report->state, ['submitted','reviewing'], true))
            @if ($admin->role === 'owner' && $moderators->isNotEmpty())
                <section class="owner-panel">
                    <h2>{{ $t('মডারেটর বরাদ্দ', 'Assign moderator') }}</h2>
                    <form method="post" class="owner-form" action="{{ route('moderation.change', $report->id) }}">
                        @csrf
                        <input type="hidden" name="action" value="assign">
                        <label>{{ $t('মডারেটর', 'Moderator') }}
                            <select required name="assigned_id">
                                @foreach ($moderators as $moderator)
                                    <option value="{{ $moderator->id }}" @selected($report->assigned_id === $moderator->id)>{{ $moderator->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <x-admin.confirmation-fields />
                        <div class="owner-form-actions"><button>{{ $t('বরাদ্দ করুন', 'Assign') }}</button></div>
                    </form>
                </section>
            @endif
            <section class="owner-panel">
                <h2>{{ $t('সিদ্ধান্ত', 'Decision') }}</h2>
                <form class="owner-form" method="post" action="{{ route('moderation.change', $report->id) }}">
                    @csrf
                    <label>{{ $t('কাজ', 'Action') }}
                        <select name="action">
                            @if ($report->state === 'submitted')
                                <option value="review">{{ $t('পর্যালোচনা শুরু', 'Start review') }}</option>
                            @else
                                <option value="resolve">{{ $t('সমাধান চিহ্নিত করুন', 'Mark resolved') }}</option>
                                <option value="dismiss">{{ $t('খারিজ করুন', 'Dismiss') }}</option>
                                @if ($report->scope !== 'group_member')
                                    <option value="remove">{{ $t('কনটেন্ট লুকিয়ে সমাধান করুন', 'Hide content and resolve') }}</option>
                                @endif
                                @if ($report->subject_id && in_array($report->scope, ['group','direct','group_member'], true))
                                    <option value="mute">{{ $t('এই চ্যাটে ২৪ ঘণ্টা মিউট করুন', 'Mute in this chat for 24 hours') }}</option>
                                @endif
                            @endif
                        </select>
                    </label>
                    <x-admin.confirmation-fields />
                    <div class="owner-form-actions"><button>{{ $t('সংরক্ষণ', 'Save') }}</button></div>
                </form>
            </section>
        @endif
    @else
        <section class="owner-panel">
            <form method="get" class="owner-form owner-inline-form">
                <label>{{ $t('অবস্থা', 'Status') }}
                    <select name="state">
                        <option value="">{{ $t('সব রিপোর্ট', 'All reports') }}</option>
                        @foreach ($states as $value => $label)
                            <option value="{{ $value }}" @selected(request('state') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="owner-form-actions"><button>{{ $t('ফিল্টার', 'Filter') }}</button></div>
            </form>
            <div class="owner-records">
                @forelse ($reports as $entry)
                    <article class="owner-record">
                        <h3><a href="{{ route('moderation.show', $entry->id) }}">#{{ $entry->id }} · {{ $scopes[$entry->scope] }}</a></h3>
                        <p class="owner-note">{{ $states[$entry->state] }} · {{ $entry->created_at }}</p>
                    </article>
                @empty
                    <p class="owner-empty">{{ $t('কোনো রিপোর্ট নেই।', 'No reports found.') }}</p>
                @endforelse
            </div>
            {{ $reports->links('components.admin.pagination') }}
        </section>
        @if ($admin->role === 'owner')
            <section class="owner-panel">
                <h2>{{ $t('মডারেটর অ্যাকাউন্ট তৈরি করুন', 'Create moderator account') }}</h2>
                <form method="post" action="{{ route('moderation.create') }}" class="owner-form">
                    @csrf
                    <label>{{ $t('নাম', 'Name') }} <input name="name" required maxlength="100"></label>
                    <label>{{ $t('ইমেইল', 'Email') }} <input type="email" name="email" required maxlength="254"></label>
                    <label>{{ $t('মডারেটরের পাসওয়ার্ড', 'Moderator password') }}
                        <input type="password" name="moderator_password" required minlength="16" maxlength="72" autocomplete="new-password">
                    </label>
                    <x-admin.confirmation-fields />
                    <div class="owner-form-actions"><button>{{ $t('তৈরি করুন', 'Create') }}</button></div>
                </form>
            </section>
        @endif
    @endisset
</x-admin.owner-layout>
