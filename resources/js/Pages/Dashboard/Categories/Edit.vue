<script setup>
import { useForm, Link, Head } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({ item: Object })

const form = useForm({
  name: props.item?.name || '',
  slug: props.item?.slug || '',
  description: props.item?.description || '',
})

const slugify = (s) =>
  (s || '').toString().normalize('NFKD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '')

const onNameBlur = () => {
  if (!form.slug?.trim() && form.name) {
    form.slug = slugify(form.name)
  }
}

const submit = () => {
  form.put(`/dashboard/categories/${props.item.id}`, { preserveScroll: true })
}
</script>

<template>
  <div class="py-4 sm:py-6 max-w-2xl space-y-6">
    <Head title="Edit Category" />

    <div class="flex items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
          <Link href="/dashboard" class="hover:text-zinc-900">Dashboard</Link>
          <span>/</span>
          <Link href="/dashboard/categories" class="hover:text-zinc-900">Categories</Link>
          <span>/</span>
          <span class="text-zinc-900 font-medium">Edit</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Edit Category</h1>
      </div>
      <Link href="/dashboard/categories" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
        ← Back
      </Link>
    </div>

    <div
      v-if="$page.props.flash?.success"
      class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium"
    >
      {{ $page.props.flash.success }}
    </div>

    <form @submit.prevent="submit" class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-5">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Name *</label>
        <input
          v-model="form.name"
          @blur="onNameBlur"
          required
          class="w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
        />
        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Slug (optional)</label>
        <input
          v-model="form.slug"
          placeholder="auto from name if left blank"
          class="w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
        />
        <p v-if="form.errors.slug" class="text-xs text-red-600 mt-1">{{ form.errors.slug }}</p>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
        <textarea
          v-model="form.description"
          rows="3"
          class="w-full rounded-lg border border-gray-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
        />
        <p v-if="form.errors.description" class="text-xs text-red-600 mt-1">{{ form.errors.description }}</p>
      </div>

      <div class="pt-4 border-t border-gray-100 flex justify-end gap-3">
        <Link href="/dashboard/categories" class="px-4 py-2 rounded-lg border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">
          Cancel
        </Link>
        <button
          type="submit"
          :disabled="form.processing"
          class="px-5 py-2 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium disabled:opacity-50"
        >
          {{ form.processing ? 'Saving…' : 'Save Changes' }}
        </button>
      </div>
    </form>
  </div>
</template>
