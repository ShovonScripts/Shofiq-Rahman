<script>
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '../../Layouts/AppLayout.vue'

export default {
  name: 'SeriesShow',
  layout: AppLayout,
  components: { Head, Link },
  props: {
    series: {
      type: Object,
      required: true,
    },
  },
}
</script>

<template>
  <Head :title="series.title" />

  <div class="max-w-4xl mx-auto space-y-8">
    <nav class="text-sm text-muted font-sans flex items-center gap-2">
      <Link href="/series" class="hover:text-ink hover:underline">ধারাবাহিক</Link>
      <span aria-hidden="true">/</span>
      <span class="text-ink truncate">{{ series.title }}</span>
    </nav>

    <header class="bg-white border border-stone-200 rounded-2xl p-6 sm:p-8 space-y-3">
      <p class="text-xs uppercase tracking-widest text-muted font-sans">
        ধারাবাহিক • {{ series.chapters?.length || 0 }}টি পর্ব
      </p>
      <h1 class="text-3xl sm:text-4xl font-bold text-ink heading-bangla">
        {{ series.title }}
      </h1>
      <p v-if="series.author" class="text-sm text-muted font-sans">
        লেখক: <span class="text-ink font-medium">{{ series.author }}</span>
      </p>
      <p v-if="series.description" class="text-base text-gray-700 leading-relaxed font-sans pt-2">
        {{ series.description }}
      </p>
    </header>

    <section class="space-y-4">
      <h2 class="text-xl font-bold text-ink heading-bangla">পর্বসমূহ</h2>

      <div
        v-if="!series.chapters?.length"
        class="bg-white border border-stone-200 rounded-xl p-8 text-center text-sm text-muted font-sans"
      >
        এই ধারাবাহিকে এখনও কোনো পর্ব প্রকাশিত হয়নি।
      </div>

      <ol v-else class="space-y-3">
        <li v-for="ch in series.chapters" :key="ch.id">
          <Link
            :href="`/lekha/${ch.slug}`"
            class="group bg-white border border-stone-200 rounded-xl p-5 flex items-start gap-4 hover:border-zinc-900 transition-colors"
          >
            <span class="shrink-0 w-9 h-9 rounded-lg bg-zinc-900 text-white grid place-items-center text-sm font-bold font-sans">
              {{ ch.part_number }}
            </span>
            <div class="flex-1 min-w-0">
              <h3 class="text-lg font-bold text-ink heading-bangla group-hover:underline">
                {{ ch.title }}
              </h3>
              <p v-if="ch.excerpt" class="text-sm text-gray-600 line-clamp-2 font-sans mt-1">
                {{ ch.excerpt }}
              </p>
              <div class="flex items-center gap-3 text-xs text-muted font-sans mt-2">
                <span v-if="ch.published_at">{{ ch.published_at }}</span>
                <span v-if="ch.reading_time">{{ ch.reading_time }} মিনিট পাঠ</span>
              </div>
            </div>
          </Link>
        </li>
      </ol>
    </section>
  </div>
</template>
