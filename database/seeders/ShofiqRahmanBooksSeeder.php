<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookLink;
use App\Models\Category;
use App\Models\Genre;
use App\Models\User;
use App\Support\CacheKeys;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ShofiqRahmanBooksSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', 'admin@example.com')->first()
            ?? User::where('role', 'admin')->orderBy('id')->first()
            ?? User::orderBy('id')->first();

        if (! $owner) {
            $this->command->error('No user found to assign books to.');

            return;
        }

        $this->seedTaxonomy();

        $categoryIdsBySlug = Category::pluck('id', 'slug');
        $genreIdsBySlug = Genre::pluck('id', 'slug');

        $pbsWriterUrl = 'https://www.pbs.com.bd/writer/6108/shofiq-rahman';
        $boishalaWriterUrl = 'https://www.boishala.com/writer/sofique-rohoman/';
        $bookmarkUrl = 'https://www.bookmark.com.bd/shofiq-rahman';

        $books = [
            // Children's books & fiction (1–14)
            [
                'title' => 'বোকাইচন্দ্রের ভূত বন্ধুরা',
                'slug' => 'bokaichondrer-bhut-bondhura',
                'subtitle' => 'শিশুতোষ গল্প / ভূতের গল্প',
                'description' => "## বোকাইচন্দ্রের ভূত বন্ধুরা\n\nসফিক রহমানের রচিত শিশুতোষ ভূতের গল্পের বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** গোল্ডেন বুকস\n- **ধরন:** শিশুতোষ কথাসাহিত্য / ভূতের গল্প\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳300 (PBS ছাড়কৃত মূল্য: ৳255)",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['children-literature', 'short-story'],
                'genres' => ['childrens', 'ghost-story', 'humor'],
                'meta_json' => [
                    'title' => 'বোকাইচন্দ্রের ভূত বন্ধুরা — সফিক রহমান',
                    'description' => 'গোল্ডেন বুকস প্রকাশিত সফিক রহমানের শিশুতোষ ভূতের গল্পের বই "বোকাইচন্দ্রের ভূত বন্ধুরা"।',
                ],
                'links' => [
                    ['label' => 'PBS (৳255)', 'url' => $pbsWriterUrl, 'price_label' => '৳255', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'লাল মুরগির গম চাষ',
                'slug' => 'lal-murgir-gom-chash',
                'subtitle' => 'শিশুতোষ গল্প',
                'description' => "## লাল মুরগির গম চাষ\n\nসফিক রহমানের রচিত শিশুদের জন্য একটি শিক্ষণীয় ও আনন্দদায়ক গল্পের বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** গোল্ডেন বুকস\n- **ধরন:** শিশুতোষ গল্প\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳150 (PBS তালিকাভুক্ত মূল্য: ৳128)",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['children-literature', 'short-story'],
                'genres' => ['childrens'],
                'meta_json' => [
                    'title' => 'লাল মুরগির গম চাষ — সফিক রহমান',
                    'description' => 'গোল্ডেন বুকস প্রকাশিত সফিক রহমানের শিশুতোষ গল্পের বই "লাল মুরগির গম চাষ"।',
                ],
                'links' => [
                    ['label' => 'PBS (৳128)', 'url' => $pbsWriterUrl, 'price_label' => '৳128', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'আনন্দের স্কুল',
                'slug' => 'anander-school',
                'subtitle' => 'শিশুদের সচিত্র গল্পের বই',
                'description' => "## আনন্দের স্কুল\n\nসফিক রহমানের রচিত শিশুদের সচিত্র গল্পের বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য / গোল্ডেন বুকস (বিভিন্ন তালিকা অনুযায়ী)\n- **ধরন:** শিশুদের সচিত্র গল্প\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳60–150 (রকমারি: ৳102)",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['children-literature', 'short-story'],
                'genres' => ['childrens'],
                'meta_json' => [
                    'title' => 'আনন্দের স্কুল — সফিক রহমান',
                    'description' => 'সফিক রহমানের শিশুদের সচিত্র গল্পের বই "আনন্দের স্কুল"।',
                ],
                'links' => [
                    ['label' => 'রকমারি (৳102)', 'url' => 'https://www.rokomari.com/book/8530/anandor-school', 'price_label' => '৳102', 'is_primary' => true, 'sort_order' => 1],
                    ['label' => 'PBS', 'url' => $pbsWriterUrl, 'price_label' => null, 'is_primary' => false, 'sort_order' => 2],
                ],
            ],
            [
                'title' => 'হলদে হাঁসের ছানা',
                'slug' => 'holde-hasher-chhana',
                'subtitle' => 'শিশুতোষ গল্প',
                'description' => "## হলদে হাঁসের ছানা\n\nসফিক রহমানের রচিত শিশুতোষ গল্পের বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য (বইশালা তালিকা অনুযায়ী)\n- **ধরন:** শিশুতোষ গল্প\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳150",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['children-literature', 'short-story'],
                'genres' => ['childrens'],
                'meta_json' => [
                    'title' => 'হলদে হাঁসের ছানা — সফিক রহমান',
                    'description' => 'অনার্য প্রকাশিত সফিক রহমানের শিশুতোষ গল্পের বই "হলদে হাঁসের ছানা"।',
                ],
                'links' => [
                    ['label' => 'বইশালা (৳150)', 'url' => $boishalaWriterUrl, 'price_label' => '৳150', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'আনন্দের দৈত্য',
                'slug' => 'anander-doitto',
                'subtitle' => 'শিশুতোষ কথাসাহিত্য',
                'description' => "## আনন্দের দৈত্য\n\nসফিক রহমানের রচিত শিশুতোষ গল্পের বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** গোল্ডেন বুকস\n- **ধরন:** শিশুতোষ কথাসাহিত্য\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳80–150 (রকমারি: ৳128)",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['children-literature', 'fantasy'],
                'genres' => ['childrens'],
                'meta_json' => [
                    'title' => 'আনন্দের দৈত্য — সফিক রহমান',
                    'description' => 'গোল্ডেন বুকস প্রকাশিত সফিক রহমানের শিশুতোষ বই "আনন্দের দৈত্য"।',
                ],
                'links' => [
                    ['label' => 'রকমারি (৳128)', 'url' => 'https://www.rokomari.com/book/111067/anander-doitto', 'price_label' => '৳128', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'এলিস ইন ওয়ান্ডারল্যান্ড',
                'slug' => 'alice-in-wonderland-bn',
                'subtitle' => 'শিশুসাহিত্য / বাংলা রূপান্তর',
                'description' => "## এলিস ইন ওয়ান্ডারল্যান্ড\n\nবিশ্বসাহিত্যের জনপ্রিয় ক্লাসিক *Alice in Wonderland*-এর বাংলা শিশুতোষ রূপান্তর।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য\n- **ধরন:** শিশুসাহিত্য / অনুবাদ ও রূপান্তর\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳150 (PBS তালিকাভুক্ত মূল্য: ৳128)",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['children-literature', 'translation-adaptation', 'fantasy'],
                'genres' => ['childrens'],
                'meta_json' => [
                    'title' => 'এলিস ইন ওয়ান্ডারল্যান্ড — সফিক রহমান',
                    'description' => 'অনার্য প্রকাশিত সফিক রহমানের শিশুসাহিত্য রূপান্তর "এলিস ইন ওয়ান্ডারল্যান্ড"।',
                ],
                'links' => [
                    ['label' => 'PBS (৳128)', 'url' => $pbsWriterUrl, 'price_label' => '৳128', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'ভূতের ছানা মূর্ধন্য-ণ',
                'slug' => 'bhuter-chhana-murdhonyo-no',
                'subtitle' => 'শিশুতোষ ভূতের গল্প',
                'description' => "## ভূতের ছানা মূর্ধন্য-ণ\n\nসফিক রহমানের রচিত শিশুতোষ মজার ভূতের গল্পের বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য\n- **ধরন:** শিশুতোষ গল্প / ভূতের গল্প\n- **ভাষা:** বাংলা\n- **পৃষ্ঠা:** ১৬\n- **ISBN:** 9789848990759\n- **তালিকাভুক্ত মূল্য:** ৳80–120 (বইশালা: ৳120)",
                'isbn' => '9789848990759',
                'language' => 'bn',
                'pages' => 16,
                'release_date' => null,
                'categories' => ['children-literature', 'short-story'],
                'genres' => ['childrens', 'ghost-story', 'humor'],
                'meta_json' => [
                    'title' => 'ভূতের ছানা মূর্ধন্য-ণ — সফিক রহমান',
                    'description' => 'অনার্য প্রকাশিত সফিক রহমানের ১৬ পৃষ্ঠার শিশুতোষ বই "ভূতের ছানা মূর্ধন্য-ণ"। ISBN: 9789848990759।',
                ],
                'links' => [
                    ['label' => 'বইশালা (৳120)', 'url' => 'https://www.boishala.com/book/522537/', 'price_label' => '৳120', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'আনন্দের ভূত',
                'slug' => 'anander-bhut',
                'subtitle' => 'শিশুতোষ কথাসাহিত্য',
                'description' => "## আনন্দের ভূত\n\nসফিক রহমানের রচিত শিশুতোষ ভূতের গল্পের বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য\n- **ধরন:** শিশুতোষ কথাসাহিত্য / ভূতের গল্প\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳150 (PBS তালিকাভুক্ত মূল্য: ৳128)",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['children-literature', 'short-story'],
                'genres' => ['childrens', 'ghost-story'],
                'meta_json' => [
                    'title' => 'আনন্দের ভূত — সফিক রহমান',
                    'description' => 'অনার্য প্রকাশিত সফিক রহমানের শিশুতোষ বই "আনন্দের ভূত"।',
                ],
                'links' => [
                    ['label' => 'PBS (৳128)', 'url' => $pbsWriterUrl, 'price_label' => '৳128', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'বোকাদের গল্প',
                'slug' => 'bokader-golpo',
                'subtitle' => 'শিশুতোষ গল্প (৩য় সংস্করণ, ২০১৮)',
                'description' => "## বোকাদের গল্প\n\nসফিক রহমানের রচিত মজার শিশুতোষ গল্পের বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** গোল্ডেন বুকস / অনার্য (রকমারি: গোল্ডেন বুকস)\n- **সংস্করণ:** ৩য় সংস্করণ, ২০১৮\n- **ভাষা:** বাংলা\n- **পৃষ্ঠা:** ২৪\n- **ISBN:** 9789848990162\n- **তালিকাভুক্ত মূল্য:** ৳90–150 (রকমারি: ৳102)",
                'isbn' => '9789848990162',
                'language' => 'bn',
                'pages' => 24,
                'release_date' => '2018-01-01',
                'categories' => ['children-literature', 'short-story'],
                'genres' => ['childrens', 'humor'],
                'meta_json' => [
                    'title' => 'বোকাদের গল্প — সফিক রহমান',
                    'description' => 'সফিক রহমানের ২৪ পৃষ্ঠার শিশুতোষ বই "বোকাদের গল্প"। ৩য় সংস্করণ, ২০১৮। ISBN: 9789848990162।',
                ],
                'links' => [
                    ['label' => 'রকমারি (৳102)', 'url' => 'https://www.rokomari.com/book/64641/bokader-golpo', 'price_label' => '৳102', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'বাঘ আর বকের গল্প',
                'slug' => 'bagh-ar-boker-golpo',
                'subtitle' => 'শিশুদের সচিত্র গল্পের বই',
                'description' => "## বাঘ আর বকের গল্প\n\nসফিক রহমানের রচিত শিশুদের জন্য একটি জনপ্রিয় সচিত্র গল্পের বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** পাঞ্জেরী পাবলিকেশন্স\n- **ধরন:** শিশুতোষ গল্প\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳120 (PBS তালিকাভুক্ত মূল্য: ৳96)",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['children-literature', 'short-story'],
                'genres' => ['childrens'],
                'meta_json' => [
                    'title' => 'বাঘ আর বকের গল্প — সফিক রহমান',
                    'description' => 'পাঞ্জেরী পাবলিকেশন্স প্রকাশিত সফিক রহমানের শিশুতোষ সচিত্র বই "বাঘ আর বকের গল্প"।',
                ],
                'links' => [
                    ['label' => 'PBS (৳96)', 'url' => $pbsWriterUrl, 'price_label' => '৳96', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'মেঠো ইঁদুরের ছানা',
                'slug' => 'metho-indurer-chhana',
                'subtitle' => 'শিশুতোষ গল্প',
                'description' => "## মেঠো ইঁদুরের ছানা\n\nসফিক রহমানের রচিত শিশুতোষ গল্পের বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** পাঞ্জেরী পাবলিকেশন্স\n- **ধরন:** শিশুতোষ গল্প\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳130 (PBS তালিকাভুক্ত মূল্য: ৳104)",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['children-literature', 'short-story'],
                'genres' => ['childrens'],
                'meta_json' => [
                    'title' => 'মেঠো ইঁদুরের ছানা — সফিক রহমান',
                    'description' => 'পাঞ্জেরী পাবলিকেশন্স প্রকাশিত সফিক রহমানের শিশুতোষ গল্পের বই "মেঠো ইঁদুরের ছানা"।',
                ],
                'links' => [
                    ['label' => 'PBS (৳104)', 'url' => $pbsWriterUrl, 'price_label' => '৳104', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'চাঁদের ডিম',
                'slug' => 'chander-dim',
                'subtitle' => 'শিশুতোষ গল্প (২য় মুদ্রণ, ২০১৩)',
                'description' => "## চাঁদের ডিম\n\nসফিক রহমানের রচিত শিশুতোষ গল্পের বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য\n- **সংস্করণ:** ২য় মুদ্রণ, ২০১৩\n- **ভাষা:** বাংলা\n- **পৃষ্ঠা:** ১৬\n- **ISBN:** 9789848990605\n- **তালিকাভুক্ত মূল্য:** ৳80",
                'isbn' => '9789848990605',
                'language' => 'bn',
                'pages' => 16,
                'release_date' => '2013-01-01',
                'categories' => ['children-literature', 'short-story'],
                'genres' => ['childrens'],
                'meta_json' => [
                    'title' => 'চাঁদের ডিম — সফিক রহমান',
                    'description' => 'অনার্য প্রকাশিত সফিক রহমানের ১৬ পৃষ্ঠার শিশুতোষ বই "চাঁদের ডিম"। ISBN: 9789848990605।',
                ],
                'links' => [
                    ['label' => 'বইশালা (৳80)', 'url' => 'https://www.boishala.com/book/537703/', 'price_label' => '৳80', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'নিঝুম নদীর জাহাজ',
                'slug' => 'nijhum-nodir-jahaj',
                'subtitle' => 'কথাসাহিত্য',
                'description' => "## নিঝুম নদীর জাহাজ\n\nসফিক রহমানের রচিত কথাসাহিত্য।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য\n- **ধরন:** কথাসাহিত্য\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳60",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['children-literature', 'sahitto'],
                'genres' => ['childrens', 'contemporary'],
                'meta_json' => [
                    'title' => 'নিঝুম নদীর জাহাজ — সফিক রহমান',
                    'description' => 'অনার্য প্রকাশিত সফিক রহমানের বই "নিঝুম নদীর জাহাজ"।',
                ],
                'links' => [
                    ['label' => 'বইশালা (৳60)', 'url' => $boishalaWriterUrl, 'price_label' => '৳60', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'সুন্দরী এবং দৈত্য',
                'slug' => 'sundori-ebong-doitto',
                'subtitle' => 'কথাসাহিত্য / শিশুসাহিত্য',
                'description' => "## সুন্দরী এবং দৈত্য\n\nসফিক রহমানের রচিত কথাসাহিত্য / শিশুসাহিত্য।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য\n- **ধরন:** কথাসাহিত্য / শিশুসাহিত্য\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳50",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['children-literature', 'fantasy'],
                'genres' => ['childrens'],
                'meta_json' => [
                    'title' => 'সুন্দরী এবং দৈত্য — সফিক রহমান',
                    'description' => 'অনার্য প্রকাশিত সফিক রহমানের বই "সুন্দরী এবং দৈত্য"।',
                ],
                'links' => [
                    ['label' => 'বইশালা (৳50)', 'url' => $boishalaWriterUrl, 'price_label' => '৳50', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],

            // Poetry, essays & literary works (15–19)
            [
                'title' => 'মহাকালের বিমূর্ত ডানা',
                'slug' => 'mohakaler-bimurto-dana',
                'subtitle' => 'Abstract Wings of Eternal Time — কাব্য / অনুবাদ',
                'description' => "## মহাকালের বিমূর্ত ডানা\n\n**ইংরেজি শিরোনাম:** *Abstract Wings of Eternal Time*\n\nসফিক রহমানের কাব্য ও অনুবাদ গ্রন্থ।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য পাবলিকেশন্স\n- **ধরন:** কাব্য / অনুবাদ\n- **প্রকাশকাল:** ২০২০\n- **পৃষ্ঠা:** ১৩৬\n- **ISBN:** 9789844250260\n- **তালিকাভুক্ত মূল্য:** ৳360 (PBS: ৳306)",
                'isbn' => '9789844250260',
                'language' => 'bn',
                'pages' => 136,
                'release_date' => '2020-01-01',
                'categories' => ['kobita', 'translation-adaptation'],
                'genres' => ['contemporary'],
                'meta_json' => [
                    'title' => 'মহাকালের বিমূর্ত ডানা (Abstract Wings of Eternal Time) — সফিক রহমান',
                    'description' => 'অনার্য পাবলিকেশন্স প্রকাশিত সফিক রহমানের কাব্য ও অনুবাদ গ্রন্থ "মহাকালের বিমূর্ত ডানা"। ISBN: 9789844250260।',
                ],
                'links' => [
                    ['label' => 'PBS (৳306)', 'url' => 'https://www.pbs.com.bd/book/2602212/mohakaler-bimurto-dana', 'price_label' => '৳306', 'is_primary' => true, 'sort_order' => 1],
                    ['label' => 'রকমারি', 'url' => 'https://www.rokomari.com/book/201508/%E0%A6%AE%E0%A6%B9%E0%A6%BE%E0%A6%95%E0%A6%BE%E0%A6%B2%E0%A7%87%E0%A6%B0-%E0%A6%AC%E0%A6%BF%E0%A6%AE%E0%A7%82%E0%A6%B0%E0%A7%8D%E0%A6%A4-%E0%A6%A1%E0%A6%BE%E0%A6%A8%E0%A6%BE', 'price_label' => null, 'is_primary' => false, 'sort_order' => 2],
                ],
            ],
            [
                'title' => 'ভোকাট্টা',
                'slug' => 'vokatta',
                'subtitle' => 'গাঁথা / গীতি কবিতা',
                'description' => "## ভোকাট্টা\n\nসফিক রহমানের গাঁথা ও গীতি কবিতার সংকলন।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য পাবলিকেশন্স\n- **ধরন:** গাঁথা / গীতি কবিতা\n- **প্রকাশকাল:** ২০২৪\n- **পৃষ্ঠা:** ৮০ (PBS তালিকা অনুযায়ী)\n- **ISBN:** 9789849857813\n- **তালিকাভুক্ত মূল্য:** ৳300 (ছাড়কৃত: ৳245–255)",
                'isbn' => '9789849857813',
                'language' => 'bn',
                'pages' => 80,
                'release_date' => '2024-01-01',
                'categories' => ['kobita'],
                'genres' => ['lyric-poetry', 'contemporary'],
                'meta_json' => [
                    'title' => 'ভোকাট্টা — সফিক রহমান',
                    'description' => 'অনার্য পাবলিকেশন্স প্রকাশিত সফিক রহমানের গাঁথা ও গীতি কবিতার বই "ভোকাট্টা" (২০২৪)। ISBN: 9789849857813।',
                ],
                'links' => [
                    ['label' => 'রকমারি (৳245–255)', 'url' => 'https://www.rokomari.com/book/556229', 'price_label' => '৳245–255', 'is_primary' => true, 'sort_order' => 1],
                    ['label' => 'Mamun Books', 'url' => 'https://mamunbooks.com/en/products/vokatta', 'price_label' => null, 'is_primary' => false, 'sort_order' => 2],
                ],
            ],
            [
                'title' => 'মা এবং অনন্তকালের অপ্রাপ্তি',
                'slug' => 'ma-ebong-onontokaler-oprapti',
                'subtitle' => 'প্রবন্ধ / চিন্তামূলক রচনা',
                'description' => "## মা এবং অনন্তকালের অপ্রাপ্তি\n\nসফিক রহমানের প্রবন্ধ ও চিন্তামূলক রচনার বই।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য পাবলিকেশন্স\n- **ধরন:** প্রবন্ধ / চিন্তামূলক রচনা\n- **প্রকাশকাল:** ২০১০\n- **পৃষ্ঠা:** ৪৭\n- **ISBN:** 9789848990032\n- **তালিকাভুক্ত মূল্য:** ৳80 (Mamun Books: ৳65)",
                'isbn' => '9789848990032',
                'language' => 'bn',
                'pages' => 47,
                'release_date' => '2010-01-01',
                'categories' => ['essay', 'sahitto'],
                'genres' => ['contemporary', 'inspirational'],
                'meta_json' => [
                    'title' => 'মা এবং অনন্তকালের অপ্রাপ্তি — সফিক রহমান',
                    'description' => 'অনার্য পাবলিকেশন্স প্রকাশিত সফিক রহমানের প্রবন্ধ গ্রন্থ "মা এবং অনন্তকালের অপ্রাপ্তি" (২০১০)। ISBN: 9789848990032।',
                ],
                'links' => [
                    ['label' => 'Mamun Books (৳65)', 'url' => 'https://mamunbooks.com/bn/products/maa-abong-onontokaler-oprapti', 'price_label' => '৳65', 'is_primary' => true, 'sort_order' => 1],
                ],
            ],
            [
                'title' => 'সূর্যের সমুদ্র স্নান',
                'slug' => 'surjer-somudro-snan',
                'subtitle' => 'সমকালীন ছোটগল্প',
                'description' => "## সূর্যের সমুদ্র স্নান\n\nসফিক রহমানের সমকালীন ছোটগল্পের সংকলন।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য পাবলিকেশন্স\n- **ধরন:** সমকালীন ছোটগল্প\n- **প্রকাশকাল:** ২০১০\n- **পৃষ্ঠা:** ৬৩\n- **ISBN:** 9789848990032 *(তালিকাভুক্ত; প্রকাশকের সাথে যাচাই করা প্রয়োজন — \"মা এবং অনন্তকালের অপ্রাপ্তি\" বইয়ের সাথে একই ISBN তালিকাভুক্ত)*\n- **তালিকাভুক্ত মূল্য:** ৳100 (Mamun Books: ৳80)",
                'isbn' => '9789848990032',
                'language' => 'bn',
                'pages' => 63,
                'release_date' => '2010-01-01',
                'categories' => ['short-story', 'sahitto'],
                'genres' => ['contemporary'],
                'meta_json' => [
                    'title' => 'সূর্যের সমুদ্র স্নান — সফিক রহমান',
                    'description' => 'অনার্য পাবলিকেশন্স প্রকাশিত সফিক রহমানের ছোটগল্পের বই "সূর্যের সমুদ্র স্নান" (২০১০)।',
                ],
                'links' => [
                    ['label' => 'Mamun Books (৳80)', 'url' => 'https://mamunbooks.com/en/products/surjer-somudro-san', 'price_label' => '৳80', 'is_primary' => true, 'sort_order' => 1],
                    ['label' => 'বইশালা', 'url' => 'https://www.boishala.com/book/522572/', 'price_label' => null, 'is_primary' => false, 'sort_order' => 2],
                ],
            ],
            [
                'title' => 'কষ্ট জাড়িত সুখ',
                'slug' => 'koshto-jarito-sukh',
                'subtitle' => 'সাহিত্যকর্ম',
                'description' => "## কষ্ট জাড়িত সুখ\n\nসফিক রহমানের রচিত সাহিত্যকর্ম।\n\n### বইয়ের তথ্য\n\n- **প্রকাশক:** অনার্য (বইশালা তালিকা অনুযায়ী)\n- **ধরন:** সাহিত্যকর্ম\n- **ভাষা:** বাংলা\n- **তালিকাভুক্ত মূল্য:** ৳60",
                'isbn' => null,
                'language' => 'bn',
                'pages' => null,
                'release_date' => null,
                'categories' => ['sahitto'],
                'genres' => ['contemporary'],
                'meta_json' => [
                    'title' => 'কষ্ট জাড়িত সুখ — সফিক রহমান',
                    'description' => 'অনার্য প্রকাশিত সফিক রহমানের বই "কষ্ট জাড়িত সুখ"।',
                ],
                'links' => [
                    ['label' => 'বইশালা (৳60)', 'url' => $boishalaWriterUrl, 'price_label' => '৳60', 'is_primary' => true, 'sort_order' => 1],
                    ['label' => 'BookMark', 'url' => $bookmarkUrl, 'price_label' => null, 'is_primary' => false, 'sort_order' => 2],
                ],
            ],
        ];

        $createdCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use ($books, $owner, $categoryIdsBySlug, $genreIdsBySlug, &$createdCount, &$updatedCount) {
            foreach ($books as $index => $data) {
                $links = $data['links'];
                $catSlugs = $data['categories'];
                $genSlugs = $data['genres'];
                unset($data['links'], $data['categories'], $data['genres']);

                $existing = Book::where('slug', $data['slug'])->first();

                $book = Book::updateOrCreate(
                    ['slug' => $data['slug']],
                    array_merge($data, [
                        'user_id' => $owner->id,
                        'status' => 'published',
                        'published_at' => $data['release_date']
                            ? $data['release_date'].' 00:00:00'
                            : now()->subDays(19 - $index),
                    ])
                );

                if ($existing) {
                    $updatedCount++;
                } else {
                    $createdCount++;
                }

                $catIds = collect($catSlugs)
                    ->map(fn ($slug) => $categoryIdsBySlug->get($slug))
                    ->filter()
                    ->values()
                    ->all();

                $genIds = collect($genSlugs)
                    ->map(fn ($slug) => $genreIdsBySlug->get($slug))
                    ->filter()
                    ->values()
                    ->all();

                $book->categories()->sync($catIds);
                $book->genres()->sync($genIds);

                foreach ($links as $link) {
                    BookLink::updateOrCreate(
                        ['book_id' => $book->id, 'url' => $link['url']],
                        [
                            'label' => $link['label'],
                            'price_label' => $link['price_label'] ?? null,
                            'is_primary' => (bool) ($link['is_primary'] ?? false),
                            'position' => $link['sort_order'] ?? 0,
                            'sort_order' => $link['sort_order'] ?? 0,
                        ]
                    );
                }

                $this->command->info("  [{$book->id}] {$book->title}");
            }
        });

        Cache::forget(CacheKeys::latestBooks());
        Cache::forget(CacheKeys::allCategories());
        Cache::forget(CacheKeys::allGenres());
        Cache::forget('books.filter.langs');
        Cache::forget('books.filter.years');
        Cache::forget('rss.items');
        Cache::forget('sitemap.xml');

        $this->command->info("✅ Shofiq Rahman books seeded: {$createdCount} created, {$updatedCount} updated (owner: {$owner->name} #{$owner->id}).");
    }

    private function seedTaxonomy(): void
    {
        $categories = [
            ['name' => 'শিশুসাহিত্য', 'slug' => 'children-literature'],
            ['name' => 'অনুবাদ ও রূপান্তর', 'slug' => 'translation-adaptation'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['slug' => $category['slug']], $category);
        }

        $genres = [
            ['name' => 'শিশুতোষ', 'slug' => 'childrens'],
            ['name' => 'ভূত ও রহস্য', 'slug' => 'ghost-story'],
            ['name' => 'গীতি কবিতা', 'slug' => 'lyric-poetry'],
        ];

        foreach ($genres as $genre) {
            Genre::firstOrCreate(['slug' => $genre['slug']], $genre);
        }
    }
}
