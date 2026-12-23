<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { onBeforeUnmount, ref } from 'vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  photo: { type: Object, required: true },
})

const form = useForm({
  title: props.photo.title || '',
  caption: props.photo.caption || '',
  location: props.photo.location || '',
  taken_at: props.photo.taken_at || '',
  image: null,
  is_featured: Boolean(props.photo.is_featured),
  status: props.photo.status || 'published',
})

const previewUrl = ref(null)

const onImageChange = (e) => {
  const file = e.target.files?.[0] ?? null
  form.image = file
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = file ? URL.createObjectURL(file) : null
}

const submit = () => {
  if (form.processing) return
  form
    .transform((data) => ({ ...data, _method: 'put' }))
    .post(route('dashboard.photography.update', props.photo.id), {
      forceFormData: true,
      preserveScroll: true,
    })
}

onBeforeUnmount(() => {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
})
</script>

<template>
  <div class="py-4 sm:py-6 max-w-3xl mx-auto">
    <Head :title="`Edit Photo: ${photo.title}`" />

    <div class="flex items-center justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">ফটোগ্রাফি সম্পাদনা</h1>
        <p class="text-sm text-gray-500 mt-0.5">ছবি #{{ photo.id }}</p>
      </div>
      <Link
        :href="route('dashboard.photography.index')"
        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50"
      >
        ← ফিরে যান
      </Link>
    </div>

    <form
      @submit.prevent="submit"
      class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sm:p-6 space-y-5"
    >
      <div class="rounded-xl overflow-hidden border border-gray-200 bg-stone-100">
        <img :src="previewUrl || photo.image_url" :alt="form.title" class="w-full max-h-80 object-contain" />
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">নতুন ছবি (ঐচ্ছিক)</label>
        <input
          type="file"
          accept="image/*"
          class="text-sm text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-stone-100 file:text-gray-800 file:font-medium hover:file:bg-stone-200"
          @change="onImageChange"
        />
        <p v-if="form.errors.image" class="text-xs text-red-600 mt-1">{{ form.errors.image }}</p>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">শিরোনাম *</label>
        <input
          v-model="form.title"
          type="text"
          required
          maxlength="200"
          class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
        />
        <p v-if="form.errors.title" class="text-xs text-red-600 mt-1">{{ form.errors.title }}</p>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">ক্যাপশন</label>
        <textarea
          v-model="form.caption"
          rows="3"
          maxlength="2000"
          class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
        />
      </div>

      <div class="grid sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">স্থান</label>
          <input
            v-model="form.location"
            type="text"
            maxlength="160"
            class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">তারিখ</label>
          <input
            v-model="form.taken_at"
            type="date"
            class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
          />
        </div>
      </div>

      <div class="grid sm:grid-cols-2 gap-4 items-center">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
          <select
            v-model="form.status"
            class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
          >
            <option value="published">Published</option>
            <option value="draft">Draft</option>
          </select>
        </div>
        <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer pt-5">
          <input v-model="form.is_featured" type="checkbox" class="rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" />
          ফিচার্ড হিসেবে উপরে রাখুন
        </label>
      </div>

      <div class="pt-4 border-t border-gray-100 flex justify-end gap-3">
        <Link
          :href="route('dashboard.photography.index')"
          class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50"
        >
          বাতিল
        </Link>
        <button
          type="submit"
          :disabled="form.processing"
          class="px-6 py-2 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium disabled:opacity-50"
        >
          {{ form.processing ? 'সেভ হচ্ছে…' : 'আপডেট করুন' }}
        </button>
      </div>
    </form>
  </div>
</template>
