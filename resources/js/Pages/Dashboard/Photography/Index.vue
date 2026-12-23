<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { onBeforeUnmount, ref } from 'vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  photos: { type: Object, required: true },
  filters: { type: Object, default: () => ({ status: '' }) },
  photographyEnabled: { type: Boolean, default: false },
  publishedCount: { type: Number, default: 0 },
})

const form = useForm({
  title: '',
  caption: '',
  location: '',
  taken_at: '',
  image: null,
  is_featured: false,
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
  form.post(route('dashboard.photography.store'), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      form.reset()
      form.status = 'published'
      clearImage()
    },
  })
}

const toggleSection = () => {
  router.patch(route('dashboard.photography.toggleSection'), {}, { preserveScroll: true })
}

const toggleStatus = (id) => {
  router.patch(route('dashboard.photography.toggle', id), {}, { preserveScroll: true })
}

const toggleFeatured = (id) => {
  router.patch(route('dashboard.photography.featured', id), {}, { preserveScroll: true })
}

const destroyPhoto = (id) => {
  if (!window.confirm('আপনি কি নিশ্চিতভাবে এই ছবিটি মুছে ফেলতে চান?')) return
  router.delete(route('dashboard.photography.destroy', id), { preserveScroll: true })
}

onBeforeUnmount(() => {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
})
</script>

<template>
  <div class="py-4 sm:py-6 max-w-6xl mx-auto space-y-6">
    <Head title="Photography Manager" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">ফটোগ্রাফি (Photography)</h1>
        <p class="text-sm text-gray-600 mt-1">
          আপনার তোলা নির্বাচিত ছবি আপলোড করুন। প্রথম প্রকাশিত ছবি আপলোড করলেই পেজটি <strong>অটো চালু</strong> হবে।
        </p>
      </div>
      <a
        v-if="photographyEnabled && publishedCount > 0"
        href="/photography"
        target="_blank"
        rel="noopener"
        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50"
      >
        পাবলিক গ্যালারি দেখুন
      </a>
    </div>

    <!-- Flash -->
    <div v-if="$page.props.flash?.success" class="bg-green-50 border border-green-200 rounded-xl p-4 text-sm text-green-800 font-medium">
      {{ $page.props.flash.success }}
    </div>
    <div v-if="$page.props.flash?.error" class="bg-red-50 border border-red-200 rounded-xl p-4 text-sm text-red-800 font-medium">
      {{ $page.props.flash.error }}
    </div>

    <!-- Master ON / OFF Control Card -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div class="space-y-1">
        <div class="flex items-center gap-2.5">
          <span class="text-base font-semibold text-gray-900">পাবলিক ফটোগ্রাফি পেজ</span>
          <span
            class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
            :class="photographyEnabled && publishedCount > 0 ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'"
          >
            {{ photographyEnabled && publishedCount > 0 ? 'ON (চালু)' : 'OFF (বন্ধ)' }}
          </span>
        </div>
        <p class="text-xs text-gray-500">
          মোট প্রকাশিত ছবি: <strong>{{ publishedCount }}</strong> টি। ছবি না থাকলে এটি স্বয়ংক্রিয়ভাবে বন্ধ থাকবে এবং ন্যাভ বারে দেখাবে না।
        </p>
      </div>

      <button
        v-if="$page.props.auth?.user?.role === 'admin'"
        type="button"
        @click="toggleSection"
        class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-colors shrink-0"
        :class="photographyEnabled
          ? 'bg-red-50 text-red-700 border border-red-200 hover:bg-red-100'
          : 'bg-zinc-900 text-white hover:bg-black'"
      >
        {{ photographyEnabled ? 'ম্যানুয়ালি বন্ধ করুন (OFF)' : 'ম্যানুয়ালি চালু করুন (ON)' }}
      </button>
    </div>

    <!-- Upload Form -->
    <form
      @submit.prevent="submit"
      class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sm:p-6 space-y-4"
    >
      <h2 class="text-sm font-semibold text-gray-900">নতুন ফটোগ্রাফি আপলোড করুন</h2>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-medium text-gray-700 mb-1">ছবির শিরোনাম *</label>
          <input
            v-model="form.title"
            type="text"
            required
            maxlength="200"
            placeholder="যেমন: বর্ষার বিকেলে বুড়িগঙ্গা"
            class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
          />
          <p v-if="form.errors.title" class="text-xs text-red-600 mt-1">{{ form.errors.title }}</p>
        </div>

        <div>
          <label class="block text-xs font-medium text-gray-700 mb-1">স্থান (Location)</label>
          <input
            v-model="form.location"
            type="text"
            maxlength="160"
            placeholder="যেমন: ঢাকা, বাংলাদেশ"
            class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
          />
        </div>

        <div>
          <label class="block text-xs font-medium text-gray-700 mb-1">ছবি তোলার তারিখ</label>
          <input
            v-model="form.taken_at"
            type="date"
            class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
          />
        </div>

        <div>
          <label class="block text-xs font-medium text-gray-700 mb-1">ছবি ফাইল * (অটো কম্প্রেস WebP, সর্বোচ্চ 10MB)</label>
          <input
            type="file"
            accept="image/*"
            required
            class="w-full text-sm text-gray-600 border border-gray-300 rounded-lg px-2 py-1.5 file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:bg-stone-100 file:text-gray-800 file:font-medium hover:file:bg-stone-200"
            @change="onImageChange"
          />
          <p v-if="form.errors.image" class="text-xs text-red-600 mt-1">{{ form.errors.image }}</p>
        </div>
      </div>

      <div>
        <label class="block text-xs font-medium text-gray-700 mb-1">ক্যাপশন / গল্প</label>
        <textarea
          v-model="form.caption"
          rows="2"
          maxlength="2000"
          placeholder="ছবিটির পেছনের ছোট্ট গল্প বা অনুভূতি লিখুন…"
          class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
        />
      </div>

      <div v-if="previewUrl" class="relative inline-block rounded-xl overflow-hidden border border-gray-200">
        <img :src="previewUrl" alt="Preview" class="max-h-52 object-cover" />
        <button
          type="button"
          class="absolute top-2 right-2 px-2.5 py-1 rounded-md bg-black/75 text-white text-xs"
          @click="clearImage"
        >
          সরান
        </button>
      </div>

      <div class="pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
        <label class="inline-flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
          <input v-model="form.is_featured" type="checkbox" class="rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" />
          ফিচার্ড হিসেবে সবার উপরে রাখুন
        </label>

        <div class="flex items-center gap-2">
          <select
            v-model="form.status"
            class="rounded-lg border border-gray-300 px-3 py-2 text-xs focus:ring-zinc-900 focus:border-zinc-900"
          >
            <option value="published">Published</option>
            <option value="draft">Draft</option>
          </select>
          <button
            type="submit"
            :disabled="form.processing"
            class="px-5 py-2 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium disabled:opacity-50"
          >
            {{ form.processing ? 'আপলোড হচ্ছে…' : 'আপলোড করুন' }}
          </button>
        </div>
      </div>
    </form>

    <!-- Photos Grid -->
    <div v-if="!photos?.data?.length" class="bg-white rounded-2xl border border-gray-200 p-10 text-center text-sm text-gray-500">
      এখনও কোনো ফটোগ্রাফি আপলোড করা হয়নি।
    </div>

    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
      <div
        v-for="p in photos.data"
        :key="p.id"
        class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden flex flex-col"
      >
        <div class="relative aspect-[4/3] bg-stone-100">
          <img :src="p.image_url" :alt="p.title" class="w-full h-full object-cover" loading="lazy" />
          <div class="absolute top-2 left-2 flex gap-1.5">
            <span
              class="px-2 py-0.5 rounded-full text-[11px] font-medium"
              :class="p.status === 'published' ? 'bg-green-600 text-white' : 'bg-amber-500 text-white'"
            >
              {{ p.status === 'published' ? 'Published' : 'Draft' }}
            </span>
            <span v-if="p.is_featured" class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-zinc-900 text-white">
              Featured
            </span>
          </div>
        </div>

        <div class="p-4 flex flex-col flex-1 gap-2">
          <h3 class="font-bold text-gray-900 line-clamp-1">{{ p.title }}</h3>
          <p class="text-xs text-gray-500">
            ❤️ {{ p.likes_count }} · 💬 {{ p.comments_count }}
            <span v-if="p.location"> · {{ p.location }}</span>
          </p>

          <div class="mt-auto pt-3 border-t border-gray-100 flex flex-wrap gap-1.5">
            <button
              type="button"
              class="px-2.5 py-1 rounded-md text-xs border border-gray-200 hover:bg-gray-50"
              @click="toggleFeatured(p.id)"
            >
              {{ p.is_featured ? 'Unfeature' : 'Feature' }}
            </button>
            <button
              type="button"
              class="px-2.5 py-1 rounded-md text-xs border border-gray-200 hover:bg-gray-50"
              @click="toggleStatus(p.id)"
            >
              {{ p.status === 'published' ? 'Draft' : 'Publish' }}
            </button>
            <Link
              :href="route('dashboard.photography.edit', p.id)"
              class="px-2.5 py-1 rounded-md text-xs bg-zinc-900 text-white hover:bg-black"
            >
              Edit
            </Link>
            <button
              type="button"
              class="px-2.5 py-1 rounded-md text-xs text-red-600 border border-red-200 hover:bg-red-50"
              @click="destroyPhoto(p.id)"
            >
              Delete
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
