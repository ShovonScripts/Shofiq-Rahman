<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  series: { type: Object, required: true },
})

const form = useForm({
  title: props.series.title,
  slug: props.series.slug,
  description: props.series.description || '',
  status: props.series.status,
})

const submit = () => {
  form.put(`/dashboard/series/${props.series.id}`)
}
</script>

<template>
  <Head :title="`Edit Series: ${series.title}`" />

  <div class="py-4 sm:py-6 max-w-3xl space-y-6">
    <div class="flex items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
          <Link href="/dashboard" class="hover:text-zinc-900">Dashboard</Link>
          <span>/</span>
          <Link href="/dashboard/series" class="hover:text-zinc-900">Series</Link>
          <span>/</span>
          <span class="text-zinc-900 font-medium">Edit</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Edit Series</h1>
      </div>
      <div class="flex items-center gap-2">
        <a
          v-if="series.status === 'published'"
          :href="`/series/${series.slug}`"
          target="_blank"
          rel="noopener"
          class="px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50"
        >
          View Live
        </a>
        <Link href="/dashboard/series" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
          ← Back
        </Link>
      </div>
    </div>

    <form @submit.prevent="submit" class="bg-white border border-gray-200 rounded-xl p-6 space-y-5">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1" for="series-title">Title</label>
        <input
          id="series-title"
          v-model="form.title"
          type="text"
          required
          class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-zinc-900"
        />
        <p v-if="form.errors.title" class="text-sm text-red-600 mt-1">{{ form.errors.title }}</p>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1" for="series-slug">Slug</label>
        <input
          id="series-slug"
          v-model="form.slug"
          type="text"
          class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-zinc-900"
        />
        <p v-if="form.errors.slug" class="text-sm text-red-600 mt-1">{{ form.errors.slug }}</p>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1" for="series-desc">Description</label>
        <textarea
          id="series-desc"
          v-model="form.description"
          rows="4"
          class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-zinc-900"
        ></textarea>
        <p v-if="form.errors.description" class="text-sm text-red-600 mt-1">{{ form.errors.description }}</p>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1" for="series-status">Status</label>
        <select
          id="series-status"
          v-model="form.status"
          class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-zinc-900"
        >
          <option value="published">Published</option>
          <option value="draft">Draft</option>
        </select>
        <p v-if="form.errors.status" class="text-sm text-red-600 mt-1">{{ form.errors.status }}</p>
      </div>

      <div class="flex justify-end gap-3 pt-2">
        <Link href="/dashboard/series" class="px-4 py-2 rounded-lg border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">
          Cancel
        </Link>
        <button
          type="submit"
          :disabled="form.processing"
          class="px-5 py-2 rounded-lg bg-zinc-900 text-white text-sm font-medium hover:bg-black disabled:opacity-50"
        >
          Save Changes
        </button>
      </div>
    </form>

    <!-- Chapters in this Series -->
    <div class="bg-white border border-gray-200 rounded-xl p-6 space-y-3">
      <h2 class="text-base font-semibold text-gray-900">Chapters in this Series</h2>
      <p v-if="!series.chapters?.length" class="text-sm text-gray-500">
        No posts assigned yet. Edit any post to assign it to this series.
      </p>
      <ul v-else class="divide-y divide-gray-100 text-sm">
        <li v-for="ch in series.chapters" :key="ch.id" class="py-2.5 flex items-center justify-between gap-4">
          <div class="min-w-0">
            <span class="text-xs font-semibold text-gray-500 mr-2">#{{ ch.series_order ?? '—' }}</span>
            <Link :href="`/dashboard/posts/${ch.id}/edit`" class="font-medium text-gray-900 hover:underline">
              {{ ch.title }}
            </Link>
          </div>
          <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-700">{{ ch.status }}</span>
        </li>
      </ul>
    </div>
  </div>
</template>
