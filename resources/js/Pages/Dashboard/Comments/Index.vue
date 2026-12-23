<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  comments: {
    type: Object,
    default: () => ({
      data: [], total: 0, from: 0, to: 0, current_page: 1, last_page: 1,
      prev_page_url: null, next_page_url: null,
    }),
  },
})

const busyId = ref(null)
const deleting = ref(null)
const deletingBusy = ref(false)

const approvedCount = computed(() => props.comments.data.filter(c => c.is_approved).length)
const pendingCount = computed(() => props.comments.data.filter(c => !c.is_approved).length)
const uniqueContentCount = computed(() => new Set(props.comments.data.map(c => c.commentable_type).filter(Boolean)).size)

const approve = (id) => {
  busyId.value = id
  router.patch(`/dashboard/comments/${id}/approve`, {}, {
    preserveScroll: true,
    onFinish: () => { busyId.value = null },
  })
}

const unapprove = (id) => {
  busyId.value = id
  router.patch(`/dashboard/comments/${id}/unapprove`, {}, {
    preserveScroll: true,
    onFinish: () => { busyId.value = null },
  })
}

const executeDelete = () => {
  if (!deleting.value) return
  deletingBusy.value = true
  router.delete(`/dashboard/comments/${deleting.value.id}`, {
    preserveScroll: true,
    onFinish: () => {
      deletingBusy.value = false
      deleting.value = null
    },
  })
}

const formatDate = (date) => {
  if (!date) return '—'
  const d = new Date(date)
  if (isNaN(d.getTime())) return '—'
  return d.toLocaleDateString('en-US', {
    year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit',
  })
}

const truncate = (text, length = 110) => {
  if (!text) return '—'
  return text.length > length ? `${text.slice(0, length)}…` : text
}
</script>

<template>
  <Head title="Comments" />

  <div class="py-4 sm:py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <nav class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1.5">
          <Link :href="route('dashboard')" class="hover:text-gray-900 transition-colors">Dashboard</Link>
          <span>/</span>
          <span class="text-gray-900">Comments</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Comments</h1>
        <p class="text-sm text-gray-500 mt-0.5">Moderate reader comments across posts, books, Alapcharita, and photography.</p>
      </div>
      <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-200 self-start sm:self-auto">
        {{ comments.total }} Total
      </span>
    </div>

    <!-- Flash -->
    <div v-if="$page.props.flash?.success" class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium flex items-center gap-2.5">
      <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      <span>{{ $page.props.flash.success }}</span>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-zinc-100 text-zinc-900 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Total</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ comments.total }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Approved (Page)</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ approvedCount }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Pending (Page)</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ pendingCount }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-zinc-100 text-zinc-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Content Types</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ uniqueContentCount }}</p>
        </div>
      </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50/80">
            <tr>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Author</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Comment</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Content</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Date</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Status</th>
              <th class="px-5 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-gray-500">Actions</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100 bg-white">
            <tr v-if="!comments.data.length">
              <td colspan="6" class="px-6 py-14 text-center">
                <div class="flex flex-col items-center justify-center">
                  <div class="w-12 h-12 rounded-xl bg-gray-100 text-gray-400 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                  </div>
                  <p class="text-sm font-semibold text-gray-900">No comments yet</p>
                  <p class="text-xs text-gray-500 mt-1">Reader comments will appear here for moderation.</p>
                </div>
              </td>
            </tr>

            <tr v-for="comment in comments.data" :key="comment.id" class="hover:bg-gray-50/60 transition-colors">
              <td class="px-5 py-4 whitespace-nowrap">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-full bg-zinc-100 text-zinc-700 text-xs font-semibold flex items-center justify-center shrink-0">
                    {{ (comment.author?.name || 'A').charAt(0).toUpperCase() }}
                  </div>
                  <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-900">{{ comment.author?.name || 'Anonymous' }}</p>
                    <p v-if="comment.author?.email" class="text-xs text-gray-500">{{ comment.author.email }}</p>
                  </div>
                </div>
              </td>

              <td class="px-5 py-4">
                <p class="text-sm text-gray-800 max-w-xs leading-relaxed">{{ truncate(comment.body, 110) }}</p>
              </td>

              <td class="px-5 py-4">
                <div class="max-w-[200px]">
                  <p class="text-sm font-medium text-gray-900 truncate">{{ comment.commentable?.title || '—' }}</p>
                  <p class="text-xs text-gray-500 capitalize">{{ comment.commentable_type?.toLowerCase() || 'Content' }}</p>
                </div>
              </td>

              <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                {{ formatDate(comment.created_at) }}
              </td>

              <td class="px-5 py-4 whitespace-nowrap">
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border"
                  :class="comment.is_approved
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : 'bg-amber-50 text-amber-700 border-amber-200'"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="comment.is_approved ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                  {{ comment.is_approved ? 'Approved' : 'Pending' }}
                </span>
              </td>

              <td class="px-5 py-4 whitespace-nowrap">
                <div class="flex items-center justify-end gap-1.5">
                  <button
                    v-if="!comment.is_approved"
                    type="button"
                    :disabled="busyId === comment.id"
                    @click="approve(comment.id)"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 disabled:opacity-50 transition-colors"
                  >
                    Approve
                  </button>
                  <button
                    v-else
                    type="button"
                    :disabled="busyId === comment.id"
                    @click="unapprove(comment.id)"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 hover:bg-amber-100 disabled:opacity-50 transition-colors"
                  >
                    Unapprove
                  </button>
                  <button
                    type="button"
                    :disabled="busyId === comment.id"
                    @click="deleting = comment"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-red-700 bg-red-50 border border-red-200 hover:bg-red-100 disabled:opacity-50 transition-colors"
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
        v-if="comments.prev_page_url || comments.next_page_url"
        class="px-5 py-3.5 bg-gray-50/60 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <p class="text-xs text-gray-600">
          Showing <span class="font-medium text-gray-900">{{ comments.from }}</span> to <span class="font-medium text-gray-900">{{ comments.to }}</span> of <span class="font-medium text-gray-900">{{ comments.total }}</span>
        </p>
        <div class="flex items-center gap-2">
          <Link
            v-if="comments.prev_page_url"
            :href="comments.prev_page_url"
            preserve-scroll
            class="px-3 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 transition-colors"
          >
            ← Previous
          </Link>
          <Link
            v-if="comments.next_page_url"
            :href="comments.next_page_url"
            preserve-scroll
            class="px-3 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 transition-colors"
          >
            Next →
          </Link>
        </div>
      </div>
    </div>
  </div>

  <ConfirmModal
    :show="Boolean(deleting)"
    title="Delete Comment"
    message="Are you sure you want to permanently delete this comment?"
    confirm-text="Delete"
    :processing="deletingBusy"
    @cancel="deleting = null"
    @confirm="executeDelete"
  />
</template>
