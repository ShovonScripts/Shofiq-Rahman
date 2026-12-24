<script setup>
import { computed } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  stats: { type: Object, default: () => ({ posts: 0, books: 0, users: 0, comments: 0, messages: 0, pending_posts: 0 }) },
  clickStats: { type: Object, default: () => ({ total: 0, last_7_days: 0, top_books: [] }) },
  health: { type: Object, default: () => ({ books_with_cover: 0, books_total: 0, posts_with_cover: 0, posts_total: 0 }) },
  recent: { type: Object, default: () => ({ posts: [], books: [], comments: [], messages: [] }) },
  homepage: { type: Object, default: () => ({ banners_total: 0, banners_active: 0, author: { name: '', has_photo: false } }) },
  roleFlags: { type: Object, default: () => ({ is_admin: false, can_manage_users: false }) },
})

const page = usePage()
const user = computed(() => page.props.auth?.user ?? null)

const kpiCards = computed(() =>
  [
    {
      label: 'Posts',
      value: props.stats?.posts ?? 0,
      sub: `${props.stats?.published_posts ?? props.stats?.posts ?? 0} published`,
      icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
      link: route('dashboard.posts.index'),
    },
    {
      label: 'Books',
      value: props.stats?.books ?? 0,
      sub: `${props.stats?.published_books ?? props.stats?.books ?? 0} published`,
      icon: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
      link: route('dashboard.books.index'),
    },
    {
      label: 'Users',
      value: props.stats?.users ?? null,
      sub: 'registered',
      icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
      link: props.roleFlags?.can_manage_users ? route('dashboard.users.index') : null,
    },
    {
      label: 'Comments',
      value: props.stats?.comments ?? 0,
      sub: props.stats?.pending_comments ? `${props.stats.pending_comments} pending` : 'all reviewed',
      icon: 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
      link: route('dashboard.comments.index'),
    },
    {
      label: 'Messages',
      value: props.stats?.messages ?? null,
      sub: props.stats?.unread_messages ? `${props.stats.unread_messages} unread` : 'inbox clear',
      icon: 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
      link: route('dashboard.contacts.index'),
    },
    {
      label: 'Buy Clicks',
      value: props.clickStats?.total ?? 0,
      sub: `${props.clickStats?.last_7_days ?? 0} in 7 days`,
      icon: 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6',
      link: route('dashboard.analytics'),
    },
  ].filter((c) => c.value !== null)
)

const attentionItems = computed(() => {
  const list = []
  if ((props.stats?.unread_messages ?? 0) > 0) {
    list.push({
      label: `${props.stats.unread_messages} unread contact message${props.stats.unread_messages > 1 ? 's' : ''}`,
      href: route('dashboard.contacts.index'),
      tone: 'amber',
    })
  }
  if ((props.stats?.pending_comments ?? 0) > 0) {
    list.push({
      label: `${props.stats.pending_comments} comment${props.stats.pending_comments > 1 ? 's' : ''} awaiting moderation`,
      href: route('dashboard.comments.index'),
      tone: 'amber',
    })
  }
  if ((props.stats?.pending_posts ?? 0) > 0) {
    list.push({
      label: `${props.stats.pending_posts} draft / scheduled post${props.stats.pending_posts > 1 ? 's' : ''}`,
      href: route('dashboard.posts.index', { status: 'draft' }),
      tone: 'blue',
    })
  }
  if ((props.stats?.draft_books ?? 0) > 0) {
    list.push({
      label: `${props.stats.draft_books} unpublished book${props.stats.draft_books > 1 ? 's' : ''}`,
      href: route('dashboard.books.index'),
      tone: 'blue',
    })
  }
  const missingBookCovers = (props.health?.books_total ?? 0) - (props.health?.books_with_cover ?? 0)
  if (missingBookCovers > 0) {
    list.push({
      label: `${missingBookCovers} book${missingBookCovers > 1 ? 's' : ''} missing cover image`,
      href: route('dashboard.books.index'),
      tone: 'zinc',
    })
  }
  const missingPostCovers = (props.health?.posts_total ?? 0) - (props.health?.posts_with_cover ?? 0)
  if (missingPostCovers > 0) {
    list.push({
      label: `${missingPostCovers} post${missingPostCovers > 1 ? 's' : ''} missing cover image`,
      href: route('dashboard.posts.index'),
      tone: 'zinc',
    })
  }
  return list
})

const maxBookClicks = computed(() => {
  const arr = props.clickStats?.top_books || []
  return arr.length ? Math.max(...arr.map((b) => b.clicks), 1) : 1
})

const bookCoverPct = computed(() => {
  const total = props.health?.books_total || 0
  return total ? Math.round(((props.health?.books_with_cover || 0) / total) * 100) : 0
})

const postCoverPct = computed(() => {
  const total = props.health?.posts_total || 0
  return total ? Math.round(((props.health?.posts_with_cover || 0) / total) * 100) : 0
})

const fmt = (d) => {
  try {
    return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
  } catch {
    return ''
  }
}

const statusClass = (status) => {
  if (status === 'published') return 'bg-emerald-50 text-emerald-700 border border-emerald-200'
  if (status === 'scheduled') return 'bg-blue-50 text-blue-700 border border-blue-200'
  if (status === 'pending' || status === 'new' || status === 'unread') return 'bg-amber-50 text-amber-700 border border-amber-200'
  return 'bg-gray-100 text-gray-700 border border-gray-200'
}
</script>

<template>
  <div class="py-4 sm:py-6 space-y-6">
    <Head title="Dashboard" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 mb-1">Overview</p>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Dashboard</h1>
        <p class="text-sm text-gray-500 mt-0.5">Welcome back, {{ user?.name || 'Admin' }} — here's what's happening on your site.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <a
          :href="route('home')"
          target="_blank"
          rel="noopener"
          class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
          </svg>
          View Site
        </a>
        <Link
          v-if="props.roleFlags.is_admin"
          :href="route('dashboard.analytics')"
          class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
        >
          Analytics
        </Link>
        <Link
          v-if="props.roleFlags.is_admin"
          :href="route('dashboard.homepage.edit')"
          class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-white bg-zinc-900 rounded-lg hover:bg-black transition-colors shadow-sm"
        >
          Manage Homepage
        </Link>
      </div>
    </div>

    <!-- Needs Attention Strip -->
    <div v-if="attentionItems.length" class="bg-white border border-gray-200 rounded-xl p-4 sm:p-5 shadow-sm">
      <div class="flex items-center justify-between gap-2 mb-3">
        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Needs Attention</p>
        <span class="text-xs font-medium text-gray-500">{{ attentionItems.length }} item{{ attentionItems.length > 1 ? 's' : '' }}</span>
      </div>
      <div class="flex flex-wrap gap-2">
        <Link
          v-for="item in attentionItems"
          :key="item.label"
          :href="item.href"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border transition-colors hover:opacity-90"
          :class="item.tone === 'amber'
            ? 'bg-amber-50 text-amber-800 border-amber-200'
            : item.tone === 'blue'
              ? 'bg-blue-50 text-blue-800 border-blue-200'
              : 'bg-gray-50 text-gray-700 border-gray-200'"
        >
          <span
            class="w-1.5 h-1.5 rounded-full"
            :class="item.tone === 'amber' ? 'bg-amber-500' : item.tone === 'blue' ? 'bg-blue-500' : 'bg-gray-400'"
          ></span>
          <span>{{ item.label }}</span>
          <span aria-hidden="true">→</span>
        </Link>
      </div>
    </div>

    <!-- KPI Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-4">
      <component
        :is="card.link ? Link : 'div'"
        v-for="card in kpiCards"
        :key="card.label"
        :href="card.link || undefined"
        class="group bg-white border border-gray-200 rounded-xl p-4 shadow-sm hover:border-zinc-400 transition-colors flex flex-col justify-between"
      >
        <div class="flex items-start justify-between gap-2">
          <div>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">{{ card.label }}</p>
            <p class="text-2xl font-bold text-gray-900 mt-1 tabular-nums">{{ card.value }}</p>
          </div>
          <div class="w-9 h-9 rounded-lg bg-gray-100 group-hover:bg-zinc-900 group-hover:text-white text-gray-600 grid place-items-center transition-colors shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" :d="card.icon" />
            </svg>
          </div>
        </div>
        <span class="mt-3 text-xs text-gray-500 group-hover:text-zinc-900">
          {{ card.sub }}
        </span>
      </component>
    </div>

    <!-- Engagement & Modules Pulse (Admin) -->
    <div v-if="props.roleFlags.is_admin" class="grid grid-cols-2 sm:grid-cols-5 gap-3">
      <Link :href="route('dashboard.series.index')" class="bg-white border border-gray-200 rounded-xl px-4 py-3 shadow-sm hover:border-zinc-400 transition-colors">
        <p class="text-[11px] font-medium text-gray-500">Series</p>
        <p class="text-lg font-bold text-gray-900 tabular-nums mt-0.5">{{ stats.series ?? 0 }}</p>
      </Link>
      <Link :href="route('dashboard.alapcharita.index')" class="bg-white border border-gray-200 rounded-xl px-4 py-3 shadow-sm hover:border-zinc-400 transition-colors">
        <p class="text-[11px] font-medium text-gray-500">Alapcharita</p>
        <p class="text-lg font-bold text-gray-900 tabular-nums mt-0.5">{{ stats.alapcharita ?? 0 }}</p>
      </Link>
      <Link :href="route('dashboard.photography.index')" class="bg-white border border-gray-200 rounded-xl px-4 py-3 shadow-sm hover:border-zinc-400 transition-colors">
        <div class="flex items-center justify-between gap-2">
          <p class="text-[11px] font-medium text-gray-500">Photography</p>
          <span
            class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
            :class="health.photography_enabled ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600'"
          >
            {{ health.photography_enabled ? 'ON' : 'OFF' }}
          </span>
        </div>
        <p class="text-lg font-bold text-gray-900 tabular-nums mt-0.5">{{ stats.photography ?? 0 }}</p>
      </Link>
      <div class="bg-white border border-gray-200 rounded-xl px-4 py-3 shadow-sm">
        <p class="text-[11px] font-medium text-gray-500">Reader Likes</p>
        <p class="text-lg font-bold text-gray-900 tabular-nums mt-0.5">{{ stats.likes ?? 0 }}</p>
      </div>
      <div class="bg-white border border-gray-200 rounded-xl px-4 py-3 shadow-sm">
        <p class="text-[11px] font-medium text-gray-500">Saved Bookmarks</p>
        <p class="text-lg font-bold text-gray-900 tabular-nums mt-0.5">{{ stats.bookmarks ?? 0 }}</p>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
      <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-3">Quick Actions</p>
      <div class="flex flex-wrap gap-2">
        <Link :href="route('dashboard.posts.create')" class="px-3.5 py-2 rounded-lg bg-zinc-900 text-white text-xs font-medium hover:bg-black transition-colors">+ New Post</Link>
        <Link :href="route('dashboard.books.create')" class="px-3.5 py-2 rounded-lg bg-zinc-900 text-white text-xs font-medium hover:bg-black transition-colors">+ New Book</Link>
        <Link :href="route('dashboard.alapcharita.index')" class="px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50 transition-colors">Alapcharita</Link>
        <Link :href="route('dashboard.photography.index')" class="px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50 transition-colors">Photography</Link>
        <Link :href="route('dashboard.series.index')" class="px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50 transition-colors">Series</Link>
        <Link :href="route('dashboard.categories.index')" class="px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50 transition-colors">Categories</Link>
        <Link :href="route('dashboard.genres.index')" class="px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50 transition-colors">Genres</Link>
        <Link v-if="props.roleFlags.is_admin" href="/dashboard/seo/analyze" class="px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50 transition-colors">SEO Health</Link>
        <Link :href="route('dashboard.settings.edit')" class="px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50 transition-colors">Settings</Link>
      </div>
    </div>

    <!-- Top Clicked Books & Site Health -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Top Clicked Books (30d) -->
      <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
        <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
          <div>
            <h2 class="text-sm font-semibold text-gray-900">Top Clicked Books (30 Days)</h2>
            <p class="text-xs text-gray-500">Purchase link clicks from readers</p>
          </div>
          <Link :href="route('dashboard.analytics')" class="text-xs font-medium text-gray-600 hover:text-zinc-900">Analytics →</Link>
        </div>
        <div class="p-5 flex-1">
          <div v-if="!(clickStats?.top_books?.length)" class="py-8 text-center text-sm text-gray-500">
            No book purchase link clicks recorded in the last 30 days.
          </div>
          <ul v-else class="space-y-3.5">
            <li v-for="b in clickStats.top_books" :key="b.id" class="space-y-1.5">
              <div class="flex items-center justify-between gap-3 text-sm">
                <Link :href="route('dashboard.books.edit', b.id)" class="font-medium text-gray-900 hover:underline truncate">
                  {{ b.title }}
                </Link>
                <span class="text-xs font-semibold text-gray-700 tabular-nums shrink-0">{{ b.clicks }} clicks</span>
              </div>
              <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                <div
                  class="h-full rounded-full bg-zinc-900 transition-all duration-300"
                  :style="{ width: `${Math.max(6, Math.round((b.clicks / maxBookClicks) * 100))}%` }"
                />
              </div>
            </li>
          </ul>
        </div>
      </div>

      <!-- Content & Homepage Health -->
      <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
        <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
          <div>
            <h2 class="text-sm font-semibold text-gray-900">Site & Content Health</h2>
            <p class="text-xs text-gray-500">Cover coverage and active modules</p>
          </div>
          <Link v-if="props.roleFlags.is_admin" :href="route('dashboard.homepage.edit')" class="text-xs font-medium text-gray-600 hover:text-zinc-900">Homepage →</Link>
        </div>
        <div class="p-5 space-y-4 flex-1">
          <!-- Book cover coverage -->
          <div class="space-y-1.5">
            <div class="flex items-center justify-between text-xs">
              <span class="font-medium text-gray-700">Books with Cover Images</span>
              <span class="text-gray-500 tabular-nums">{{ health.books_with_cover }} / {{ health.books_total }} ({{ bookCoverPct }}%)</span>
            </div>
            <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
              <div class="h-full rounded-full bg-zinc-900" :style="{ width: `${bookCoverPct}%` }" />
            </div>
          </div>

          <!-- Post cover coverage -->
          <div class="space-y-1.5">
            <div class="flex items-center justify-between text-xs">
              <span class="font-medium text-gray-700">Posts with Cover Images</span>
              <span class="text-gray-500 tabular-nums">{{ health.posts_with_cover }} / {{ health.posts_total }} ({{ postCoverPct }}%)</span>
            </div>
            <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
              <div class="h-full rounded-full bg-zinc-700" :style="{ width: `${postCoverPct}%` }" />
            </div>
          </div>

          <!-- Status pills (Admin) -->
          <div v-if="props.roleFlags.is_admin" class="pt-3 border-t border-gray-100 grid grid-cols-2 gap-2.5 text-xs">
            <div class="rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 flex items-center justify-between">
              <span class="text-gray-600">Hero Banners</span>
              <span class="font-semibold text-gray-900">{{ homepage?.banners_active ?? 0 }} / {{ homepage?.banners_total ?? 0 }}</span>
            </div>
            <div class="rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 flex items-center justify-between">
              <span class="text-gray-600">Author Photo</span>
              <span class="font-semibold" :class="homepage?.author?.has_photo ? 'text-emerald-700' : 'text-amber-700'">
                {{ homepage?.author?.has_photo ? 'OK' : 'Missing' }}
              </span>
            </div>
            <div class="rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 flex items-center justify-between">
              <span class="text-gray-600">Facebook Card</span>
              <span class="font-semibold" :class="health.facebook_card_enabled ? 'text-emerald-700' : 'text-gray-500'">
                {{ health.facebook_card_enabled ? 'ON' : 'OFF' }}
              </span>
            </div>
            <div class="rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 flex items-center justify-between">
              <span class="text-gray-600">Photography</span>
              <span class="font-semibold" :class="health.photography_enabled ? 'text-emerald-700' : 'text-gray-500'">
                {{ health.photography_enabled ? 'ON' : 'OFF' }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Recents Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Recent Posts -->
      <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
        <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
          <h3 class="text-sm font-semibold text-gray-900">Recent Posts</h3>
          <Link :href="route('dashboard.posts.index')" class="text-xs font-medium text-gray-600 hover:text-zinc-900">View all →</Link>
        </div>
        <div class="overflow-x-auto flex-1">
          <div v-if="!(recent?.posts?.length)" class="p-6 text-sm text-gray-500 text-center">No posts yet.</div>
          <table v-else class="min-w-full text-sm divide-y divide-gray-100">
            <thead class="bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
              <tr>
                <th class="text-left px-5 py-2.5">Title</th>
                <th class="text-left px-3 py-2.5">Status</th>
                <th class="text-left px-3 py-2.5">Created</th>
                <th class="px-5 py-2.5"></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="p in recent.posts" :key="p.id" class="hover:bg-gray-50/60">
                <td class="px-5 py-3 max-w-[240px] truncate font-medium text-gray-900">{{ p.title }}</td>
                <td class="px-3 py-3">
                  <span class="px-2 py-0.5 rounded-full text-[11px] font-medium capitalize" :class="statusClass(p.status)">{{ p.status }}</span>
                </td>
                <td class="px-3 py-3 text-xs text-gray-500 whitespace-nowrap">{{ fmt(p.created_at) }}</td>
                <td class="px-5 py-3 text-right">
                  <Link v-if="props.roleFlags.is_admin || p.user_id === user?.id" :href="route('dashboard.posts.edit', p.id)" class="text-xs font-medium text-zinc-900 hover:underline">Edit</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Recent Books -->
      <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
        <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
          <h3 class="text-sm font-semibold text-gray-900">Recent Books</h3>
          <Link :href="route('dashboard.books.index')" class="text-xs font-medium text-gray-600 hover:text-zinc-900">View all →</Link>
        </div>
        <div class="overflow-x-auto flex-1">
          <div v-if="!(recent?.books?.length)" class="p-6 text-sm text-gray-500 text-center">No books yet.</div>
          <table v-else class="min-w-full text-sm divide-y divide-gray-100">
            <thead class="bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
              <tr>
                <th class="text-left px-5 py-2.5">Title</th>
                <th class="text-left px-3 py-2.5">Status</th>
                <th class="text-left px-3 py-2.5">Created</th>
                <th class="px-5 py-2.5"></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="b in recent.books" :key="b.id" class="hover:bg-gray-50/60">
                <td class="px-5 py-3 max-w-[240px] truncate font-medium text-gray-900">{{ b.title }}</td>
                <td class="px-3 py-3">
                  <span class="px-2 py-0.5 rounded-full text-[11px] font-medium capitalize" :class="statusClass(b.status)">{{ b.status }}</span>
                </td>
                <td class="px-3 py-3 text-xs text-gray-500 whitespace-nowrap">{{ fmt(b.created_at) }}</td>
                <td class="px-5 py-3 text-right">
                  <Link v-if="props.roleFlags.is_admin || b.user_id === user?.id" :href="route('dashboard.books.edit', b.id)" class="text-xs font-medium text-zinc-900 hover:underline">Edit</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Recent Comments -->
      <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
        <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
          <h3 class="text-sm font-semibold text-gray-900">Recent Comments</h3>
          <Link :href="route('dashboard.comments.index')" class="text-xs font-medium text-gray-600 hover:text-zinc-900">View all →</Link>
        </div>
        <div class="overflow-x-auto flex-1">
          <div v-if="!(recent?.comments?.length)" class="p-6 text-sm text-gray-500 text-center">No comments yet.</div>
          <table v-else class="min-w-full text-sm divide-y divide-gray-100">
            <thead class="bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
              <tr>
                <th class="text-left px-5 py-2.5">User</th>
                <th class="text-left px-3 py-2.5">On</th>
                <th class="text-left px-3 py-2.5">Status</th>
                <th class="text-left px-3 py-2.5">Date</th>
                <th class="px-5 py-2.5"></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="c in recent.comments" :key="c.id" class="hover:bg-gray-50/60">
                <td class="px-5 py-3 font-medium text-gray-900">{{ c.user?.name ?? 'Guest' }}</td>
                <td class="px-3 py-3 text-xs text-gray-500">{{ c.commentable_type?.split('\\').pop() }} #{{ c.commentable_id }}</td>
                <td class="px-3 py-3">
                  <span
                    class="px-2 py-0.5 rounded-full text-[11px] font-medium border"
                    :class="c.is_approved ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200'"
                  >
                    {{ c.is_approved ? 'Approved' : 'Pending' }}
                  </span>
                </td>
                <td class="px-3 py-3 text-xs text-gray-500 whitespace-nowrap">{{ fmt(c.created_at) }}</td>
                <td class="px-5 py-3 text-right">
                  <Link :href="route('dashboard.comments.index', { q: c.id })" class="text-xs font-medium text-zinc-900 hover:underline">View</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Latest Messages -->
      <div v-if="props.roleFlags.is_admin" class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
        <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
          <h3 class="text-sm font-semibold text-gray-900">Latest Messages</h3>
          <Link :href="route('dashboard.contacts.index')" class="text-xs font-medium text-gray-600 hover:text-zinc-900">Inbox →</Link>
        </div>
        <div class="overflow-x-auto flex-1">
          <div v-if="!(recent?.messages?.length)" class="p-6 text-sm text-gray-500 text-center">No messages yet.</div>
          <table v-else class="min-w-full text-sm divide-y divide-gray-100">
            <thead class="bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
              <tr>
                <th class="text-left px-5 py-2.5">Name</th>
                <th class="text-left px-3 py-2.5">Subject</th>
                <th class="text-left px-3 py-2.5">Status</th>
                <th class="px-5 py-2.5"></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="m in recent.messages" :key="m.id" class="hover:bg-gray-50/60">
                <td class="px-5 py-3 font-medium text-gray-900">{{ m.name }}</td>
                <td class="px-3 py-3 max-w-[180px] truncate text-gray-600">{{ m.subject || '—' }}</td>
                <td class="px-3 py-3">
                  <span class="px-2 py-0.5 rounded-full text-[11px] font-medium capitalize" :class="statusClass(m.status)">
                    {{ m.status || 'new' }}
                  </span>
                </td>
                <td class="px-5 py-3 text-right">
                  <Link :href="route('dashboard.contacts.show', m.id)" class="text-xs font-medium text-zinc-900 hover:underline">Open</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>
