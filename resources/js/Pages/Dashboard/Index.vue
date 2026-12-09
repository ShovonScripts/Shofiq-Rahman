<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { computed } from 'vue'

// ✅ Attach Admin layout
defineOptions({ layout: AdminLayout })

// Safer props with defaults
const props = defineProps({
  stats: { type: Object, default: () => ({ posts:0, books:0, users:0, comments:0, messages:0, pending_posts:0 }) },
  recent:{ type: Object, default: () => ({ posts:[], books:[], comments:[], messages:[] }) },
  homepage: { type: Object, default: () => ({ banners_total:0, banners_active:0, author:{ name:'', has_photo:false } }) },
  roleFlags: { type: Object, default: () => ({ is_admin:false, can_manage_users:false }) },
})

const page = usePage()
const user = computed(() => page.props.auth?.user ?? null)

const fmt = (d) => {
  try {
    return new Date(d).toLocaleString()
  } catch { return '' }
}
</script>

<template>
  <Head title="Dashboard" />

  <!-- Main wrapper comes from AdminLayout, we just fill the slot -->
  <div class="space-y-6">

    <!-- Welcome + quick top CTA (Homepage editor) -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-semibold text-gray-900">Dashboard</h2>
        <p class="text-sm text-gray-500">Welcome back, {{ user?.name || 'Admin' }}</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <Link v-if="props.roleFlags.is_admin" :href="route('dashboard.homepage.edit')" class="btn-bangla btn-bangla-primary btn-bangla-sm">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" /></svg>
          Manage Homepage
        </Link>
        <Link :href="route('home')" class="btn-bangla btn-bangla-secondary btn-bangla-sm">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
          View Site
        </Link>
      </div>
    </div>

    <!-- KPI cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3">
      <div
        v-for="card in [
          {label:'Posts',     value: props.stats?.posts ?? 0,     icon:'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',  link: route('dashboard.posts.index')},
          {label:'Books',     value: props.stats?.books ?? 0,     icon:'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',           link: route('dashboard.books.index')},
          {label:'Users',     value: props.stats?.users ?? null,     icon:'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',         link: props.roleFlags?.can_manage_users ? route('dashboard.users.index') : null},
          {label:'Comments',  value: props.stats?.comments ?? 0,  icon:'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z', link: route('dashboard.comments.index')},
          {label:'Messages',  value: props.stats?.messages ?? null,  icon:'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',          link: route('dashboard.contacts.index')},
          {label:'Pending',   value: props.stats?.pending_posts ?? 0, icon:'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', link: route('dashboard.posts.index', { status:'pending' })}
        ].filter(card => card.value !== null)"
        :key="card.label"
        class="bg-white border border-stone-200 rounded-xl p-4 shadow-card"
      >
        <div class="flex items-center justify-between">
          <div>
            <div class="text-xs text-gray-500">{{ card.label }}</div>
            <div class="text-2xl font-semibold text-gray-900">{{ card.value }}</div>
          </div>
          <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" :d="card.icon" />
          </svg>
        </div>
        <div class="mt-3">
          <template v-if="card.link">
            <Link :href="card.link" class="text-sm text-zinc-900 hover:text-zinc-900">Manage</Link>
          </template>
          <template v-else>
            <span class="text-sm text-gray-400">Restricted</span>
          </template>
        </div>
      </div>
    </div>

    <!-- Homepage summary block -->
    <div v-if="props.roleFlags.is_admin" class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-semibold">Homepage</h3>
        <div class="flex flex-wrap gap-2">
          <Link v-if="props.roleFlags.is_admin" :href="route('dashboard.homepage.edit')" class="btn btn-primary btn-sm">
            Manage
          </Link>
          <Link :href="route('dashboard.homepage.edit') + '#banners'" class="btn btn-outline btn-sm">
            Banners
          </Link>
          <Link :href="route('dashboard.homepage.edit') + '#author'" class="btn btn-outline btn-sm">
            Author
          </Link>
        </div>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mt-3">
        <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
          <div class="text-xs text-gray-500">Total Banners</div>
          <div class="text-xl font-semibold">{{ homepage?.banners_total ?? 0 }}</div>
        </div>
        <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
          <div class="text-xs text-gray-500">Active Banners</div>
          <div class="text-xl font-semibold">{{ homepage?.banners_active ?? 0 }}</div>
        </div>
        <div class="p-3 rounded-lg bg-gray-50 border border-gray-200">
          <div class="text-xs text-gray-500">Author</div>
          <div class="font-medium">{{ homepage?.author?.name || '—' }}</div>
          <div class="text-xs text-gray-500">Photo: {{ homepage?.author?.has_photo ? 'Yes' : 'No' }}</div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-white border border-stone-200 rounded-xl p-4 shadow-card">
      <div class="flex flex-wrap gap-2">
        <Link :href="route('dashboard.posts.create')" class="btn btn-primary">
          + New Post
        </Link>
        <Link :href="route('dashboard.books.create')" class="btn btn-primary">
          + New Book
        </Link>
        <Link :href="route('dashboard.categories.index')" class="btn btn-outline">
          Categories
        </Link>
        <Link :href="route('dashboard.genres.index')" class="btn btn-outline">
          Genres
        </Link>
        <Link :href="route('dashboard.settings.edit')" class="btn btn-outline">
          Settings
        </Link>
        <Link v-if="props.roleFlags.is_admin" :href="route('dashboard.contacts.index')" class="btn btn-outline">
          Inbox
        </Link>
      </div>
    </div>

    <!-- Recents -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Recent Posts -->
      <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-4 py-3 border-b">
          <h3 class="font-semibold">Recent Posts</h3>
        </div>
        <div class="p-4 overflow-x-auto">
          <div v-if="(recent?.posts?.length || 0) === 0" class="text-sm text-gray-500">No posts yet.</div>
          <table v-else class="min-w-full text-sm">
            <thead class="text-gray-500">
              <tr>
                <th class="text-left py-2">Title</th>
                <th class="text-left py-2">Status</th>
                <th class="text-left py-2">Created</th>
                <th class="py-2"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in recent.posts" :key="p.id" class="border-t">
                <td class="py-2 pr-3 max-w-[280px] truncate">{{ p.title }}</td>
                <td class="py-2">
                  <span
                    :class="[
                      'px-2 py-0.5 rounded text-xs',
                      p.status === 'published' ? 'bg-green-100 text-green-700' :
                      p.status === 'pending'   ? 'bg-yellow-100 text-yellow-800' :
                                                 'bg-gray-100 text-gray-700'
                    ]"
                  >
                    {{ p.status }}
                  </span>
                </td>
                <td class="py-2">{{ fmt(p.created_at) }}</td>
                <td class="py-2 text-right">
                  <Link v-if="p.user_id === user?.id" :href="route('dashboard.posts.edit', p.id)" class="text-zinc-900 hover:text-zinc-900">Edit</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="px-4 py-3 border-t text-right">
          <Link :href="route('dashboard.posts.index')" class="text-sm text-zinc-900 hover:text-zinc-900">All Posts</Link>
        </div>
      </div>

      <!-- Recent Books -->
      <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-4 py-3 border-b">
          <h3 class="font-semibold">Recent Books</h3>
        </div>
        <div class="p-4 overflow-x-auto">
          <div v-if="(recent?.books?.length || 0) === 0" class="text-sm text-gray-500">No books yet.</div>
          <table v-else class="min-w-full text-sm">
            <thead class="text-gray-500">
              <tr>
                <th class="text-left py-2">Title</th>
                <th class="text-left py-2">Status</th>
                <th class="text-left py-2">Created</th>
                <th class="py-2"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="b in recent.books" :key="b.id" class="border-t">
                <td class="py-2 pr-3 max-w-[280px] truncate">{{ b.title }}</td>
                <td class="py-2">
                  <span
                    :class="[
                      'px-2 py-0.5 rounded text-xs',
                      b.status === 'published' ? 'bg-green-100 text-green-700' :
                      b.status === 'pending'   ? 'bg-yellow-100 text-yellow-800' :
                                                 'bg-gray-100 text-gray-700'
                    ]"
                  >
                    {{ b.status }}
                  </span>
                </td>
                <td class="py-2">{{ fmt(b.created_at) }}</td>
                <td class="py-2 text-right">
                  <Link v-if="b.user_id === user?.id" :href="route('dashboard.books.edit', b.id)" class="text-zinc-900 hover:text-zinc-900">Edit</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="px-4 py-3 border-t text-right">
          <Link :href="route('dashboard.books.index')" class="text-sm text-zinc-900 hover:text-zinc-900">All Books</Link>
        </div>
      </div>

      <!-- Recent Comments -->
      <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-4 py-3 border-b">
          <h3 class="font-semibold">Recent Comments</h3>
        </div>
        <div class="p-4 overflow-x-auto">
          <div v-if="(recent?.comments?.length || 0) === 0" class="text-sm text-gray-500">No comments yet.</div>
          <table v-else class="min-w-full text-sm">
            <thead class="text-gray-500">
              <tr>
                <th class="text-left py-2">User</th>
                <th class="text-left py-2">On</th>
                <th class="text-left py-2">Time</th>
                <th class="py-2"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="c in recent.comments" :key="c.id" class="border-t">
                <td class="py-2">{{ c.user?.name ?? 'Guest' }}</td>
                <td class="py-2 text-gray-500">{{ c.commentable_type?.split('\\').pop() }} #{{ c.commentable_id }}</td>
                <td class="py-2">{{ fmt(c.created_at) }}</td>
                <td class="py-2 text-right">
                  <Link :href="route('dashboard.comments.index', { q: c.id })" class="text-zinc-900 hover:text-zinc-900">View</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="px-4 py-3 border-t text-right">
          <Link :href="route('dashboard.comments.index')" class="text-sm text-zinc-900 hover:text-zinc-900">All Comments</Link>
        </div>
      </div>

      <!-- Latest Messages -->
      <div v-if="props.roleFlags.is_admin" class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-4 py-3 border-b">
          <h3 class="font-semibold">Latest Messages</h3>
        </div>
        <div class="p-4 overflow-x-auto">
          <div v-if="(recent?.messages?.length || 0) === 0" class="text-sm text-gray-500">No messages yet.</div>
          <table v-else class="min-w-full text-sm">
            <thead class="text-gray-500">
              <tr>
                <th class="text-left py-2">Name</th>
                <th class="text-left py-2">Subject</th>
                <th class="text-left py-2">Time</th>
                <th class="py-2"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="m in recent.messages" :key="m.id" class="border-t">
                <td class="py-2">{{ m.name }}</td>
                <td class="py-2 pr-3 max-w-[280px] truncate">{{ m.subject }}</td>
                <td class="py-2">{{ fmt(m.created_at) }}</td>
                <td class="py-2 text-right">
                  <Link :href="route('dashboard.contacts.show', m.id)" class="text-zinc-900 hover:text-zinc-900">Open</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="px-4 py-3 border-t text-right">
          <Link v-if="props.roleFlags.is_admin" :href="route('dashboard.contacts.index')" class="text-sm text-zinc-900 hover:text-zinc-900">Inbox</Link>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.btn { @apply inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium; }
.btn-sm { @apply px-2.5 py-1.5 text-xs; }
.btn-primary { @apply bg-zinc-900 text-white hover:bg-black; }
.btn-outline { @apply border border-gray-300 text-gray-700 bg-white hover:bg-gray-50; }
</style>
