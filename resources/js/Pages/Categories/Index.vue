<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineOptions({ layout: AppLayout })

defineProps({
  categories: { type: Array, default: () => [] },
})
</script>

<template>
  <div>
    <Head>
      <title>সকল ক্যাটেগরি</title>
      <meta name="description" content="লেখার সকল ক্যাটেগরির তালিকা" />
      <link rel="canonical" href="/categories" />
    </Head>

    <div class="space-y-8">
      <!-- Header -->
      <header class="pb-5 border-b border-stone-200/80">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
          <div>
            <p class="text-[11px] font-semibold uppercase tracking-widest text-muted font-sans mb-1">বিষয়ভিত্তিক</p>
            <h1 class="heading-bangla heading-bangla-1 mb-1">সকল ক্যাটেগরি</h1>
            <p class="text-sm sm:text-base text-muted font-sans">বিষয় অনুযায়ী লেখা ব্রাউজ করুন</p>
          </div>
          <span v-if="categories.length" class="inline-flex items-center px-3 py-1 rounded-full bg-zinc-900 text-white text-xs sm:text-sm font-medium font-sans self-start sm:self-auto">
            মোট {{ categories.length }} টি ক্যাটেগরি
          </span>
        </div>
      </header>

      <!-- Empty State -->
      <section v-if="!categories.length">
        <div class="rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
          <div class="px-6 py-14 text-center">
            <svg class="w-14 h-14 text-stone-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
            </svg>
            <h3 class="heading-bangla heading-bangla-3 text-gray-900 mb-2">কোনো ক্যাটেগরি নেই</h3>
            <p class="text-muted mb-6 font-sans text-sm">এখনো কোনো ক্যাটেগরি তৈরি হয়নি</p>
            <Link href="/blog" class="btn-bangla btn-bangla-primary">সব লেখা দেখুন</Link>
          </div>
        </div>
      </section>

      <!-- Category Grid -->
      <section v-else>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
          <Link
            v-for="cat in categories"
            :key="cat.id"
            :href="`/category/${cat.slug}`"
            class="rounded-2xl bg-white border border-stone-200/80 shadow-sm hover:shadow-md hover:border-stone-300 group block p-5 sm:p-6 transition-all duration-200"
          >
            <div class="flex items-center justify-between gap-4">
              <h2 class="heading-bangla text-lg sm:text-xl font-semibold text-ink group-hover:text-black transition-colors">
                {{ cat.name }}
              </h2>
              <span class="px-2.5 py-0.5 rounded-full bg-stone-100 border border-stone-200 text-xs font-medium text-zinc-700 whitespace-nowrap font-sans">
                {{ cat.post_count }} টি লেখা
              </span>
            </div>
          </Link>
        </div>
      </section>

      <!-- CTA -->
      <section v-if="categories.length" class="pt-4">
        <div class="rounded-2xl bg-gradient-to-br from-stone-100 via-white to-stone-50 border border-stone-200/90 shadow-sm">
          <div class="px-5 sm:px-10 py-8 text-center">
            <h3 class="heading-bangla heading-bangla-3 mb-2">লেখা পড়ুন</h3>
            <p class="text-muted mb-5 font-sans text-sm sm:text-base">সকল লেখা ও বই ব্রাউজ করুন</p>
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
              <Link href="/blog" class="btn-bangla btn-bangla-primary">সব লেখা দেখুন</Link>
              <Link href="/books" class="btn-bangla bg-white border border-stone-300 text-ink hover:bg-stone-50">সব বই দেখুন</Link>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>
