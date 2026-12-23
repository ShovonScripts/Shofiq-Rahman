<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '../../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const form = useForm({
  title: '',
  slug: '',
  description: '',
  status: 'published',
})

const submit = () => {
  form.post('/dashboard/series')
}
</script>

<template>
  <Head title="Create Series" />

  <div class="py-4 sm:py-6 max-w-2xl space-y-6">
    <div class="flex items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
          <Link href="/dashboard" class="hover:text-zinc-900">Dashboard</Link>
          <span>/</span>
          <Link href="/dashboard/series" class="hover:text-zinc-900">Series</Link>
          <span>/</span>
          <span class="text-zinc-900 font-medium">Create</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Create Series</h1>
      </div>
      <Link href="/dashboard/series" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
        ← Back
      </Link>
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
        <label class="block text-sm font-medium text-gray-700 mb-1" for="series-slug">Slug (optional)</label>
        <input
          id="series-slug"
          v-model="form.slug"
          type="text"
          placeholder="auto-generated-if-empty"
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
          Create Series
        </button>
      </div>
    </form>
  </div>
</template>
