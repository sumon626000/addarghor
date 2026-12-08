<x-admin.owner-layout :title="__('admin.group_chat')">
    @php($bn = app()->isLocale('bn'))
    <section class="owner-panel">
        <h2>{{ $bn ? 'ফ্রি চ্যাটের সীমা' : 'Free chat limits' }}</h2>
        <form method="POST" class="owner-form">
            @csrf
            <input type="hidden" name="action" value="chat_limits">
            <label>{{ $bn ? 'ফ্রি ও অতিথি চ্যাট' : 'Free and Guest chat' }}
                <select name="free_enabled">
                    <option value="1" @selected($chatAccess->free_enabled)>{{ $bn ? 'চালু' : 'Enabled' }}</option>
                    <option value="0" @selected(!$chatAccess->free_enabled)>{{ $bn ? 'বন্ধ' : 'Disabled' }}</option>
                </select>
            </label>
            <label>{{ $bn ? 'দৈনিক মোট মেসেজ (বাংলাদেশ সময়)' : 'Daily total messages (Bangladesh time)' }}
                <input type="number" name="daily_limit" min="1" max="10000" required value="{{ $chatAccess->daily_limit }}">
            </label>
            <x-admin.confirmation-fields />
            <button>{{ $bn ? 'সেভ করুন' : 'Save limits' }}</button>
        </form>
    </section>
    <section class="owner-panel">
        <h2>{{ $bn ? 'গ্রুপ তৈরি করুন' : 'Create a group' }}</h2>
        <form method="POST" class="owner-form">
            @csrf
            <input type="hidden" name="action" value="create">
            <label>{{ $bn ? 'বাংলা নাম' : 'Bangla name' }} <input name="name_bn" required maxlength="120"></label>
            <label>{{ $bn ? 'ইংরেজি নাম' : 'English name' }} <input name="name_en" required maxlength="120"></label>
            <x-admin.confirmation-fields />
            <button>{{ $bn ? 'গ্রুপ তৈরি' : 'Create group' }}</button>
        </form>
    </section>
    <section class="owner-panel">
        <h2>{{ $bn ? 'গ্রুপের সদস্য অনুমতি' : 'Group access' }}</h2>
        <form method="POST" class="owner-form">
            @csrf
            <label>{{ $bn ? 'গ্রুপ' : 'Group' }}
                <select name="group_id" required>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}">{{ $bn ? $group->name_bn : $group->name_en }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ $bn ? 'সদস্য আইডি' : 'Member ID' }} <input type="number" name="user_id" required min="1"></label>
            <label>{{ $bn ? 'গ্রুপে দায়িত্ব' : 'Group role' }}
                <select name="member_role">
                    <option value="">{{ $bn ? 'আগের দায়িত্ব রাখুন' : 'Keep current role' }}</option>
                    <option value="member">{{ $bn ? 'সদস্য' : 'Member' }}</option>
                    <option value="moderator">{{ $bn ? 'মডারেটর' : 'Moderator' }}</option>
                    <option value="owner">{{ $bn ? 'গ্রুপ মালিক' : 'Group owner' }}</option>
                </select>
            </label>
            <label>{{ $bn ? 'কাজ' : 'Action' }}
                <select name="action">
                    <option value="assign">{{ $bn ? 'যোগ করুন' : 'Add access' }}</option>
                    <option value="remove">{{ $bn ? 'সরান' : 'Remove access' }}</option>
                </select>
            </label>
            <x-admin.confirmation-fields />
            <button>{{ $bn ? 'সংরক্ষণ' : 'Save' }}</button>
        </form>
        <x-admin.pagination :paginator="$groups" />
    </section>
    <section class="owner-panel">
        <h2>{{ $bn ? 'যোগ দেওয়ার অনুরোধ' : 'Join requests' }}</h2>
        @forelse ($requests as $join)
            <form class="owner-form" method="post">
                @csrf
                <input type="hidden" name="group_id" value="{{ $join->group_id }}">
                <input type="hidden" name="user_id" value="{{ $join->user_id }}">
                <p>{{ $join->nickname ?: '#'.$join->user_id }} · {{ $bn ? 'গ্রুপ' : 'Group' }} #{{ $join->group_id }}</p>
                <x-admin.confirmation-fields />
                <div class="owner-form-actions">
                    <button name="action" value="approve">{{ $bn ? 'অনুমোদন' : 'Approve' }}</button>
                    <button name="action" value="decline">{{ $bn ? 'প্রত্যাখ্যান' : 'Decline' }}</button>
                </div>
            </form>
        @empty
            <p class="owner-empty">{{ $bn ? 'কোনো অনুরোধ নেই' : 'No pending requests' }}</p>
        @endforelse
    </section>
</x-admin.owner-layout>
