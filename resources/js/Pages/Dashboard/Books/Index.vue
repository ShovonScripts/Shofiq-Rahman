<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'

defineOptions({ layout: AdminLayout })

const deleting = ref(null)
const pendingDeleteId = ref(null)

const props = defineProps({
  books: {
    type: Object,
    default: () => ({ data: [], total: 0, from: 0, to: 0, current_page: 1, last_page: 1, prev_page_url: null, next_page_url: null }),
  },
  filters: { type: Object, default: () => ({ q: '', status: '' }) },
})

const searchQ = ref(props.filters?.q || '')
const statusFilter = ref(props.filters?.status || '')
let searchTimer = null

const applyFilters = () => {
  router.get(
    '/dashboard/books',
    { q: searchQ.value.trim() || undefined, status: statusFilter.value || undefined },
    { preserveState: true, preserveScroll: true }
  )
}

const onSearchInput = () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(applyFilters, 300)
}

const confirmDelete = () => {
  if (!pendingDeleteId.value || deleting.value) return
  const id = pendingDeleteId.value
  deleting.value = id
  router.delete(`/dashboard/books/${id}`, {
    preserveScroll: true,
    onFinish: () => {
      deleting.value = null
      pendingDeleteId.value = null
    },
  })
}

const formatDate = (date) => {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('en-GB', { year: 'numeric', month: 'short', day: '2-digit' })
}
</script>

<template>
  <div class="py-4 sm:py-6 space-y-6">
    <Head title="Books Management" />

    <ConfirmModal
      :show="pendingDeleteId !== null"
      title="Delete Book"
      message="Are you sure you want to delete this book? This action cannot be undone."
      :processing="deleting !== null"
      @confirm="confirmDelete"
      @cancel="pendingDeleteId = null"
    />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
          <Link href="/dashboard" class="hover:text-zinc-900">Dashboard</Link>
          <span>/</span>
          <span class="text-zinc-900 font-medium">Books</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Books Management</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage your published and draft books catalog.</p>
      </div>
      <Link
        href="/dashboard/books/create"
        class="inline-flex items-center gap-2 px-4 py-2.5 bg-zinc-900 hover:bg-black text-white text-sm font-medium rounded-lg shadow-sm transition-colors self-start sm:self-auto"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        Add New Book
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
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Total Books</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ books.total }}</p>
      </div>
      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Published (Page)</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ books.data.filter(b => b.status === 'published').length }}</p>
      </div>
      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">Draft (Page)</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ books.data.filter(b => b.status === 'draft').length }}</p>
      </div>
    </div>

    <!-- Search & Filter -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
      <div class="flex flex-col sm:flex-row gap-3">
        <input
          v-model="searchQ"
          type="search"
          placeholder="Search books by title or slug…"
          aria-label="Search books"
          class="flex-1 rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
          @input="onSearchInput"
        />
        <select
          v-model="statusFilter"
          aria-label="Filter books by status"
          class="sm:w-44 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
          @change="applyFilters"
        >
          <option value="">All Statuses</option>
          <option value="published">Published</option>
          <option value="draft">Draft</option>
        </select>
      </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div v-if="!books.data.length" class="p-12 text-center space-y-3">
        <p class="text-base font-semibold text-gray-900">No books found</p>
        <p class="text-sm text-gray-500">Add your first book or clear your filters.</p>
        <Link href="/dashboard/books/create" class="inline-flex px-4 py-2 rounded-lg bg-zinc-900 text-white text-sm font-medium hover:bg-black">
          + Add Book
        </Link>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-100 text-sm">
          <thead class="bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
            <tr>
              <th class="px-5 py-3 text-left">Book</th>
              <th class="px-4 py-3 text-left">Genres</th>
              <th class="px-4 py-3 text-left">Status</th>
              <th class="px-4 py-3 text-left">Published</th>
              <th class="px-5 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 bg-white">
            <tr v-for="book in books.data" :key="book.id" class="hover:bg-gray-50/60 transition-colors">
              <td class="px-5 py-3.5">
                <div class="flex items-center gap-3">
                  <img
                    v-if="book.cover_url"
                    :src="book.cover_url"
                    :alt="book.title"
                    class="w-10 h-14 rounded object-cover border border-gray-200 shrink-0"
                    loading="lazy"
                  />
                  <div v-else class="w-10 h-14 rounded bg-stone-100 border border-stone-200 grid place-items-center text-gray-400 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                  </div>
                  <div class="min-w-0">
                    <Link :href="`/dashboard/books/${book.id}/edit`" class="font-semibold text-gray-900 hover:underline block leading-snug">
                      {{ book.title }}
                    </Link>
                    <p v-if="book.subtitle" class="text-xs text-gray-500 mt-0.5 truncate max-w-[260px]">
                      {{ book.subtitle }}
                    </p>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3.5 text-xs text-gray-600 max-w-[200px]">
                {{ typeof book.genre === 'string' ? (book.genre || '—') : (book.genre?.name || '—') }}
              </td>
              <td class="px-4 py-3.5 whitespace-nowrap">
                <span
                  class="px-2.5 py-0.5 rounded-full text-xs font-medium capitalize"
                  :class="book.status === 'published'
                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                    : 'bg-amber-50 text-amber-700 border border-amber-200'"
                >
                  {{ book.status }}
                </span>
              </td>
              <td class="px-4 py-3.5 text-xs text-gray-600 whitespace-nowrap">
                {{ formatDate(book.published_at) }}
              </td>
              <td class="px-5 py-3.5 whitespace-nowrap">
                <div class="flex justify-end gap-1.5">
                  <Link
                    :href="`/dashboard/books/${book.id}/edit`"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-zinc-900 text-white hover:bg-black"
                  >
                    Edit
                  </Link>
                  <button
                    type="button"
                    :disabled="deleting === book.id"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium border border-red-200 text-red-600 hover:bg-red-50 disabled:opacity-50"
                    @click="pendingDeleteId = book.id"
                  >
                    {{ deleting === book.id ? 'Deleting…' : 'Delete' }}
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div
        v-if="books.prev_page_url || books.next_page_url"
        class="px-5 py-3.5 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-gray-500"
      >
        <span>Showing {{ books.from }}–{{ books.to }} of {{ books.total }} books</span>
        <div class="flex items-center gap-2">
          <Link
            v-if="books.prev_page_url"
            :href="books.prev_page_url"
            preserve-scroll
            class="px-3 py-1.5 rounded-lg border border-gray-200 text-gray-700 font-medium hover:bg-gray-50"
          >
            ← Prev
          </Link>
          <Link
            v-if="books.next_page_url"
            :href="books.next_page_url"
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
