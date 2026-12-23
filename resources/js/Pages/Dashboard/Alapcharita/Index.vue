<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { onBeforeUnmount, ref } from 'vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  updates: { type: Object, required: true },
  filters: { type: Object, default: () => ({ status: '' }) },
})

const moodPresets = ['দৈনন্দিন', 'লেখালেখি', 'বইমেলা', 'ভাবনা', 'ভ্রমণ', 'স্মৃতি', 'নতুন বই']

const form = useForm({
  content: '',
  image: null,
  mood: '',
  is_pinned: false,
  status: 'published',
})

const previewUrl = ref(null)

const onImageChange = (e) => {
  const file = e.target.files?.[0] ?? null
  form.image = file
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = file ? URL.createObjectURL(file) : null
}

const clearImage = () => {
  form.image = null
  if (previewUrl.value) {
    URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = null
  }
}

const submit = () => {
  if (form.processing) return
  form.post(route('dashboard.alapcharita.store'), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      form.reset()
      form.status = 'published'
      clearImage()
    },
  })
}

const togglePin = (id) => {
  router.patch(route('dashboard.alapcharita.pin', id), {}, { preserveScroll: true })
}

const toggleStatus = (id) => {
  router.patch(route('dashboard.alapcharita.toggle', id), {}, { preserveScroll: true })
}

const destroyItem = (id) => {
  if (!window.confirm('আপনি কি নিশ্চিতভাবে এই আলাপচারিতা মুছে ফেলতে চান?')) return
  router.delete(route('dashboard.alapcharita.destroy', id), { preserveScroll: true })
}

const filterStatus = (status) => {
  router.get(route('dashboard.alapcharita.index'), status ? { status } : {}, {
    preserveState: true,
    preserveScroll: true,
  })
}

onBeforeUnmount(() => {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
})
</script>

<template>
  <div class="py-4 sm:py-6 max-w-4xl mx-auto">
    <Head title="Alapcharita — Author Feed" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">আলাপচারিতা (Author Feed)</h1>
        <p class="text-sm text-gray-600 mt-1">ফেসবুকের মতো ছোট স্ট্যাটাস, দৈনন্দিন ভাবনা ও ছবি শেয়ার করুন।</p>
      </div>
      <a
        href="/alapcharita"
        target="_blank"
        rel="noopener"
        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
        </svg>
        পাবলিক ফিড দেখুন
      </a>
    </div>

    <!-- Flash -->
    <div
      v-if="$page.props.flash?.success"
      class="mb-5 bg-green-50 border border-green-200 rounded-xl p-4 text-sm text-green-800 font-medium"
    >
      {{ $page.props.flash.success }}
    </div>

    <!-- Quick Composer (Facebook-style) -->
    <form
      @submit.prevent="submit"
      class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 mb-6 space-y-4"
    >
      <div class="flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-900">নতুন স্ট্যাটাস লিখুন</h2>
        <span class="text-xs text-gray-400">{{ form.content.length }}/5000</span>
      </div>

      <textarea
        v-model="form.content"
        rows="4"
        maxlength="5000"
        :disabled="form.processing"
        placeholder="আজ কী ভাবছেন? ছোট কোনো কথা, বইয়ের খবর বা দৈনন্দিন অভিজ্ঞতা লিখুন…"
        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-[15px] leading-relaxed focus:ring-2 focus:ring-zinc-900 focus:border-zinc-900 resize-y"
      />
      <p v-if="form.errors.content" class="text-xs text-red-600">{{ form.errors.content }}</p>

      <!-- Mood presets -->
      <div class="flex flex-wrap items-center gap-1.5">
        <span class="text-xs text-gray-500 mr-1">বিষয় / মুড:</span>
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
        <input
          v-model="form.mood"
          type="text"
          maxlength="60"
          placeholder="কাস্টম…"
          class="ml-1 w-28 rounded-full border border-gray-200 px-2.5 py-1 text-xs focus:ring-zinc-900 focus:border-zinc-900"
        />
      </div>

      <!-- Image preview -->
      <div v-if="previewUrl" class="relative inline-block rounded-xl overflow-hidden border border-gray-200">
        <img :src="previewUrl" alt="Preview" class="max-h-56 object-cover" />
        <button
          type="button"
          @click="clearImage"
          class="absolute top-2 right-2 px-2.5 py-1 rounded-md bg-black/75 text-white text-xs hover:bg-black"
        >
          সরান
        </button>
      </div>
      <p v-if="form.errors.image" class="text-xs text-red-600">{{ form.errors.image }}</p>

      <!-- Actions Bar -->
      <div class="pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
          <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 text-xs font-medium text-gray-800 transition-colors">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            ছবি যোগ করুন
            <input type="file" accept="image/*" class="sr-only" :disabled="form.processing" @change="onImageChange" />
          </label>

          <label class="inline-flex items-center gap-1.5 text-xs text-gray-700 cursor-pointer">
            <input v-model="form.is_pinned" type="checkbox" class="rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" />
            পিন করে উপরে রাখুন
          </label>
        </div>

        <div class="flex items-center gap-2">
          <select
            v-model="form.status"
            class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs focus:ring-zinc-900 focus:border-zinc-900"
          >
            <option value="published">Published</option>
            <option value="draft">Draft</option>
          </select>

          <button
            type="submit"
            :disabled="form.processing"
            class="px-5 py-2 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium transition-colors disabled:opacity-50"
          >
            {{ form.processing ? 'পোস্ট হচ্ছে…' : 'পোস্ট করুন' }}
          </button>
        </div>
      </div>
    </form>

    <!-- Filter Tabs -->
    <div class="flex items-center gap-2 mb-4">
      <button
        type="button"
        class="px-3.5 py-1.5 rounded-full text-xs font-medium transition-colors"
        :class="!filters?.status ? 'bg-zinc-900 text-white' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50'"
        @click="filterStatus('')"
      >
        সব
      </button>
      <button
        type="button"
        class="px-3.5 py-1.5 rounded-full text-xs font-medium transition-colors"
        :class="filters?.status === 'published' ? 'bg-zinc-900 text-white' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50'"
        @click="filterStatus('published')"
      >
        Published
      </button>
      <button
        type="button"
        class="px-3.5 py-1.5 rounded-full text-xs font-medium transition-colors"
        :class="filters?.status === 'draft' ? 'bg-zinc-900 text-white' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50'"
        @click="filterStatus('draft')"
      >
        Draft
      </button>
    </div>

    <!-- Feed List -->
    <div v-if="!updates?.data?.length" class="bg-white rounded-xl border border-gray-200 p-10 text-center text-sm text-gray-500">
      কোনো আলাপচারিতা পাওয়া যায়নি।
    </div>

    <div v-else class="space-y-4">
      <div
        v-for="item in updates.data"
        :key="item.id"
        class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 sm:p-5 space-y-3"
      >
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2 flex-wrap">
            <span
              class="px-2 py-0.5 rounded-full text-[11px] font-medium"
              :class="item.status === 'published' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'"
            >
              {{ item.status === 'published' ? 'Published' : 'Draft' }}
            </span>
            <span v-if="item.is_pinned" class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-zinc-900 text-white">
              Pinned
            </span>
            <span v-if="item.mood" class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-stone-100 text-stone-700">
              {{ item.mood }}
            </span>
            <span class="text-xs text-gray-400">
              {{ item.published_at || item.published_human || 'Draft' }}
            </span>
          </div>

          <div class="flex items-center gap-1.5">
            <button
              type="button"
              class="px-2.5 py-1 rounded-md text-xs border border-gray-200 hover:bg-gray-50 text-gray-700"
              @click="togglePin(item.id)"
            >
              {{ item.is_pinned ? 'Unpin' : 'Pin' }}
            </button>
            <button
              type="button"
              class="px-2.5 py-1 rounded-md text-xs border border-gray-200 hover:bg-gray-50 text-gray-700"
              @click="toggleStatus(item.id)"
            >
              {{ item.status === 'published' ? 'Draft' : 'Publish' }}
            </button>
            <Link
              :href="route('dashboard.alapcharita.edit', item.id)"
              class="px-2.5 py-1 rounded-md text-xs bg-zinc-900 text-white hover:bg-black"
            >
              Edit
            </Link>
            <button
              type="button"
              class="px-2.5 py-1 rounded-md text-xs text-red-600 border border-red-200 hover:bg-red-50"
              @click="destroyItem(item.id)"
            >
              Delete
            </button>
          </div>
        </div>

        <p v-if="item.content" class="text-sm sm:text-[15px] text-gray-800 whitespace-pre-line leading-relaxed">
          {{ item.content }}
        </p>

        <img
          v-if="item.image_url"
          :src="item.image_url"
          alt="Post photo"
          class="rounded-lg max-h-64 object-cover border border-gray-100"
          loading="lazy"
        />
      </div>
    </div>

    <!-- Pagination -->
    <div v-if="updates?.links?.length > 3" class="mt-6 flex justify-center gap-1 flex-wrap">
      <template v-for="(link, i) in updates.links" :key="i">
        <Link
          v-if="link.url"
          :href="link.url"
          class="px-3 py-1.5 rounded-lg text-xs font-medium border"
          :class="link.active ? 'bg-zinc-900 text-white border-zinc-900' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
          v-html="link.label"
        />
      </template>
    </div>
  </div>
</template>
