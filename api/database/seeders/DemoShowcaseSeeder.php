<?php

namespace Database\Seeders;

use App\Models\Adda;
use App\Models\CommunityContent;
use App\Models\DiscussionGroup;
use App\Models\LibraryBook;
use App\Models\MusicTrack;
use App\Models\User;
use App\Services\DemoMembers;
use App\Services\LibraryPdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);
        $this->call([RolePermissionSeeder::class, MembershipPackageSeeder::class, HelpPoliciesSeeder::class]);

        $bookPath = $this->copyMedia('adda-demo-reader.pdf', 'library/source');
        $pageCount = app(LibraryPdf::class)->pages(Storage::disk('local')->path($bookPath));
        $tracks = [
            ['Quiet Evening', 'শান্ত সন্ধ্যা', $this->copyMedia('adda-demo-evening.mp3', 'music/tracks')],
            ['Morning Melody', 'সকালের সুর', $this->copyMedia('adda-demo-morning.mp3', 'music/tracks')],
        ];

        DB::transaction(function () use ($bookPath, $pageCount, $tracks): void {
            app(DemoMembers::class)->seed();
            $members = User::query()->where('is_demo', true)
                ->whereIn('email', array_map(fn (int $i) => "adda-demo-{$i}@example.invalid", range(1, 5)))
                ->orderBy('email')->get();
            $this->groups($members);
            $this->media($bookPath, $pageCount, $tracks);
            $this->community();
        });
    }

    private function groups(Collection $members): void
    {
        $topics = [
            ['Tea and Talk', 'চা ও আড্ডা', 'What made you smile today?', 'আজ কী দেখে আপনার হাসি পেল?'],
            ['Book Club', 'বইপোকাদের আড্ডা', 'What book are you reading?', 'এখন কোন বই পড়ছেন?'],
            ['Music Corner', 'গানের আড্ডা', 'What do you listen to on rainy days?', 'বৃষ্টির দিনে কী শুনতে ভালো লাগে?'],
        ];
        foreach ($topics as $index => [$en, $bn, $prompt, $promptBn]) {
            $title = $en.' (Demo)';
            $group = DiscussionGroup::query()->whereNull('owner_id')->where('title->en', $title)->first() ?? new DiscussionGroup;
            $group->fill([
                'title' => ['en' => $title, 'bn' => $bn.' (ডেমো)'],
                'description' => ['en' => $prompt, 'bn' => $promptBn],
                'capacity' => 50, 'published' => true,
            ])->save();
            foreach ($members as $member) {
                DB::table('discussion_members')->insertOrIgnore([
                    'group_id' => $group->id, 'user_id' => $member->id,
                    'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            foreach ([$promptBn, $prompt] as $language => $message) {
                DB::table('discussion_messages')->insertOrIgnore([
                    'group_id' => $group->id, 'user_id' => $members[$language]->id,
                    'client_id' => sprintf('d3e00000-0000-4000-8000-%012d', $index * 2 + $language + 1),
                    'body' => $message, 'mentions' => '[]', 'created_at' => now(),
                ]);
            }
        }
    }

    private function media(string $bookPath, int $pageCount, array $tracks): void
    {
        $title = 'A Little Book of Adda (Demo)';
        $book = LibraryBook::query()->where('title->en', $title)->first() ?? new LibraryBook;
        $book->fill([
            'title' => ['en' => $title, 'bn' => 'আড্ডার ছোট বই (ডেমো)'],
            'description' => ['en' => 'Two short pages to try the reader.', 'bn' => 'রিডার পরীক্ষা করার জন্য দুই পৃষ্ঠার ছোট বই।'],
            'author' => 'Addar Ghor Demo', 'category' => 'Demo', 'license_source' => 'own',
            'license_note' => 'Original demo text for reader testing.', 'members_only' => true,
            'offline_allowed' => true, 'pinned' => true, 'publish_at' => now(),
        ])->save();
        $book->editions()->updateOrCreate(['path' => $bookPath], [
            'label' => 'Demo edition', 'active' => true, 'page_count' => $pageCount,
        ]);

        foreach ($tracks as [$en, $bn, $path]) {
            MusicTrack::query()->updateOrCreate(['audio_path' => $path], [
                'title' => ['en' => $en.' (Demo)', 'bn' => $bn.' (ডেমো)'],
                'artist' => 'Addar Ghor Demo', 'category' => 'Demo Instrumental',
                'license_source' => 'own', 'license_note' => 'Original synthetic melody for local testing.',
                'published_at' => now(), 'rights_end_at' => null,
            ]);
        }
    }

    private function community(): void
    {
        $title = 'Tea and Stories (Demo)';
        $event = Adda::query()->where('title->en', $title)->first() ?? new Adda;
        $start = now()->addDays(7)->setTime(12, 0);
        $event->fill([
            'title' => ['en' => $title, 'bn' => 'চা ও গল্প (ডেমো)'],
            'body' => ['en' => 'A sample event for testing bookings.', 'bn' => 'বুকিং পরীক্ষার জন্য নমুনা আড্ডা।'],
            'venue' => ['en' => 'Demo venue', 'bn' => 'ডেমো ভেন্যু'],
            'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2),
            'booking_closes_at' => $start->copy()->subHour(),
            'cancellation_closes_at' => $start->copy()->subHours(2),
            'seats' => 30, 'night_meal' => false, 'status' => 'open',
        ])->save();

        $title = 'Welcome to the Addar Ghor demo';
        $notice = CommunityContent::query()->where('kind', 'announcement')
            ->where('title->en', $title)->first() ?? new CommunityContent;
        $notice->fill([
            'kind' => 'announcement', 'title' => ['en' => $title, 'bn' => 'আড্ডার ঘরের ডেমোতে স্বাগতম'],
            'body' => ['en' => 'Try an adda booking, a group chat, the reader and the music player.', 'bn' => 'বুকিং, গ্রুপ চ্যাট, বই ও গান পরীক্ষা করুন।'],
            'publish_at' => now(), 'pinned' => true,
        ])->save();
    }

    private function copyMedia(string $name, string $directory): string
    {
        $path = $directory.'/'.$name;
        if (! Storage::disk('local')->put($path, file_get_contents(__DIR__.'/media/'.$name))) {
            throw new RuntimeException('Failed to store demo media.');
        }

        return $path;
    }
}
