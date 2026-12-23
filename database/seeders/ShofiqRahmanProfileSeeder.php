<?php

namespace Database\Seeders;

use App\Models\AuthorAchievement;
use App\Models\AuthorEvent;
use App\Models\AuthorProfile;
use App\Models\Setting;
use App\Support\CacheKeys;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ShofiqRahmanProfileSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Update existing AuthorProfile while preserving uploaded avatar/cover paths
            $profile = AuthorProfile::firstOrCreate(
                ['pen_name' => 'Shofiq Rahman'],
                [
                    'name' => 'Shorif Mohammad Shafiqul Alam',
                    'location' => 'Dhaka, Bangladesh',
                    'email_public' => 'info@shofiqrahman.com',
                    'website' => 'https://shofiqrahman.com/',
                    'is_active' => true,
                ]
            );

            $bioMd = implode("\n\n", [
                '**সফিক রহমান (Shofiq Rahman)** বাংলাদেশের একজন সমকালীন লেখক, অনুবাদক এবং প্রকাশনা সংস্থা **অনার্য পাবলিকেশন্স (Anarjo Publications)**-এর স্বত্বাধিকারী ও প্রকাশক। তাঁর মূল নাম **Shorif Mohammad Shafiqul Alam**।',
                'তিনি মূলত শিশু-কিশোর সাহিত্য, কবিতা, অনুবাদ কবিতা, রম্য পদ্য, ছোটগল্প ও প্রবন্ধ রচনার জন্য পাঠকমহলে পরিচিত। সহজ-সরল ভাষা, কল্পনার উচ্ছ্বাস, প্রাত্যহিক জীবনের সূক্ষ্ম পর্যবেক্ষণ এবং সমাজবাস্তবতার মিশেলে তাঁর লেখাগুলো ছোট-বড় সব বয়সী পাঠকের মন ছুঁয়ে যায়।',
                'শিশুদের জন্য রচিত *বোকাইচন্দ্রের ভূত বন্ধুরা*, *লাল মুরগির গম চাষ*, *আনন্দের স্কুল*, *ভূতের ছানা মূর্ধন্য-ণ*, *বোকাদের গল্প*, *বাঘ আর বকের গল্প*, *মেঠো ইঁদুরের ছানা*, *চাঁদের ডিম* ও বিশ্বসাহিত্যের বাংলা রূপান্তর *এলিস ইন ওয়ান্ডারল্যান্ড* তাঁর উল্লেখযোগ্য কাজ। পাশাপাশি *মহাকালের বিমূর্ত ডানা* (অনুবাদ কবিতা), *ভোকাট্টা* (গাঁথা ও গীতি/রম্য কবিতা), *মা এবং অনন্তকালের অপ্রাপ্তি* (প্রবন্ধ) ও *সূর্যের সমুদ্র স্নান* (সমকালীন ছোটগল্প) তাঁর বহুমাত্রিক সাহিত্যচর্চার স্বাক্ষর বহন করে।',
                '*বিশেষ দ্রষ্টব্য: সাংবাদিক ও কলামিস্ট শফিক রেহমান এবং লেখক সফিক রহমান সম্পূর্ণ ভিন্ন দুই ব্যক্তি।*',
            ]);

            $achievementsSummaryMd = implode("\n", [
                '- **প্রকাশনা ও নেতৃত্ব:** অনার্য পাবলিকেশন্স (Anarjo Publications)-এর স্বত্বাধিকারী ও প্রকাশক হিসেবে বাংলাদেশের সমকালীন প্রকাশনা শিল্পে সক্রিয় ভূমিকা।',
                '- **বিস্তৃত গ্রন্থতালিকা:** শিশু-কিশোর সাহিত্য, কবিতা, অনুবাদ, ছোটগল্প ও প্রবন্ধ মিলিয়ে ১৯+ প্রকাশিত গ্রন্থ অনার্য পাবলিকেশন্স, গোল্ডেন বুকস ও পাঞ্জেরী পাবলিকেশন্স থেকে প্রকাশিত।',
                '- **অনুবাদ ও রূপান্তর:** *মহাকালের বিমূর্ত ডানা (Abstract Wings of Eternal Time)* এবং *এলিস ইন ওয়ান্ডারল্যান্ড*-এর মতো অনুবাদ ও রূপান্তরধর্মী গ্রন্থের মাধ্যমে বাংলা পাঠকদের জন্য বিশ্বসাহিত্যের সংযোগ।',
            ]);

            $profile->fill([
                'name' => 'Shorif Mohammad Shafiqul Alam',
                'pen_name' => 'Shofiq Rahman',
                'location' => 'Dhaka, Bangladesh',
                'email_public' => $profile->email_public ?: 'info@shofiqrahman.com',
                'website' => $profile->website ?: 'https://shofiqrahman.com/',
                'bio_md' => $bioMd,
                'achievements_summary_md' => $achievementsSummaryMd,
                'is_active' => true,
            ])->save();

            // 2. Replace duplicate/fake demo achievements with verified milestones
            AuthorAchievement::where('author_profile_id', $profile->id)->delete();

            $achievements = [
                [
                    'title' => 'অনার্য পাবলিকেশন্স — স্বত্বাধিকারী ও প্রকাশক',
                    'year' => 'চলমান',
                    'description_md' => 'ঢাকাভিত্তিক প্রকাশনা সংস্থা **অনার্য পাবলিকেশন্স (Anarjo Publications)** পরিচালনা এবং বাংলা সাহিত্যের বিভিন্ন ধারার বই প্রকাশনা।',
                    'icon' => 'book',
                    'sort_order' => 10,
                ],
                [
                    'title' => '১৯+ প্রকাশিত গ্রন্থ ও বহুমাত্রিক সাহিত্যচর্চা',
                    'year' => '২০১০–২০২৪',
                    'description_md' => 'অনার্য পাবলিকেশন্স, গোল্ডেন বুকস এবং পাঞ্জেরী পাবলিকেশন্স থেকে শিশুসাহিত্য, কবিতা, ছোটগল্প, প্রবন্ধ ও অনুবাদ মিলিয়ে ১৯টিরও বেশি বই প্রকাশিত।',
                    'icon' => 'library',
                    'sort_order' => 20,
                ],
                [
                    'title' => 'মহাকালের বিমূর্ত ডানা (অনুবাদ কাব্যগ্রন্থ)',
                    'year' => '২০২০',
                    'description_md' => '*Abstract Wings of Eternal Time* শিরোনামে ১৩৬ পৃষ্ঠার অনুবাদ কাব্যগ্রন্থ প্রকাশ, যা জীবন, সময় ও অনন্ত যাত্রার ভাবনায় সমৃদ্ধ।',
                    'icon' => 'feather',
                    'sort_order' => 30,
                ],
                [
                    'title' => 'ভোকাট্টা (গাঁথা ও গীতি/রম্য কবিতা)',
                    'year' => '২০২৪',
                    'description_md' => 'সমাজের নানা অসংগতি ও প্রাত্যহিক অনুভূতিকে ঘিরে রচিত গাঁথা ও গীতি কবিতার গ্রন্থ *ভোকাট্টা* (অনার্য পাবলিকেশন্স) প্রকাশিত।',
                    'icon' => 'sparkles',
                    'sort_order' => 40,
                ],
            ];

            foreach ($achievements as $item) {
                AuthorAchievement::create($item + ['author_profile_id' => $profile->id]);
            }

            // 3. Replace duplicate/fake demo events with verified literary timeline
            AuthorEvent::where('author_profile_id', $profile->id)->delete();

            $events = [
                [
                    'happened_at' => '2024-02-01',
                    'headline' => 'ভোকাট্টা প্রকাশিত',
                    'description_md' => 'অনার্য পাবলিকেশন্স থেকে গাঁথা ও গীতি/রম্য কবিতার সংকলন **ভোকাট্টা** (ISBN: 9789849857813, ৮০ পৃষ্ঠা) প্রকাশিত।',
                    'location' => 'ঢাকা, বাংলাদেশ',
                    'sort_order' => 10,
                    'is_published' => true,
                ],
                [
                    'happened_at' => '2020-02-01',
                    'headline' => 'মহাকালের বিমূর্ত ডানা প্রকাশিত',
                    'description_md' => 'অনুবাদ কাব্যগ্রন্থ **মহাকালের বিমূর্ত ডানা** (*Abstract Wings of Eternal Time*, ১৩৬ পৃষ্ঠা, ISBN: 9789844250260) অনার্য পাবলিকেশন্স থেকে প্রকাশিত।',
                    'location' => 'ঢাকা, বাংলাদেশ',
                    'sort_order' => 20,
                    'is_published' => true,
                ],
                [
                    'happened_at' => '2018-01-01',
                    'headline' => 'বোকাদের গল্প — ৩য় সংস্করণ',
                    'description_md' => 'শিশুতোষ গল্পের বই **বোকাদের গল্প** (২৪ পৃষ্ঠা, ISBN: 9789848990162)-এর ৩য় সংস্করণ প্রকাশিত।',
                    'location' => 'ঢাকা, বাংলাদেশ',
                    'sort_order' => 30,
                    'is_published' => true,
                ],
                [
                    'happened_at' => '2013-01-01',
                    'headline' => 'চাঁদের ডিম — ২য় মুদ্রণ',
                    'description_md' => 'অনার্য থেকে প্রকাশিত শিশুতোষ বই **চাঁদের ডিম** (১৬ পৃষ্ঠা, ISBN: 9789848990605)-এর ২য় মুদ্রণ প্রকাশ।',
                    'location' => 'ঢাকা, বাংলাদেশ',
                    'sort_order' => 40,
                    'is_published' => true,
                ],
                [
                    'happened_at' => '2010-01-01',
                    'headline' => 'সূর্যের সমুদ্র স্নান ও মা এবং অনন্তকালের অপ্রাপ্তি',
                    'description_md' => 'একই বছরে অনার্য পাবলিকেশন্স থেকে সমকালীন ছোটগল্পের বই **সূর্যের সমুদ্র স্নান** (৬৩ পৃষ্ঠা) এবং প্রবন্ধ গ্রন্থ **মা এবং অনন্তকালের অপ্রাপ্তি** (৪৭ পৃষ্ঠা) প্রকাশিত।',
                    'location' => 'ঢাকা, বাংলাদেশ',
                    'sort_order' => 50,
                    'is_published' => true,
                ],
            ];

            foreach ($events as $event) {
                AuthorEvent::create($event + ['author_profile_id' => $profile->id]);
            }

            // 4. Update site & homepage author settings (preserving uploaded logos/photos)
            $settings = [
                'site_name' => 'সফিক রহমান',
                'tagline' => 'লেখক, অনুবাদক ও প্রকাশক · অনার্য পাবলিকেশন্স',
                'rss_title' => 'সফিক রহমান — RSS',
                'home_author_name' => 'সফিক রহমান (Shofiq Rahman)',
                'home_author_bio_md' => 'বাংলাদেশের সমকালীন লেখক, অনুবাদক এবং **অনার্য পাবলিকেশন্স (Anarjo Publications)**-এর স্বত্বাধিকারী ও প্রকাশক। শিশু-কিশোর সাহিত্য, কবিতা, অনুবাদ ও প্রবন্ধে তাঁর রয়েছে সমৃদ্ধ অবদান।',
                'meta_title' => 'সফিক রহমান (Shofiq Rahman) — লেখক, অনুবাদক ও প্রকাশক',
                'meta_description' => 'সফিক রহমান (Shofiq Rahman)-এর অফিশিয়াল ওয়েবসাইট। অনার্য পাবলিকেশন্সের স্বত্বাধিকারী ও প্রকাশক — শিশুসাহিত্য, কবিতা, অনুবাদ, গল্প ও প্রবন্ধের সম্পূর্ণ বই তালিকা ও লেখা।',
                'meta_keywords' => 'সফিক রহমান, Shofiq Rahman, অনার্য পাবলিকেশন্স, Anarjo Publications, বাংলা সাহিত্য, শিশুসাহিত্য, কবিতা, অনুবাদ, মহাকালের বিমূর্ত ডানা, ভোকাট্টা',
            ];

            foreach ($settings as $key => $value) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value]
                );
            }
        });

        foreach (CacheKeys::allSitemapRelated() as $key) {
            Cache::forget($key);
        }
        Cache::forget('settings.all');

        $this->command->info('✅ Shofiq Rahman author profile, achievements, timeline events, and homepage settings updated.');
    }
}
