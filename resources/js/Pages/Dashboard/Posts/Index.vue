<script setup>
import { ref } from 'vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'
import { Link, router, Head } from '@inertiajs/vue3'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  posts: {
    type: Object,
    default: () => ({ data: [], total: 0, from: 0, to: 0, current_page: 1, last_page: 1, prev_page_url: null, next_page_url: null }),
  },
  filters: { type: Object, default: () => ({ q: '', status: '' }) },
})

const busyId = ref(null)
const pendingDeleteId = ref(null)
const searchQ = ref(props.filters?.q || '')
const statusFilter = ref(props.filters?.status || '')
let searchTimer = null

const applyFilters = () => {
  router.get(
    '/dashboard/posts',
    { q: searchQ.value.trim() || undefined, status: statusFilter.value || undefined },
    { preserveState: true, preserveScroll: true }
  )
}

const onSearchInput = () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(applyFilters, 300)
}

const onToggle = (id) => {
  if (busyId.value) return
  busyId.value = id
  router.patch(`/dashboard/posts/${id}/toggle`, {}, {
    preserveScroll: true,
    preserveState: true,
    onFinish: () => (busyId.value = null),
  })
}

const confirmDelete = () => {
  if (!pendingDeleteId.value || busyId.value) return
  const id = pendingDeleteId.value
  busyId.value = id
  router.delete(`/dashboard/posts/${id}`, {
    preserveScroll: true,
    preserveState: true,
    onFinish: () => {
      busyId.value = null
      pendingDeleteId.value = null
    },
  })
}

const formatDate = (date) => {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('en-GB', { year: 'numeric', month: 'short', day: '2-digit' })
}

const statusClass = (status) => {
  if (status === 'published') return 'bg-emerald-50 text-emerald-700 border border-emerald-200'
  if (status === 'scheduled') return 'bg-blue-50 text-blue-700 border border-blue-200'
  return 'bg-amber-50 text-amber-700 border border-amber-200'
}
</script>

<template>
  <div class="py-4 sm:py-6 space-y-6">
    <Head title="Posts Management" />

    <ConfirmModal
      :show="pendingDeleteId !== null"
      title="Delete Post"
      message="Are you sure you want to delete this post? This action cannot be undone."
      :processing="busyId !== null"
      @confirm="confirmDelete"
      @cancel="pendingDeleteId = null"
    />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
          <Link href="/dashboard" class="hover:text-zinc-900">Dashboard</Link>
          <span>/</span>
          <span class="text-zinc-900 font-medium">Posts</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Posts Management</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage all blog posts, essays, and scheduled articles.</p>
      </div>
      <Link
        href="/dashboard/posts/create"
        class="inline-flex items-center gap-2 px-4 py-2.5 bg-zinc-900 hover:bg-black text-white text-sm font-medium rounded-lg shadow-sm transition-colors self-start sm:self-auto"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        New Post
      </Link>
    </div>

    <!-- Flash -->
    <div
      v-if="$page.props.flash?.success"
      class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium"
    >
      {{ $page.props.flash.success }}
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Total Posts</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ posts.total }}</p>
      </div>
      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Published (Page)</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ posts.data.filter(p => p.status === 'published').length }}</p>
      </div>
      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">Draft (Page)</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ posts.data.filter(p => p.status === 'draft').length }}</p>
      </div>
      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-700">Scheduled (Page)</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ posts.data.filter(p => p.status === 'scheduled').length }}</p>
      </div>
    </div>

    <!-- Search & Filter -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
      <div class="flex flex-col sm:flex-row gap-3">
        <input
          v-model="searchQ"
          type="search"
          placeholder="Search posts by title or slug…"
          aria-label="Search posts"
          class="flex-1 rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
          @input="onSearchInput"
        />
        <select
          v-model="statusFilter"
          aria-label="Filter posts by status"
          class="sm:w-44 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
          @change="applyFilters"
        >
          <option value="">All Statuses</option>
          <option value="published">Published</option>
          <option value="draft">Draft</option>
          <option value="scheduled">Scheduled</option>
        </select>
      </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div v-if="!posts?.data?.length" class="p-12 text-center space-y-3">
        <p class="text-base font-semibold text-gray-900">No posts found</p>
        <p class="text-sm text-gray-500">Create your first blog post or clear your filters.</p>
        <Link href="/dashboard/posts/create" class="inline-flex px-4 py-2 rounded-lg bg-zinc-900 text-white text-sm font-medium hover:bg-black">
          + New Post
        </Link>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-100 text-sm">
          <thead class="bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
            <tr>
              <th class="px-5 py-3 text-left">Title</th>
              <th class="px-4 py-3 text-left">Status</th>
              <th class="px-4 py-3 text-left">Published</th>
              <th class="px-5 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 bg-white">
            <tr v-for="p in posts.data" :key="p.id" class="hover:bg-gray-50/60 transition-colors">
              <td class="px-5 py-3.5">
                <Link :href="`/dashboard/posts/${p.id}/edit`" class="font-semibold text-gray-900 hover:underline block leading-snug">
                  {{ p.title }}
                </Link>
                <p class="text-xs text-gray-500 mt-0.5">
                  #{{ p.id }} · {{ p.categories || 'Uncategorized' }}
                </p>
              </td>
              <td class="px-4 py-3.5 whitespace-nowrap">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium capitalize" :class="statusClass(p.status)">
                  {{ p.status }}
                </span>
              </td>
              <td class="px-4 py-3.5 text-xs text-gray-600 whitespace-nowrap">
                {{ formatDate(p.published_at) }}
              </td>
              <td class="px-5 py-3.5 whitespace-nowrap">
                <div class="flex justify-end gap-1.5">
                  <Link
                    :href="`/dashboard/posts/${p.id}/edit`"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-zinc-900 text-white hover:bg-black"
                  >
                    Edit
                  </Link>
                  <button
                    type="button"
                    :disabled="busyId === p.id"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium border border-gray-200 text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                    @click="onToggle(p.id)"
                  >
                    {{ p.status === 'published' ? 'Unpublish' : 'Publish' }}
                  </button>
                  <button
                    type="button"
                    :disabled="busyId === p.id"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium border border-red-200 text-red-600 hover:bg-red-50 disabled:opacity-50"
                    @click="pendingDeleteId = p.id"
                  >
                    Delete
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div
        v-if="posts.prev_page_url || posts.next_page_url"
        class="px-5 py-3.5 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-gray-500"
      >
        <span>Showing {{ posts.from }}–{{ posts.to }} of {{ posts.total }} posts</span>
        <div class="flex items-center gap-2">
          <span class="mr-1">Page {{ posts.current_page }} / {{ posts.last_page }}</span>
          <Link
            v-if="posts.prev_page_url"
            :href="posts.prev_page_url"
            preserve-scroll
            class="px-3 py-1.5 rounded-lg border border-gray-200 text-gray-700 font-medium hover:bg-gray-50"
          >
            ← Prev
          </Link>
          <Link
            v-if="posts.next_page_url"
            :href="posts.next_page_url"
            preserve-scroll
            class="px-3 py-1.5 rounded-lg border border-gray-200 text-gray-700 font-medium hover:bg-gray-50"
          >
            Next →
          </Link>
        </div>
      </div>
    </div>
  </div>
</template>
