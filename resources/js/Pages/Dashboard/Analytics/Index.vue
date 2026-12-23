<script>
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

export default {
  name: 'DashboardAnalyticsIndex',
  layout: AdminLayout,
  components: { Head, Link },
  props: {
    range: { type: String, default: '30d' },
    summary: {
      type: Object,
      default: () => ({
        total_clicks: 0,
        clicks_in_range: 0,
        active_books_with_clicks: 0,
        top_retailer: null,
      }),
    },
    dailySeries: { type: Array, default: () => [] },
    topBooks: { type: Array, default: () => [] },
    topLinks: { type: Array, default: () => [] },
    topSources: { type: Array, default: () => [] },
  },
  computed: {
    maxDailyCount() {
      const counts = (this.dailySeries || []).map((d) => Number(d.count || 0))
      return Math.max(1, ...counts)
    },
    ranges() {
      return [
        { key: '7d', label: '7 Days' },
        { key: '30d', label: '30 Days' },
        { key: '90d', label: '90 Days' },
        { key: 'all', label: 'All Time' },
      ]
    },
  },
  methods: {
    changeRange(nextRange) {
      if (nextRange === this.range) return
      router.get('/dashboard/analytics', { range: nextRange }, {
        preserveState: true,
        preserveScroll: true,
      })
    },
    barHeight(count) {
      if (!count) return '4px'
      const pct = Math.round((count / this.maxDailyCount) * 100)
      return `${Math.max(8, pct)}%`
    },
  },
}
</script>

<template>
  <Head title="Purchase Link Analytics" />

  <div class="py-4 sm:py-6 space-y-6">
    <!-- Header & Range Switcher -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
          <Link href="/dashboard" class="hover:text-zinc-900">Dashboard</Link>
          <span>/</span>
          <span class="text-zinc-900 font-medium">Analytics</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Purchase Link Analytics</h1>
        <p class="text-sm text-gray-500 mt-0.5">
          Track outbound clicks on book purchase links, top retailers, and traffic sources.
        </p>
      </div>

      <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 self-start sm:self-auto">
        <button
          v-for="r in ranges"
          :key="r.key"
          type="button"
          @click="changeRange(r.key)"
          class="px-3 py-1.5 text-xs font-medium rounded-md transition-colors"
          :class="range === r.key
            ? 'bg-zinc-900 text-white'
            : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100'"
        >
          {{ r.label }}
        </button>
      </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white border border-gray-200 rounded-xl p-5">
        <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Clicks in Range</p>
        <p class="text-3xl font-bold text-gray-900 mt-2">{{ summary.clicks_in_range }}</p>
      </div>

      <div class="bg-white border border-gray-200 rounded-xl p-5">
        <p class="text-xs font-medium uppercase tracking-wider text-gray-500">All-Time Clicks</p>
        <p class="text-3xl font-bold text-gray-900 mt-2">{{ summary.total_clicks }}</p>
      </div>

      <div class="bg-white border border-gray-200 rounded-xl p-5">
        <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Books Clicked</p>
        <p class="text-3xl font-bold text-gray-900 mt-2">{{ summary.active_books_with_clicks }}</p>
      </div>

      <div class="bg-white border border-gray-200 rounded-xl p-5">
        <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Top Retailer</p>
        <p class="text-xl font-bold text-gray-900 mt-2 truncate">
          {{ summary.top_retailer || '—' }}
        </p>
      </div>
    </div>

    <!-- Daily Trend Chart -->
    <div class="bg-white border border-gray-200 rounded-xl p-5">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-base font-semibold text-gray-900">
          Daily Clicks (Last {{ dailySeries.length }} Days)
        </h2>
      </div>

      <div class="h-44 flex items-end gap-2 pt-4 border-b border-gray-100">
        <div
          v-for="day in dailySeries"
          :key="day.date"
          class="flex-1 flex flex-col items-center justify-end h-full group"
        >
          <span class="text-[11px] text-gray-600 font-medium mb-1 opacity-0 group-hover:opacity-100 transition-opacity">
            {{ day.count }}
          </span>
          <div
            class="w-full max-w-[32px] rounded-t-md transition-all"
            :class="day.count > 0 ? 'bg-zinc-900 group-hover:bg-black' : 'bg-gray-200'"
            :style="{ height: barHeight(day.count) }"
            :title="`${day.label}: ${day.count} clicks`"
          ></div>
        </div>
      </div>
      <div class="flex gap-2 mt-2">
        <div
          v-for="day in dailySeries"
          :key="`lbl-${day.date}`"
          class="flex-1 text-center text-[10px] text-gray-500 truncate"
        >
          {{ day.label }}
        </div>
      </div>
    </div>

    <!-- Breakdown Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Top Books -->
      <div class="bg-white border border-gray-200 rounded-xl p-5">
        <h2 class="text-base font-semibold text-gray-900 mb-4">Top Books</h2>
        <div v-if="topBooks.length === 0" class="text-sm text-gray-500 py-6 text-center">
          No clicks recorded in this period.
        </div>
        <ul v-else class="divide-y divide-gray-100">
          <li
            v-for="book in topBooks"
            :key="book.book_id"
            class="py-2.5 flex items-center justify-between gap-3 text-sm"
          >
            <Link
              v-if="book.slug"
              :href="`/dashboard/books/${book.book_id}/edit`"
              class="text-gray-800 hover:text-black hover:underline truncate font-medium"
            >
              {{ book.title }}
            </Link>
            <span v-else class="text-gray-600 truncate">{{ book.title }}</span>
            <span class="shrink-0 px-2 py-0.5 rounded-full bg-gray-100 text-gray-800 text-xs font-semibold">
              {{ book.clicks_count }}
            </span>
          </li>
        </ul>
      </div>

      <!-- Top Purchase Links -->
      <div class="bg-white border border-gray-200 rounded-xl p-5">
        <h2 class="text-base font-semibold text-gray-900 mb-4">Top Purchase Links</h2>
        <div v-if="topLinks.length === 0" class="text-sm text-gray-500 py-6 text-center">
          No link clicks recorded in this period.
        </div>
        <ul v-else class="divide-y divide-gray-100">
          <li
            v-for="link in topLinks"
            :key="link.link_id"
            class="py-2.5 flex items-center justify-between gap-3 text-sm"
          >
            <div class="min-w-0">
              <p class="font-medium text-gray-900 truncate">{{ link.label }}</p>
              <p class="text-xs text-gray-500 truncate">{{ link.book_title }}</p>
            </div>
            <span class="shrink-0 px-2 py-0.5 rounded-full bg-gray-100 text-gray-800 text-xs font-semibold">
              {{ link.clicks_count }}
            </span>
          </li>
        </ul>
      </div>

      <!-- Top Referrers / UTM -->
      <div class="bg-white border border-gray-200 rounded-xl p-5">
        <h2 class="text-base font-semibold text-gray-900 mb-4">Top Sources / Referrers</h2>
        <div v-if="topSources.length === 0" class="text-sm text-gray-500 py-6 text-center">
          No referrer data in this period.
        </div>
        <ul v-else class="divide-y divide-gray-100">
          <li
            v-for="src in topSources"
            :key="src.source"
            class="py-2.5 flex items-center justify-between gap-3 text-sm"
          >
            <span class="text-gray-800 truncate font-medium">{{ src.source }}</span>
            <span class="shrink-0 px-2 py-0.5 rounded-full bg-gray-100 text-gray-800 text-xs font-semibold">
              {{ src.clicks_count }}
            </span>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>
