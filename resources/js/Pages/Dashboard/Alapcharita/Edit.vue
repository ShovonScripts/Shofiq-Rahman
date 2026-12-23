<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { onBeforeUnmount, ref } from 'vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  item: { type: Object, required: true },
})

const moodPresets = ['দৈনন্দিন', 'লেখালেখি', 'বইমেলা', 'ভাবনা', 'ভ্রমণ', 'স্মৃতি', 'নতুন বই']

const form = useForm({
  content: props.item.content || '',
  image: null,
  remove_image: false,
  mood: props.item.mood || '',
  is_pinned: Boolean(props.item.is_pinned),
  status: props.item.status || 'published',
  published_at: props.item.published_at || '',
})

const previewUrl = ref(null)

const onImageChange = (e) => {
  const file = e.target.files?.[0] ?? null
  form.image = file
  if (file) form.remove_image = false
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = file ? URL.createObjectURL(file) : null
}

const clearNewImage = () => {
  form.image = null
  if (previewUrl.value) {
    URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = null
  }
}

const submit = () => {
  if (form.processing) return
  form
    .transform((data) => ({ ...data, _method: 'put' }))
    .post(route('dashboard.alapcharita.update', props.item.id), {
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
    <Head :title="`Edit Alapcharita #${item.id}`" />

    <div class="flex items-center justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">আলাপচারিতা সম্পাদনা</h1>
        <p class="text-sm text-gray-500 mt-0.5">পোস্ট #{{ item.id }}</p>
      </div>
      <Link
        :href="route('dashboard.alapcharita.index')"
        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50"
      >
        ← ফিরে যান
      </Link>
    </div>

    <form
      @submit.prevent="submit"
      class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sm:p-6 space-y-5"
    >
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">স্ট্যাটাস লেখা</label>
        <textarea
          v-model="form.content"
          rows="5"
          maxlength="5000"
          :disabled="form.processing"
          class="w-full rounded-xl border border-gray-300 px-4 py-3 text-[15px] leading-relaxed focus:ring-2 focus:ring-zinc-900 focus:border-zinc-900"
        />
        <p v-if="form.errors.content" class="text-xs text-red-600 mt-1">{{ form.errors.content }}</p>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">বিষয় / মুড</label>
        <div class="flex flex-wrap items-center gap-1.5 mb-2">
          <button
            v-for="m in moodPresets"
            :key="m"
            type="button"
            class="px-2.5 py-1 rounded-full text-xs border transition-colors"
            :class="form.mood === m ? 'bg-zinc-900 text-white border-zinc-900' : 'bg-white text-gray-600 border-gray-200 hover:border-zinc-400'"
            @click="form.mood = form.mood === m ? '' : m"
          >
            {{ m }}
          </button>
        </div>
        <input
          v-model="form.mood"
          type="text"
          maxlength="60"
          placeholder="কাস্টম মুড / লেবেল"
          class="w-full sm:w-64 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
        />
      </div>

      <!-- Image -->
      <div class="space-y-3">
        <label class="block text-sm font-medium text-gray-700">ছবি</label>

        <div v-if="previewUrl" class="relative inline-block rounded-xl overflow-hidden border border-gray-200">
          <img :src="previewUrl" alt="New preview" class="max-h-60 object-cover" />
          <button
            type="button"
            class="absolute top-2 right-2 px-2.5 py-1 rounded-md bg-black/75 text-white text-xs"
            @click="clearNewImage"
          >
            বাতিল
          </button>
        </div>

        <div v-else-if="item.image_url && !form.remove_image" class="relative inline-block rounded-xl overflow-hidden border border-gray-200">
          <img :src="item.image_url" alt="Current image" class="max-h-60 object-cover" />
          <button
            type="button"
            class="absolute top-2 right-2 px-2.5 py-1 rounded-md bg-red-600 text-white text-xs hover:bg-red-700"
            @click="form.remove_image = true; form.image = null"
          >
            ছবি মুছুন
          </button>
        </div>

        <p v-else-if="form.remove_image" class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
          সেভ করলে বর্তমান ছবিটি মুছে যাবে।
          <button type="button" class="underline font-medium ml-1" @click="form.remove_image = false">Undo</button>
        </p>

        <div>
          <input
            type="file"
            accept="image/*"
            class="block text-sm text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-stone-100 file:text-gray-800 file:font-medium hover:file:bg-stone-200"
            @change="onImageChange"
          />
          <p v-if="form.errors.image" class="text-xs text-red-600 mt-1">{{ form.errors.image }}</p>
        </div>
      </div>

      <!-- Status, Date & Pin -->
      <div class="grid sm:grid-cols-2 gap-4 pt-2 border-t border-gray-100">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
          <select
            v-model="form.status"
            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
          >
            <option value="published">Published</option>
            <option value="draft">Draft</option>
          </select>
        </div>

        <div v-if="form.status === 'published'">
          <label class="block text-sm font-medium text-gray-700 mb-1">প্রকাশের তারিখ ও সময়</label>
          <input
            v-model="form.published_at"
            type="datetime-local"
            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
          />
        </div>
      </div>

      <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
        <input v-model="form.is_pinned" type="checkbox" class="rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" />
        ফিডের সবার উপরে পিন করে রাখুন
      </label>

      <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
        <Link
          :href="route('dashboard.alapcharita.index')"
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
