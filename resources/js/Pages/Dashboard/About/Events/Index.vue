<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  events: { type: Array, default: () => [] },
})

const deleting = ref(null)
const processing = ref(false)

const formatDate = (date) => {
  if (!date) return '—'
  const d = new Date(date)
  if (isNaN(d.getTime())) return '—'
  return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
}

const publishedCount = computed(() => props.events.filter(e => e.is_published).length)
const latestDate = computed(() => {
  const dates = props.events.map(e => new Date(e.happened_at).getTime()).filter(t => !isNaN(t))
  return dates.length ? formatDate(Math.max(...dates)) : '—'
})

const confirmDelete = (item) => {
  deleting.value = item
}

const executeDelete = () => {
  if (!deleting.value) return
  processing.value = true
  router.delete(route('dashboard.about.events.destroy', deleting.value.id), {
    preserveScroll: true,
    onFinish: () => {
      processing.value = false
      deleting.value = null
    },
  })
}
</script>

<template>
  <Head title="Life Events" />

  <div class="py-4 sm:py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <nav class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1.5">
          <Link :href="route('dashboard')" class="hover:text-gray-900 transition-colors">Dashboard</Link>
          <span>/</span>
          <Link :href="route('dashboard.about.edit')" class="hover:text-gray-900 transition-colors">Author Profile</Link>
          <span>/</span>
          <span class="text-gray-900">Life Events</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Life Events</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage timeline milestones, book launches, and notable events.</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <Link
          :href="route('dashboard.about.edit')"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
        >
          Author Profile
        </Link>
        <Link
          :href="route('dashboard.about.events.create')"
          class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium transition-colors"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
          Add Event
        </Link>
      </div>
    </div>

    <!-- Flash -->
    <div v-if="$page.props.flash?.success" class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium flex items-center gap-2.5">
      <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      <span>{{ $page.props.flash.success }}</span>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-zinc-100 text-zinc-900 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Total Events</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ props.events.length }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Published</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ publishedCount }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-zinc-100 text-zinc-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Latest Event</p>
          <p class="text-xl font-bold text-gray-900 tracking-tight">{{ latestDate }}</p>
        </div>
      </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50/80">
            <tr>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Event</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Date & Location</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Status</th>
              <th class="px-5 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-gray-500">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 bg-white">
            <tr v-if="!props.events.length">
              <td colspan="4" class="px-6 py-14 text-center">
                <div class="flex flex-col items-center justify-center">
                  <div class="w-12 h-12 rounded-xl bg-gray-100 text-gray-400 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                  </div>
                  <p class="text-sm font-semibold text-gray-900">No life events yet</p>
                  <p class="text-xs text-gray-500 mt-1">Add timeline milestones to appear on the About page.</p>
                </div>
              </td>
            </tr>
            <tr v-for="event in props.events" :key="event.id" class="hover:bg-gray-50/60 transition-colors">
              <td class="px-5 py-4">
                <div class="flex items-start gap-3">
                  <img
                    v-if="event.image_url"
                    :src="event.image_url"
                    :alt="event.headline"
                    class="w-11 h-11 rounded-lg object-cover border border-gray-200 shrink-0"
                  />
                  <div v-else class="w-11 h-11 rounded-lg bg-zinc-100 text-zinc-500 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                  </div>
                  <div class="min-w-0">
                    <Link :href="route('dashboard.about.events.edit', event.id)" class="text-sm font-semibold text-gray-900 hover:underline">
                      {{ event.headline }}
                    </Link>
                    <p v-if="event.description_md" class="text-xs text-gray-500 mt-0.5 line-clamp-2 max-w-md">
                      {{ event.description_md.slice(0, 120) }}{{ event.description_md.length > 120 ? '…' : '' }}
                    </p>
                  </div>
                </div>
              </td>
              <td class="px-5 py-4 whitespace-nowrap">
                <div class="text-xs font-medium text-gray-900">{{ formatDate(event.happened_at) }}</div>
                <div v-if="event.location" class="text-xs text-gray-500 mt-0.5">{{ event.location }}</div>
              </td>
              <td class="px-5 py-4 whitespace-nowrap">
                <span
                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border"
                  :class="event.is_published
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : 'bg-amber-50 text-amber-700 border-amber-200'"
                >
                  {{ event.is_published ? 'Published' : 'Draft' }}
                </span>
              </td>
              <td class="px-5 py-4 whitespace-nowrap">
                <div class="flex items-center justify-end gap-1.5">
                  <Link
                    :href="route('dashboard.about.events.edit', event.id)"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 transition-colors"
                  >
                    Edit
                  </Link>
                  <button
                    type="button"
                    @click="confirmDelete(event)"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium text-red-700 bg-red-50 border border-red-200 hover:bg-red-100 transition-colors"
                  >
                    Delete
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <ConfirmModal
    :show="Boolean(deleting)"
    title="Delete Life Event"
    :message="`Are you sure you want to delete &quot;${deleting?.headline || ''}&quot;? This action cannot be undone.`"
    confirm-text="Delete"
    :processing="processing"
    @cancel="deleting = null"
    @confirm="executeDelete"
  />
</template>
