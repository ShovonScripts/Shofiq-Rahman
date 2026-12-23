<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  achievements: { type: Array, default: () => [] },
})

const deleting = ref(null)
const processing = ref(false)

const years = computed(() => props.achievements.map(a => Number(a.year)).filter(y => !isNaN(y) && y > 0))
const latestYear = computed(() => years.value.length ? Math.max(...years.value) : '—')
const earliestYear = computed(() => years.value.length ? Math.min(...years.value) : '—')

const confirmDelete = (item) => {
  deleting.value = item
}

const executeDelete = () => {
  if (!deleting.value) return
  processing.value = true
  router.delete(route('dashboard.about.achievements.destroy', deleting.value.id), {
    preserveScroll: true,
    onFinish: () => {
      processing.value = false
      deleting.value = null
    },
  })
}
</script>

<template>
  <Head title="Achievements" />

  <div class="py-4 sm:py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <nav class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1.5">
          <Link :href="route('dashboard')" class="hover:text-gray-900 transition-colors">Dashboard</Link>
          <span>/</span>
          <Link :href="route('dashboard.about.edit')" class="hover:text-gray-900 transition-colors">Author Profile</Link>
          <span>/</span>
          <span class="text-gray-900">Achievements</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Achievements</h1>
        <p class="text-sm text-gray-500 mt-0.5">Showcase awards, honors, and literary milestones.</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <Link
          :href="route('dashboard.about.edit')"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
        >
          Author Profile
        </Link>
        <Link
          :href="route('dashboard.about.achievements.create')"
          class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium transition-colors"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
          Add Achievement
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
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Total Achievements</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ props.achievements.length }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Latest Year</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ latestYear }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-zinc-100 text-zinc-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Earliest Year</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ earliestYear }}</p>
        </div>
      </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50/80">
            <tr>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Achievement</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Year</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Order</th>
              <th class="px-5 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-gray-500">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 bg-white">
            <tr v-if="!props.achievements.length">
              <td colspan="4" class="px-6 py-14 text-center">
                <div class="flex flex-col items-center justify-center">
                  <div class="w-12 h-12 rounded-xl bg-gray-100 text-gray-400 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                  </div>
                  <p class="text-sm font-semibold text-gray-900">No achievements yet</p>
                  <p class="text-xs text-gray-500 mt-1">Add awards, recognitions, or key milestones to display on your profile.</p>
                </div>
              </td>
            </tr>
            <tr v-for="a in props.achievements" :key="a.id" class="hover:bg-gray-50/60 transition-colors">
              <td class="px-5 py-4">
                <div class="flex items-start gap-3">
                  <div class="w-9 h-9 rounded-lg bg-zinc-100 text-zinc-700 flex items-center justify-center shrink-0 text-sm">
                    <span v-if="a.icon && !a.icon.startsWith('bi-')">{{ a.icon }}</span>
                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                  </div>
                  <div class="min-w-0">
                    <Link :href="route('dashboard.about.achievements.edit', a.id)" class="text-sm font-semibold text-gray-900 hover:underline">
                      {{ a.title }}
                    </Link>
                    <p v-if="a.description_md || a.description" class="text-xs text-gray-500 mt-0.5 line-clamp-2 max-w-xl">
                      {{ (a.description_md || a.description).slice(0, 120) }}{{ (a.description_md || a.description).length > 120 ? '…' : '' }}
                    </p>
                  </div>
                </div>
              </td>
              <td class="px-5 py-4 whitespace-nowrap">
                <span v-if="a.year" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-zinc-100 text-zinc-800 border border-zinc-200">
                  {{ a.year }}
                </span>
                <span v-else class="text-xs text-gray-400">—</span>
              </td>
              <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600 tabular-nums">
                {{ a.sort_order ?? 0 }}
              </td>
              <td class="px-5 py-4 whitespace-nowrap">
                <div class="flex items-center justify-end gap-1.5">
                  <Link
                    :href="route('dashboard.about.achievements.edit', a.id)"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 transition-colors"
                  >
                    Edit
                  </Link>
                  <button
                    type="button"
                    @click="confirmDelete(a)"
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
    title="Delete Achievement"
    :message="`Are you sure you want to delete &quot;${deleting?.title || ''}&quot;? This action cannot be undone.`"
    confirm-text="Delete"
    :processing="processing"
    @cancel="deleting = null"
    @confirm="executeDelete"
  />
</template>
