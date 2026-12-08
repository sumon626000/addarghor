<x-admin.owner-layout :title="__('library.title')">
    <section class="owner-panel">
        @isset($books)
            <p><a href="{{ route('owner.library.create') }}">{{ __('library.new') }}</a></p>
            <div class="owner-records">
                @forelse ($books as $entry)
                    <article class="owner-record">
                        <h3><a href="{{ route('owner.library.edit', $entry->id) }}">{{ app()->isLocale('bn') ? ($entry->title_bn ?: $entry->title) : $entry->title }}</a></h3>
                        <p class="owner-note">{{ strtoupper($entry->format) }} · {{ \App\Admin\InterfaceLabels::state($entry->published ? 'published' : 'draft') }}</p>
                    </article>
                @empty
                    <p class="owner-empty">{{ __('library.nothing') }}</p>
                @endforelse
            </div>
            {{ $books->links('components.admin.pagination') }}
        @else
            <a href="{{ route('owner.library.index') }}">{{ __('library.all') }}</a>
            <h2>{{ $book ? __('library.edit') : __('library.new') }}</h2>
            <form class="owner-form" method="post" enctype="multipart/form-data"
                action="{{ $book ? route('owner.library.update', $book->id) : route('owner.library.store') }}">
                @csrf
                <div class="owner-form-grid">
                    <label>{{ __('library.title_en') }} <input required name="title" maxlength="255" value="{{ old('title', $book->title ?? '') }}"></label>
                    <label>{{ __('library.title_bn') }} <input name="title_bn" maxlength="255" value="{{ old('title_bn', $book->title_bn ?? '') }}"></label>
                    <label>{{ __('library.author') }} <input name="author" maxlength="120" value="{{ old('author', $book->author ?? '') }}"></label>
                    <label>{{ __('library.category') }} <input name="category" maxlength="40" value="{{ old('category', $book->category ?? '') }}"></label>
                    <label>{{ __('library.language') }}
                        <select name="language" required>
                            @foreach (['bn' => 'বাংলা', 'en' => 'English', 'other' => app()->isLocale('bn') ? 'অন্যান্য' : 'Other'] as $code => $label)
                                <option value="{{ $code }}" @selected(old('language', $book->language ?? 'bn') === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('library.format') }}
                        <select name="format" required>
                            @foreach (['pdf', 'epub'] as $format)
                                <option value="{{ $format }}" @selected(old('format', $book->format ?? 'pdf') === $format)>{{ strtoupper($format) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('library.page_count') }} <input type="number" min="1" max="10000" required name="page_count" value="{{ old('page_count', $book->page_count ?? 1) }}"></label>
                    <label>{{ __('library.price') }} <input type="number" min="0" max="100000000" required name="price_minor" value="{{ old('price_minor', $book->price_minor ?? 0) }}"></label>
                    <label>{{ __('library.license') }} <input required name="license_reference" maxlength="255" value="{{ old('license_reference', $book->license_reference ?? '') }}"></label>
                    <label>{{ __('library.license_until') }} <input type="date" required name="license_until" value="{{ old('license_until', $book ? \Illuminate\Support\Carbon::createFromTimestamp($book->license_until, 'Asia/Dhaka')->subSecond()->toDateString() : '') }}"></label>
                </div>
                @foreach (['description_bn', 'description_en'] as $description)
                    <label>{{ __('library.'.$description) }} <textarea name="{{ $description }}" maxlength="5000" rows="4">{{ old($description, $book?->{$description}) }}</textarea></label>
                @endforeach
                <label>{{ __('library.cover') }} <input type="file" name="cover" accept="image/jpeg"></label>
                <label>{{ __('library.preview') }} <input type="file" name="preview" accept=".pdf,.epub"></label>
                <label>{{ __('library.content') }} <input type="file" name="content" accept=".pdf,.epub"></label>
                <label><input type="checkbox" name="distribution" value="1" @checked(old('distribution'))> {{ __('library.distribution') }}</label>
                <x-admin.confirmation-fields />
                <div class="owner-form-actions">
                    <button name="operation" value="draft">{{ __('library.draft') }}</button>
                    <button name="operation" value="publish">{{ __('library.publish') }}</button>
                    @if ($book?->published)
                        <button name="operation" value="unpublish">{{ __('library.unpublish') }}</button>
                    @endif
                </div>
            </form>
        @endisset
    </section>
</x-admin.owner-layout>
