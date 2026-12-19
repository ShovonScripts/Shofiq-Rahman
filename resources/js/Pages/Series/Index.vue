<script>
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '../../Layouts/AppLayout.vue'

export default {
  name: 'SeriesIndex',
  layout: AppLayout,
  components: { Head, Link },
  props: {
    seriesList: {
      type: Array,
      default: () => [],
    },
  },
}
</script>

<template>
  <Head title="ধারাবাহিক লেখা" />

  <div class="max-w-5xl mx-auto space-y-8">
    <header class="border-b border-stone-200 pb-6">
      <p class="text-xs uppercase tracking-widest text-muted font-sans mb-1">সংকলন ও ধারাবাহিক</p>
      <h1 class="text-3xl font-bold text-ink heading-bangla">ধারাবাহিক লেখা</h1>
      <p class="text-sm text-muted font-sans mt-1">একাধিক পর্বে প্রকাশিত উপন্যাস, প্রবন্ধ ও গল্পের ধারাবাহিক</p>
    </header>

    <div
      v-if="seriesList.length === 0"
      class="bg-white border border-stone-200 rounded-2xl p-10 text-center space-y-3"
    >
      <h2 class="text-xl font-semibold text-ink heading-bangla">এখনও কোনো ধারাবাহিক প্রকাশিত হয়নি</h2>
      <p class="text-sm text-muted font-sans">নতুন ধারাবাহিক প্রকাশিত হলে এখানে দেখতে পাবেন।</p>
    </div>

    <div v-else class="grid gap-6 sm:grid-cols-2">
      <Link
        v-for="item in seriesList"
        :key="item.id"
        :href="`/series/${item.slug}`"
        class="group bg-white border border-stone-200 rounded-2xl p-6 flex flex-col justify-between gap-4 hover:border-zinc-900 transition-colors"
      >
        <div class="space-y-2">
          <div class="flex items-center justify-between text-xs text-muted font-sans">
            <span>{{ item.author || 'লেখক' }}</span>
            <span class="px-2.5 py-0.5 rounded-full bg-stone-100 text-zinc-800 font-medium">
              {{ item.posts_count }} পর্ব
            </span>
          </div>
          <h2 class="text-xl font-bold text-ink heading-bangla group-hover:underline">
            {{ item.title }}
          </h2>
          <p v-if="item.description" class="text-sm text-gray-600 line-clamp-3 font-sans">
            {{ item.description }}
          </p>
        </div>

        <div class="text-sm font-medium text-zinc-900 font-sans inline-flex items-center gap-1">
          <span>সব পর্ব দেখুন</span>
          <span aria-hidden="true">→</span>
        </div>
      </Link>
    </div>
  </div>
</template>
