<script setup>
import { ref } from 'vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'
import { Head, Link, router } from '@inertiajs/vue3'

defineOptions({ layout: AdminLayout })

const deleting = ref(null)
const pendingDeleteId = ref(null)

const props = defineProps({
  genres: {
    type: Object,
    default: () => ({ data: [], total: 0, from: 0, to: 0, current_page: 1, last_page: 1, prev_page_url: null, next_page_url: null }),
  },
})

const confirmDelete = () => {
  if (!pendingDeleteId.value || deleting.value) return
  const id = pendingDeleteId.value
  deleting.value = id
  router.delete(`/dashboard/genres/${id}`, {
    preserveScroll: true,
    onFinish: () => {
      deleting.value = null
      pendingDeleteId.value = null
    },
  })
}
</script>

<template>
  <div class="py-4 sm:py-6 space-y-6">
    <Head title="Genres Management" />

    <ConfirmModal
      :show="pendingDeleteId !== null"
      title="Delete Genre"
      message="Are you sure you want to delete this genre? This action cannot be undone."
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
          <span class="text-zinc-900 font-medium">Genres</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Genres Management</h1>
        <p class="text-sm text-gray-500 mt-0.5">Organize and manage genres for books and posts.</p>
      </div>
      <Link
        href="/dashboard/genres/create"
        class="inline-flex items-center gap-2 px-4 py-2.5 bg-zinc-900 hover:bg-black text-white text-sm font-medium rounded-lg shadow-sm transition-colors self-start sm:self-auto"
      >
        + Add New Genre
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
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Total Genres</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ props.genres.total }}</p>
      </div>
      <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Latest Listed</p>
        <p class="text-lg font-bold text-gray-900 mt-1 truncate">{{ props.genres.data[0]?.name || '—' }}</p>
      </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
      <div v-if="!props.genres.data.length" class="p-12 text-center space-y-3">
        <p class="text-base font-semibold text-gray-900">No genres found</p>
        <p class="text-sm text-gray-500">Create your first genre to organize content.</p>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-100 text-sm">
          <thead class="bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
            <tr>
              <th class="px-5 py-3 text-left">Genre Name</th>
              <th class="px-4 py-3 text-left">Slug</th>
              <th class="px-4 py-3 text-left">Books</th>
              <th class="px-5 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 bg-white">
            <tr v-for="genre in props.genres.data" :key="genre.id" class="hover:bg-gray-50/60 transition-colors">
              <td class="px-5 py-3.5 font-semibold text-gray-900">{{ genre.name }}</td>
              <td class="px-4 py-3.5">
                <code class="text-xs bg-gray-100 text-gray-700 px-2 py-0.5 rounded font-mono">{{ genre.slug }}</code>
              </td>
              <td class="px-4 py-3.5">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-zinc-100 text-zinc-700 border border-zinc-200">
                  {{ genre.books_count || 0 }} books
                </span>
              </td>
              <td class="px-5 py-3.5 whitespace-nowrap">
                <div class="flex justify-end gap-1.5">
                  <Link
                    :href="`/dashboard/genres/${genre.id}/edit`"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-zinc-900 text-white hover:bg-black"
                  >
                    Edit
                  </Link>
                  <button
                    type="button"
                    :disabled="deleting === genre.id"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium border border-red-200 text-red-600 hover:bg-red-50 disabled:opacity-50"
                    @click="pendingDeleteId = genre.id"
                  >
                    {{ deleting === genre.id ? 'Deleting…' : 'Delete' }}
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div
        v-if="props.genres.prev_page_url || props.genres.next_page_url"
        class="px-5 py-3.5 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500"
      >
        <span>Showing {{ props.genres.from }}–{{ props.genres.to }} of {{ props.genres.total }}</span>
        <div class="flex gap-2">
          <Link v-if="props.genres.prev_page_url" :href="props.genres.prev_page_url" preserve-scroll class="px-3 py-1.5 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50">← Prev</Link>
          <Link v-if="props.genres.next_page_url" :href="props.genres.next_page_url" preserve-scroll class="px-3 py-1.5 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-50">Next →</Link>
        </div>
      </div>
    </div>
  </div>
</template>
