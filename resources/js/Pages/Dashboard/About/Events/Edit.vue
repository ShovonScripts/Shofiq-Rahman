<script setup>
import { ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import MarkdownEditor from '@/Components/MarkdownEditor.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  event: {
    type: Object,
    default: () => ({ happened_at: '', headline: '', description_md: '', location: '', sort_order: 0 }),
  },
})

const previewUrl = ref(props.event.image_url || null)

const form = useForm({
  happened_at: props.event.happened_at || '',
  headline: props.event.headline || '',
  description_md: props.event.description_md || '',
  location: props.event.location || '',
  sort_order: props.event.sort_order || 0,
  is_published: Boolean(props.event.is_published),
  image: null,
})

const submit = () => {
  form
    .transform(data => ({ ...data, _method: 'put' }))
    .post(route('dashboard.about.events.update', props.event.id), {
      forceFormData: true,
      preserveScroll: true,
    })
}

const handleFileChange = (e) => {
  const file = e.target.files?.[0] ?? null
  form.image = file
  previewUrl.value = file ? URL.createObjectURL(file) : (props.event.image_url || null)
}
</script>

<template>
  <Head title="Edit Life Event" />

  <div class="py-4 sm:py-6 max-w-3xl space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <nav class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1.5">
          <Link :href="route('dashboard')" class="hover:text-gray-900 transition-colors">Dashboard</Link>
          <span>/</span>
          <Link :href="route('dashboard.about.events.index')" class="hover:text-gray-900 transition-colors">Life Events</Link>
          <span>/</span>
          <span class="text-gray-900">Edit</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Edit Life Event</h1>
        <p class="text-sm text-gray-500 mt-0.5">Update details, media, and visibility for this event.</p>
      </div>
      <Link
        :href="route('dashboard.about.events.index')"
        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors shrink-0"
      >
        ← All Events
      </Link>
    </div>

    <div v-if="$page.props.flash?.success" class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium flex items-center gap-2.5">
      <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      <span>{{ $page.props.flash.success }}</span>
    </div>
    <div v-if="form.hasErrors" class="bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-800 font-medium">
      Please review the highlighted fields and try again.
    </div>

    <form @submit.prevent="submit" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="p-5 sm:p-6 space-y-5">
        <div>
          <label for="event-headline" class="block text-sm font-medium text-gray-700 mb-1.5">Headline <span class="text-red-500">*</span></label>
          <input
            id="event-headline"
            v-model="form.headline"
            type="text"
            required
            class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
            placeholder="Enter a compelling headline"
          />
          <p v-if="form.errors.headline" class="text-xs text-red-600 mt-1">{{ form.errors.headline }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="event-date" class="block text-sm font-medium text-gray-700 mb-1.5">Event Date <span class="text-red-500">*</span></label>
            <input
              id="event-date"
              v-model="form.happened_at"
              type="date"
              required
              class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
            />
            <p v-if="form.errors.happened_at" class="text-xs text-red-600 mt-1">{{ form.errors.happened_at }}</p>
          </div>
          <div>
            <label for="event-location" class="block text-sm font-medium text-gray-700 mb-1.5">Location</label>
            <input
              id="event-location"
              v-model="form.location"
              type="text"
              class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
              placeholder="City, Country or Venue"
            />
            <p v-if="form.errors.location" class="text-xs text-red-600 mt-1">{{ form.errors.location }}</p>
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1.5">Description <span class="text-red-500">*</span></label>
          <MarkdownEditor
            v-model="form.description_md"
            placeholder="Describe this event in detail..."
            :min-height="200"
          />
          <p v-if="form.errors.description_md" class="text-xs text-red-600 mt-1">{{ form.errors.description_md }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-gray-100">
          <div>
            <label for="event-image" class="block text-sm font-medium text-gray-700 mb-1.5">Event Image</label>
            <input
              id="event-image"
              type="file"
              accept="image/*"
              @change="handleFileChange"
              class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-gray-300 file:text-xs file:font-medium file:bg-white file:text-gray-700 hover:file:bg-gray-50"
            />
            <p v-if="form.errors.image" class="text-xs text-red-600 mt-1">{{ form.errors.image }}</p>
            <img v-if="previewUrl" :src="previewUrl" alt="Preview" class="mt-3 w-full max-w-xs h-36 object-cover rounded-lg border border-gray-200" />
          </div>

          <div class="space-y-4">
            <div>
              <label for="event-order" class="block text-sm font-medium text-gray-700 mb-1.5">Sort Order</label>
              <input
                id="event-order"
                v-model.number="form.sort_order"
                type="number"
                min="0"
                class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
              />
              <p v-if="form.errors.sort_order" class="text-xs text-red-600 mt-1">{{ form.errors.sort_order }}</p>
            </div>

            <label class="flex items-center gap-2.5 cursor-pointer select-none">
              <input
                id="is_published"
                v-model="form.is_published"
                type="checkbox"
                class="w-4 h-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900"
              />
              <span class="text-sm font-medium text-gray-700">Publish this event on timeline</span>
            </label>
          </div>
        </div>
      </div>

      <div class="px-5 sm:px-6 py-4 bg-gray-50/80 border-t border-gray-200 flex items-center justify-end gap-2.5">
        <Link
          :href="route('dashboard.about.events.index')"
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
          <span>{{ form.processing ? 'Updating...' : 'Update Event' }}</span>
        </button>
      </div>
    </form>
  </div>
</template>
