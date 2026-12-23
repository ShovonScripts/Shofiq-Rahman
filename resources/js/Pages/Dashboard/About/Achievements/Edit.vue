<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import MarkdownEditor from '@/Components/MarkdownEditor.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  achievement: {
    type: Object,
    default: () => ({ title: '', year: '', description_md: '', icon: '', sort_order: 0 }),
  },
})

const form = useForm({
  title: props.achievement.title || '',
  year: props.achievement.year || '',
  description_md: props.achievement.description_md || '',
  icon: props.achievement.icon || '',
  sort_order: props.achievement.sort_order || 0,
})

const submit = () => {
  form.put(route('dashboard.about.achievements.update', props.achievement.id), {
    preserveScroll: true,
  })
}
</script>

<template>
  <Head title="Edit Achievement" />

  <div class="py-4 sm:py-6 max-w-3xl space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <nav class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1.5">
          <Link :href="route('dashboard')" class="hover:text-gray-900 transition-colors">Dashboard</Link>
          <span>/</span>
          <Link :href="route('dashboard.about.achievements.index')" class="hover:text-gray-900 transition-colors">Achievements</Link>
          <span>/</span>
          <span class="text-gray-900">Edit</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Edit Achievement</h1>
        <p class="text-sm text-gray-500 mt-0.5">Update details for this milestone or recognition.</p>
      </div>
      <Link
        :href="route('dashboard.about.achievements.index')"
        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors shrink-0"
      >
        ← All Achievements
      </Link>
    </div>

    <!-- Flash / Error -->
    <div v-if="$page.props.flash?.success" class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium flex items-center gap-2.5">
      <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      <span>{{ $page.props.flash.success }}</span>
    </div>
    <div v-if="form.hasErrors" class="bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-800 font-medium">
      Please review the highlighted fields and try again.
    </div>

    <!-- Form Card -->
    <form @submit.prevent="submit" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="p-5 sm:p-6 space-y-5">
        <div>
          <label for="achievement-title" class="block text-sm font-medium text-gray-700 mb-1.5">Title <span class="text-red-500">*</span></label>
          <input
            id="achievement-title"
            v-model="form.title"
            type="text"
            required
            class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
            placeholder="Enter achievement title"
          />
          <p v-if="form.errors.title" class="text-xs text-red-600 mt-1">{{ form.errors.title }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div>
            <label for="achievement-year" class="block text-sm font-medium text-gray-700 mb-1.5">Year <span class="text-red-500">*</span></label>
            <input
              id="achievement-year"
              v-model="form.year"
              type="number"
              inputmode="numeric"
              required
              class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
              placeholder="2024"
            />
            <p v-if="form.errors.year" class="text-xs text-red-600 mt-1">{{ form.errors.year }}</p>
          </div>
          <div>
            <label for="achievement-icon" class="block text-sm font-medium text-gray-700 mb-1.5">Icon / Emoji</label>
            <input
              id="achievement-icon"
              v-model="form.icon"
              type="text"
              class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
              placeholder="Optional (e.g. 🏆)"
            />
            <p v-if="form.errors.icon" class="text-xs text-red-600 mt-1">{{ form.errors.icon }}</p>
          </div>
          <div>
            <label for="achievement-order" class="block text-sm font-medium text-gray-700 mb-1.5">Sort Order</label>
            <input
              id="achievement-order"
              v-model.number="form.sort_order"
              type="number"
              min="0"
              class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
              placeholder="0"
            />
            <p v-if="form.errors.sort_order" class="text-xs text-red-600 mt-1">{{ form.errors.sort_order }}</p>
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1.5">Description <span class="text-red-500">*</span></label>
          <MarkdownEditor
            v-model="form.description_md"
            placeholder="Describe this achievement in detail..."
            :min-height="200"
          />
          <p v-if="form.errors.description_md" class="text-xs text-red-600 mt-1">{{ form.errors.description_md }}</p>
        </div>
      </div>

      <div class="px-5 sm:px-6 py-4 bg-gray-50/80 border-t border-gray-200 flex items-center justify-end gap-2.5">
        <Link
          :href="route('dashboard.about.achievements.index')"
          class="px-4 py-2 rounded-lg bg-white border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
        >
          Cancel
        </Link>
        <button
          type="submit"
          :disabled="form.processing"
          class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium disabled:opacity-50 transition-colors"
        >
          <svg v-if="form.processing" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
          <span>{{ form.processing ? 'Updating...' : 'Update Achievement' }}</span>
        </button>
      </div>
    </form>
  </div>
</template>
