<script setup>
import { ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  message: { type: Object, required: true },
})

const showDeleteModal = ref(false)
const deleting = ref(false)

const form = useForm({
  reply_subject: props.message.reply_subject || '',
  reply_body: props.message.reply_body || '',
})

const sendReply = () => {
  form.post(`/dashboard/contacts/${props.message.id}/reply`, {
    preserveScroll: true,
    onSuccess: () => form.reset(),
  })
}

const executeDelete = () => {
  deleting.value = true
  router.delete(`/dashboard/contacts/${props.message.id}`, {
    onFinish: () => {
      deleting.value = false
      showDeleteModal.value = false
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
    new: { label: 'Unread', badge: 'bg-zinc-900 text-white border-zinc-900' },
    unread: { label: 'Unread', badge: 'bg-zinc-900 text-white border-zinc-900' },
    read: { label: 'Read', badge: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
    replied: { label: 'Replied', badge: 'bg-blue-50 text-blue-700 border-blue-200' },
    archived: { label: 'Archived', badge: 'bg-gray-100 text-gray-700 border-gray-200' },
  }
  return map[status] || map.unread
}

const hasReply = Boolean(props.message.reply_subject || props.message.reply_body)
</script>

<template>
  <Head :title="`Message from ${message.name}`" />

  <div class="py-4 sm:py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <nav class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1.5">
          <Link :href="route('dashboard')" class="hover:text-gray-900 transition-colors">Dashboard</Link>
          <span>/</span>
          <Link :href="route('dashboard.contacts.index')" class="hover:text-gray-900 transition-colors">Messages</Link>
          <span>/</span>
          <span class="text-gray-900 truncate max-w-[200px]">{{ message.name }}</span>
        </nav>
        <div class="flex flex-wrap items-center gap-2.5">
          <h1 class="text-2xl font-bold text-gray-900 tracking-tight">{{ message.name }}</h1>
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border" :class="statusMeta(message.status).badge">
            {{ statusMeta(message.status).label }}
          </span>
        </div>
        <p class="text-sm text-gray-500 mt-0.5">{{ message.email }} · {{ formatDate(message.created_at) }}</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <Link
          :href="route('dashboard.contacts.index')"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
        >
          ← All Messages
        </Link>
        <button
          type="button"
          @click="showDeleteModal = true"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-red-50 border border-red-200 text-sm font-medium text-red-700 hover:bg-red-100 transition-colors"
        >
          Delete
        </button>
      </div>
    </div>

    <!-- Flash / Error -->
    <div v-if="$page.props.flash?.success" class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium flex items-center gap-2.5">
      <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      <span>{{ $page.props.flash.success }}</span>
    </div>
    <div v-if="form.hasErrors" class="bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-800 font-medium">
      Please review the reply fields and try again.
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
      <!-- Incoming Message Card -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
          <h2 class="text-sm font-semibold text-gray-900">Message Details</h2>
        </div>
        <div class="p-5 sm:p-6 space-y-5">
          <div class="flex items-center gap-3.5 p-4 rounded-xl bg-gray-50 border border-gray-200">
            <div class="w-11 h-11 rounded-full bg-zinc-900 text-white text-sm font-semibold flex items-center justify-center shrink-0">
              {{ (message.name || '?').charAt(0).toUpperCase() }}
            </div>
            <div class="min-w-0">
              <p class="text-sm font-semibold text-gray-900">{{ message.name }}</p>
              <p class="text-xs text-gray-600 truncate">{{ message.email }}</p>
              <p v-if="message.phone" class="text-xs text-gray-500 mt-0.5">{{ message.phone }}</p>
            </div>
          </div>

          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">Subject</p>
            <p class="text-sm font-medium text-gray-900 bg-white border border-gray-200 rounded-lg px-3.5 py-2.5">
              {{ message.subject || 'No Subject' }}
            </p>
          </div>

          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">Message</p>
            <div class="text-sm text-gray-800 bg-white border border-gray-200 rounded-lg px-3.5 py-3 whitespace-pre-wrap leading-relaxed min-h-[140px]">
              {{ message.message }}
            </div>
          </div>

          <div class="pt-4 border-t border-gray-100 grid grid-cols-2 gap-4 text-xs text-gray-600">
            <div>
              <span class="font-medium text-gray-900 block">Received</span>
              <span class="mt-0.5 block">{{ formatDate(message.created_at) }}</span>
            </div>
            <div>
              <span class="font-medium text-gray-900 block">IP Address</span>
              <span class="mt-0.5 block font-mono">{{ message.ip_address || 'Unknown' }}</span>
            </div>
            <div v-if="message.replied_at" class="col-span-2">
              <span class="font-medium text-gray-900 block">Replied At</span>
              <span class="mt-0.5 block">{{ formatDate(message.replied_at) }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Reply Card -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
          <h2 class="text-sm font-semibold text-gray-900">Send Reply</h2>
        </div>
        <div class="p-5 sm:p-6 space-y-5">
          <form @submit.prevent="sendReply" class="space-y-4">
            <div>
              <label for="reply_subject" class="block text-sm font-medium text-gray-700 mb-1.5">Reply Subject <span class="text-red-500">*</span></label>
              <input
                id="reply_subject"
                v-model="form.reply_subject"
                type="text"
                required
                :disabled="form.processing"
                class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 disabled:bg-gray-100 transition-colors"
                placeholder="Enter reply subject"
              />
              <p v-if="form.errors.reply_subject" class="text-xs text-red-600 mt-1">{{ form.errors.reply_subject }}</p>
            </div>

            <div>
              <label for="reply_body" class="block text-sm font-medium text-gray-700 mb-1.5">Reply Message <span class="text-red-500">*</span></label>
              <textarea
                id="reply_body"
                v-model="form.reply_body"
                rows="8"
                required
                :disabled="form.processing"
                class="w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 disabled:bg-gray-100 transition-colors resize-y"
                placeholder="Write your reply message..."
              ></textarea>
              <p v-if="form.errors.reply_body" class="text-xs text-red-600 mt-1">{{ form.errors.reply_body }}</p>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
              <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium disabled:opacity-50 transition-colors"
              >
                <svg v-if="form.processing" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                <span>{{ form.processing ? 'Sending...' : 'Send Reply' }}</span>
              </button>
            </div>
          </form>

          <div v-if="hasReply" class="pt-5 border-t border-gray-100 space-y-2">
            <div class="flex items-center justify-between">
              <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500">Previous Reply</h3>
              <span class="text-xs text-gray-500">{{ formatDate(message.replied_at) }}</span>
            </div>
            <div class="rounded-xl bg-zinc-50 border border-zinc-200 p-4 space-y-2">
              <p class="text-xs text-gray-600"><strong class="text-gray-900">Subject:</strong> {{ message.reply_subject }}</p>
              <p class="text-sm text-gray-800 whitespace-pre-wrap leading-relaxed">{{ message.reply_body }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <ConfirmModal
    :show="showDeleteModal"
    title="Delete Message"
    :message="`Are you sure you want to delete the message from &quot;${message.name}&quot;?`"
    confirm-text="Delete"
    :processing="deleting"
    @cancel="showDeleteModal = false"
    @confirm="executeDelete"
  />
</template>
