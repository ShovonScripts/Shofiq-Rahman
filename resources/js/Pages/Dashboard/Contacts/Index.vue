<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  messages: {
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

const unreadCount = computed(() => props.messages.data.filter(m => m.status === 'new' || m.status === 'unread').length)
const readCount = computed(() => props.messages.data.filter(m => m.status === 'read').length)
const repliedCount = computed(() => props.messages.data.filter(m => m.status === 'replied').length)

const toggleStatus = (id, currentStatus) => {
  const newStatus = (currentStatus === 'read' || currentStatus === 'replied') ? 'unread' : 'read'
  busyId.value = id
  router.patch(`/dashboard/contacts/${id}`, { status: newStatus }, {
    preserveScroll: true,
    onSuccess: () => router.reload({ only: ['messages'] }),
    onFinish: () => { busyId.value = null },
  })
}

const executeDelete = () => {
  if (!deleting.value) return
  deletingBusy.value = true
  router.delete(`/dashboard/contacts/${deleting.value.id}`, {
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

const statusMeta = (status) => {
  const map = {
    new: { label: 'Unread', badge: 'bg-zinc-900 text-white border-zinc-900', dot: 'bg-white' },
    unread: { label: 'Unread', badge: 'bg-zinc-900 text-white border-zinc-900', dot: 'bg-white' },
    read: { label: 'Read', badge: 'bg-emerald-50 text-emerald-700 border-emerald-200', dot: 'bg-emerald-500' },
    replied: { label: 'Replied', badge: 'bg-blue-50 text-blue-700 border-blue-200', dot: 'bg-blue-500' },
    archived: { label: 'Archived', badge: 'bg-gray-100 text-gray-700 border-gray-200', dot: 'bg-gray-500' },
  }
  return map[status] || map.unread
}

const hasReply = (message) => Boolean(message.reply_subject || message.reply_body)
</script>

<template>
  <Head title="Contact Messages" />

  <div class="py-4 sm:py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <nav class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1.5">
          <Link :href="route('dashboard')" class="hover:text-gray-900 transition-colors">Dashboard</Link>
          <span>/</span>
          <span class="text-gray-900">Messages</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Contact Messages</h1>
        <p class="text-sm text-gray-500 mt-0.5">Read and reply to inquiries sent from the public contact form.</p>
      </div>
      <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-200 self-start sm:self-auto">
        {{ messages.total }} Total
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
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Total</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ messages.total }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Unread (Page)</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ unreadCount }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Read (Page)</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ readCount }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Replied (Page)</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ repliedCount }}</p>
        </div>
      </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50/80">
            <tr>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Sender</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Message</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Status</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Received</th>
              <th class="px-5 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-gray-500">Actions</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100 bg-white">
            <tr v-if="!messages.data.length">
              <td colspan="5" class="px-6 py-14 text-center">
                <div class="flex flex-col items-center justify-center">
                  <div class="w-12 h-12 rounded-xl bg-gray-100 text-gray-400 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                  </div>
                  <p class="text-sm font-semibold text-gray-900">No messages yet</p>
                  <p class="text-xs text-gray-500 mt-1">Messages submitted through the contact page will appear here.</p>
                </div>
              </td>
            </tr>

            <tr
              v-for="message in messages.data"
              :key="message.id"
              class="hover:bg-gray-50/70 transition-colors"
              :class="(message.status === 'unread' || message.status === 'new') ? 'bg-zinc-50/70' : ''"
            >
              <td class="px-5 py-4 whitespace-nowrap">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-full bg-zinc-100 text-zinc-700 text-xs font-semibold flex items-center justify-center shrink-0">
                    {{ (message.name || '?').charAt(0).toUpperCase() }}
                  </div>
                  <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900 truncate">{{ message.name }}</p>
                    <p class="text-xs text-gray-500 truncate">{{ message.email }}</p>
                    <p v-if="message.phone" class="text-xs text-gray-500">{{ message.phone }}</p>
                  </div>
                </div>
              </td>

              <td class="px-5 py-4">
                <div class="max-w-xs">
                  <Link :href="`/dashboard/contacts/${message.id}`" class="text-sm font-medium text-gray-900 hover:underline block truncate">
                    {{ message.subject || 'No Subject' }}
                  </Link>
                  <p class="text-xs text-gray-500 mt-0.5 line-clamp-2">
                    {{ message.message?.slice(0, 90) }}{{ message.message?.length > 90 ? '…' : '' }}
                  </p>
                  <span v-if="hasReply(message)" class="inline-flex items-center gap-1 mt-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium bg-blue-50 text-blue-700 border border-blue-200">
                    Replied
                  </span>
                </div>
              </td>

              <td class="px-5 py-4 whitespace-nowrap">
                <button
                  type="button"
                  :disabled="busyId === message.id"
                  @click="toggleStatus(message.id, message.status)"
                  :title="(message.status === 'unread' || message.status === 'new') ? 'Mark as read' : 'Mark as unread'"
                  class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border cursor-pointer disabled:opacity-50 transition-opacity hover:opacity-80"
                  :class="statusMeta(message.status).badge"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="statusMeta(message.status).dot"></span>
                  {{ statusMeta(message.status).label }}
                </button>
              </td>

              <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                {{ formatDate(message.created_at) }}
              </td>

              <td class="px-5 py-4 whitespace-nowrap">
                <div class="flex items-center justify-end gap-1.5">
                  <Link
                    :href="`/dashboard/contacts/${message.id}`"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 transition-colors"
                  >
                    View
                  </Link>
                  <button
                    type="button"
                    :disabled="busyId === message.id"
                    @click="deleting = message"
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
        v-if="messages.prev_page_url || messages.next_page_url"
        class="px-5 py-3.5 bg-gray-50/60 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <p class="text-xs text-gray-600">
          Showing <span class="font-medium text-gray-900">{{ messages.from }}</span> to <span class="font-medium text-gray-900">{{ messages.to }}</span> of <span class="font-medium text-gray-900">{{ messages.total }}</span>
        </p>
        <div class="flex items-center gap-2">
          <Link
            v-if="messages.prev_page_url"
            :href="messages.prev_page_url"
            preserve-scroll
            class="px-3 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 transition-colors"
          >
            ← Previous
          </Link>
          <Link
            v-if="messages.next_page_url"
            :href="messages.next_page_url"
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
    title="Delete Message"
    :message="`Are you sure you want to delete the message from &quot;${deleting?.name || ''}&quot;?`"
    confirm-text="Delete"
    :processing="deletingBusy"
    @cancel="deleting = null"
    @confirm="executeDelete"
  />
</template>
