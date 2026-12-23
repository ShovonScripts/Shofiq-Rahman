<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { computed } from 'vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  stats: { type: Object, default: () => ({ posts: 0, books: 0, users: 0, comments: 0, messages: 0, pending_posts: 0 }) },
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
      icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
      link: route('dashboard.posts.index'),
    },
    {
      label: 'Books',
      value: props.stats?.books ?? 0,
      icon: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
      link: route('dashboard.books.index'),
    },
    {
      label: 'Users',
      value: props.stats?.users ?? null,
      icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
      link: props.roleFlags?.can_manage_users ? route('dashboard.users.index') : null,
    },
    {
      label: 'Comments',
      value: props.stats?.comments ?? 0,
      icon: 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
      link: route('dashboard.comments.index'),
    },
    {
      label: 'Messages',
      value: props.stats?.messages ?? null,
      icon: 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
      link: route('dashboard.contacts.index'),
    },
    {
      label: 'Pending',
      value: props.stats?.pending_posts ?? 0,
      icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
      link: route('dashboard.posts.index', { status: 'draft' }),
    },
  ].filter((c) => c.value !== null)
)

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
  if (status === 'pending') return 'bg-amber-50 text-amber-700 border border-amber-200'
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
        <p class="text-sm text-gray-500 mt-0.5">Welcome back, {{ user?.name || 'Admin' }}</p>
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
          :href="route('dashboard.homepage.edit')"
          class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-white bg-zinc-900 rounded-lg hover:bg-black transition-colors shadow-sm"
        >
          Manage Homepage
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
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ card.value }}</p>
          </div>
          <div class="w-9 h-9 rounded-lg bg-gray-100 group-hover:bg-zinc-900 group-hover:text-white text-gray-600 grid place-items-center transition-colors shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" :d="card.icon" />
            </svg>
          </div>
        </div>
        <span class="mt-3 text-xs font-medium text-gray-500 group-hover:text-zinc-900">
          {{ card.link ? 'Manage →' : 'Restricted' }}
        </span>
      </component>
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
        <Link :href="route('dashboard.settings.edit')" class="px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50 transition-colors">Settings</Link>
        <Link v-if="props.roleFlags.is_admin" :href="route('dashboard.contacts.index')" class="px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50 transition-colors">Inbox</Link>
      </div>
    </div>

    <!-- Homepage Summary -->
    <div v-if="props.roleFlags.is_admin" class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-gray-900">Homepage Summary</h2>
        <div class="flex flex-wrap gap-2">
          <Link :href="route('dashboard.homepage.edit')" class="px-3 py-1.5 rounded-lg bg-zinc-900 text-white text-xs font-medium hover:bg-black">Manage</Link>
          <Link :href="route('dashboard.homepage.edit') + '#banners'" class="px-3 py-1.5 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50">Banners</Link>
          <Link :href="route('dashboard.homepage.edit') + '#author'" class="px-3 py-1.5 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50">Author</Link>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="p-3.5 rounded-lg bg-gray-50 border border-gray-200">
          <p class="text-xs text-gray-500">Total Banners</p>
          <p class="text-xl font-bold text-gray-900 mt-0.5">{{ homepage?.banners_total ?? 0 }}</p>
        </div>
        <div class="p-3.5 rounded-lg bg-gray-50 border border-gray-200">
          <p class="text-xs text-gray-500">Active Banners</p>
          <p class="text-xl font-bold text-gray-900 mt-0.5">{{ homepage?.banners_active ?? 0 }}</p>
        </div>
        <div class="p-3.5 rounded-lg bg-gray-50 border border-gray-200">
          <p class="text-xs text-gray-500">Author Card</p>
          <p class="text-sm font-semibold text-gray-900 mt-0.5 truncate">{{ homepage?.author?.name || '—' }}</p>
          <p class="text-xs text-gray-500">Photo: {{ homepage?.author?.has_photo ? 'Uploaded' : 'None' }}</p>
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
                  <Link v-if="p.user_id === user?.id" :href="route('dashboard.posts.edit', p.id)" class="text-xs font-medium text-zinc-900 hover:underline">Edit</Link>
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
                  <Link v-if="b.user_id === user?.id" :href="route('dashboard.books.edit', b.id)" class="text-xs font-medium text-zinc-900 hover:underline">Edit</Link>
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
                <th class="text-left px-3 py-2.5">Date</th>
                <th class="px-5 py-2.5"></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="c in recent.comments" :key="c.id" class="hover:bg-gray-50/60">
                <td class="px-5 py-3 font-medium text-gray-900">{{ c.user?.name ?? 'Guest' }}</td>
                <td class="px-3 py-3 text-xs text-gray-500">{{ c.commentable_type?.split('\\').pop() }} #{{ c.commentable_id }}</td>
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
                <th class="text-left px-3 py-2.5">Date</th>
                <th class="px-5 py-2.5"></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="m in recent.messages" :key="m.id" class="hover:bg-gray-50/60">
                <td class="px-5 py-3 font-medium text-gray-900">{{ m.name }}</td>
                <td class="px-3 py-3 max-w-[200px] truncate text-gray-600">{{ m.subject || '—' }}</td>
                <td class="px-3 py-3 text-xs text-gray-500 whitespace-nowrap">{{ fmt(m.created_at) }}</td>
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
