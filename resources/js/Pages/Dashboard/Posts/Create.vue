<script setup>
import AdminLayout from '../../../Layouts/AdminLayout.vue'
import MarkdownEditor from '../../../Components/MarkdownEditor.vue'
import { useForm, Link, Head } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, ref } from 'vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  allGenres: { type: Array, default: () => [] },
  allCategories: { type: Array, default: () => [] },
  allSeries: { type: Array, default: () => [] },
})

const form = useForm({
  title: '',
  body: '',
  cover: null,
  meta_title: '',
  meta_description: '',
  genre_ids: [],
  category_ids: [],
  series_id: null,
  series_order: null,
})

const previewUrl = ref(null)
const isDraggingCover = ref(false)
const categorySearch = ref('')
const genreSearch = ref('')
const showSeo = ref(false)

const filteredCategories = computed(() => {
  const q = categorySearch.value.trim().toLowerCase()
  return q ? props.allCategories.filter((c) => c.name.toLowerCase().includes(q)) : props.allCategories
})

const filteredGenres = computed(() => {
  const q = genreSearch.value.trim().toLowerCase()
  return q ? props.allGenres.filter((g) => g.name.toLowerCase().includes(q)) : props.allGenres
})

const toggleId = (arr, id) => {
  const idx = arr.indexOf(id)
  if (idx === -1) arr.push(id)
  else arr.splice(idx, 1)
}

const seoPreviewTitle = computed(() => form.meta_title?.trim() || form.title?.trim() || 'পোস্টের শিরোনাম')
const seoPreviewDesc = computed(() => {
  if (form.meta_description?.trim()) return form.meta_description.trim()
  const plain = (form.body || '').replace(/[#>*_`~\[\]()\-!]/g, ' ').replace(/\s+/g, ' ').trim()
  return plain ? plain.slice(0, 155) : 'এখানে Google সার্চ রেজাল্টে আপনার লেখার সংক্ষিপ্ত বিবরণ দেখা যাবে।'
})

const applyCoverFile = (file) => {
  if (!file || !file.type.startsWith('image/')) return
  form.cover = file
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = URL.createObjectURL(file)
}

const onCoverChange = (e) => {
  applyCoverFile(e.target.files?.[0] ?? null)
}

const onCoverDrop = (e) => {
  isDraggingCover.value = false
  applyCoverFile(e.dataTransfer?.files?.[0] ?? null)
}

const clearCover = () => {
  form.cover = null
  if (previewUrl.value) {
    URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = null
  }
}

const submit = () => {
  if (form.processing) return

  form.post('/dashboard/posts', {
    forceFormData: true,
    onSuccess: () => {
      form.reset()
      clearCover()
    },
  })
}

onBeforeUnmount(() => {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
})
</script>

<template>
  <div class="py-4 sm:py-6">
    <Head title="Create New Post" />

    <!-- Sticky Editorial Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
      <div>
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
          <Link href="/dashboard/posts" class="hover:text-zinc-900">Posts</Link>
          <span>/</span>
          <span class="text-zinc-900 font-medium">Create</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">নতুন লেখা তৈরি করুন</h1>
      </div>

      <div class="flex items-center gap-2.5">
        <Link
          href="/dashboard/posts"
          class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
          :class="{ 'opacity-50 pointer-events-none': form.processing }"
        >
          Cancel
        </Link>
        <button
          type="button"
          :disabled="form.processing"
          @click="submit"
          class="inline-flex items-center px-5 py-2 bg-zinc-900 text-white text-sm font-medium rounded-lg hover:bg-black focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 transition-colors disabled:opacity-50 disabled:cursor-not-allowed shadow-sm"
        >
          <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
          </svg>
          {{ form.processing ? 'Saving…' : 'Save as Draft' }}
        </button>
      </div>
    </div>

    <!-- Flash Message -->
    <div
      v-if="$page.props.flash?.success"
      class="mb-5 bg-green-50 border border-green-200 rounded-xl p-4 flex items-center gap-3"
    >
      <svg class="w-5 h-5 text-green-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
      </svg>
      <span class="text-green-800 text-sm font-medium">{{ $page.props.flash.success }}</span>
    </div>

    <!-- Validation Errors -->
    <div
      v-if="Object.keys(form.errors).length"
      class="mb-5 bg-red-50 border border-red-200 rounded-xl p-4"
    >
      <p class="text-sm font-semibold text-red-800 mb-1.5">ফর্মে কিছু সমস্যা আছে:</p>
      <ul class="list-disc list-inside space-y-0.5 text-sm text-red-700">
        <li v-for="(msg, key) in form.errors" :key="key">{{ msg }}</li>
      </ul>
    </div>

    <!-- 2-Column Editorial Studio -->
    <form @submit.prevent="submit" novalidate class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Main Writing Column -->
      <div class="lg:col-span-8 space-y-5">
        <!-- Title Card -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
          <div class="flex items-center justify-between mb-2">
            <label for="title" class="text-xs font-semibold uppercase tracking-wider text-gray-500">
              শিরোনাম (Title) *
            </label>
            <span class="text-xs" :class="form.title.length > 230 ? 'text-amber-600' : 'text-gray-400'">
              {{ form.title.length }}/255
            </span>
          </div>
          <input
            id="title"
            v-model="form.title"
            type="text"
            required
            maxlength="255"
            :disabled="form.processing"
            placeholder="আপনার লেখার শিরোনাম লিখুন…"
            class="w-full border-0 p-0 text-2xl sm:text-3xl font-bold text-gray-900 placeholder:text-gray-300 focus:ring-0 focus:outline-none font-serif"
          />
          <p v-if="form.errors.title" class="text-red-600 text-xs mt-2">{{ form.errors.title }}</p>
        </div>

        <!-- Custom Markdown Editor -->
        <div>
          <label for="body" class="sr-only">লেখার মূল অংশ (Body) *</label>
          <MarkdownEditor
            id="body"
            v-model="form.body"
            :disabled="form.processing"
            :has-error="!!form.errors.body"
            min-height="460px"
            placeholder="এখানে আপনার গল্প, প্রবন্ধ বা কবিতা লিখুন…"
          />
          <p v-if="form.errors.body" class="text-red-600 text-xs mt-1.5">{{ form.errors.body }}</p>
        </div>

        <!-- Collapsible SEO Card with Google Preview -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
          <button
            type="button"
            class="w-full flex items-center justify-between px-5 py-4 text-left hover:bg-gray-50/80 transition-colors"
            @click="showSeo = !showSeo"
          >
            <div>
              <h2 class="text-sm font-semibold text-gray-900">SEO সেটিংস ও সার্চ প্রিভিউ</h2>
              <p class="text-xs text-gray-500 mt-0.5">ঐচ্ছিক — Google সার্চে লেখাটি কেমন দেখাবে</p>
            </div>
            <svg
              class="w-4 h-4 text-gray-500 transition-transform"
              :class="showSeo ? 'rotate-180' : ''"
              fill="none" stroke="currentColor" viewBox="0 0 24 24"
            >
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
          </button>

          <div v-show="showSeo" class="px-5 pb-5 pt-1 border-t border-gray-100 space-y-4">
            <!-- Live Search Preview -->
            <div class="rounded-lg bg-stone-50 border border-stone-200 p-4">
              <p class="text-[11px] uppercase tracking-wider text-gray-400 mb-2">Google Preview</p>
              <p class="text-base font-medium text-blue-700 leading-snug truncate">{{ seoPreviewTitle }}</p>
              <p class="text-xs text-green-700 mt-0.5">/lekha/your-post-slug</p>
              <p class="text-xs text-gray-600 mt-1 line-clamp-2">{{ seoPreviewDesc }}</p>
            </div>

            <div>
              <div class="flex justify-between mb-1">
                <label for="meta_title" class="text-xs font-medium text-gray-700">Meta Title</label>
                <span class="text-xs" :class="form.meta_title.length > 70 ? 'text-red-600' : 'text-gray-400'">
                  {{ form.meta_title.length }}/70
                </span>
              </div>
              <input
                id="meta_title"
                v-model="form.meta_title"
                type="text"
                maxlength="70"
                :disabled="form.processing"
                placeholder="সার্চ ইঞ্জিনের জন্য শিরোনাম"
                class="w-full border border-gray-300 rounded-lg px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
              />
              <p v-if="form.errors.meta_title" class="text-red-600 text-xs mt-1">{{ form.errors.meta_title }}</p>
            </div>

            <div>
              <div class="flex justify-between mb-1">
                <label for="meta_description" class="text-xs font-medium text-gray-700">Meta Description</label>
                <span class="text-xs" :class="form.meta_description.length > 160 ? 'text-red-600' : 'text-gray-400'">
                  {{ form.meta_description.length }}/160
                </span>
              </div>
              <textarea
                id="meta_description"
                v-model="form.meta_description"
                rows="3"
                maxlength="160"
                :disabled="form.processing"
                placeholder="সংক্ষিপ্ত বিবরণ (১৬০ অক্ষরের মধ্যে)"
                class="w-full border border-gray-300 rounded-lg px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
              />
              <p v-if="form.errors.meta_description" class="text-red-600 text-xs mt-1">{{ form.errors.meta_description }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Sticky Right Sidebar -->
      <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
        <!-- Publish Box -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-900">প্রকাশনা</h2>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
              Draft
            </span>
          </div>
          <p class="text-xs text-gray-500 leading-relaxed">
            নতুন লেখা প্রথমে <strong>Draft</strong> হিসেবে সেভ হবে। সেভ করার পর Edit পেজ থেকে যেকোনো সময় <strong>Published</strong> বা <strong>Scheduled</strong> করতে পারবেন।
          </p>
          <button
            type="submit"
            :disabled="form.processing"
            class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-zinc-900 text-white text-sm font-medium rounded-lg hover:bg-black transition-colors disabled:opacity-50"
          >
            {{ form.processing ? 'Saving…' : 'Save as Draft' }}
          </button>
        </div>

        <!-- Series Box -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
          <h2 class="text-sm font-semibold text-gray-900">ধারাবাহিক (Series)</h2>
          <div class="grid grid-cols-3 gap-2.5">
            <div class="col-span-2">
              <label for="series_id" class="block text-xs text-gray-500 mb-1">সিরিজ নির্বাচন করুন</label>
              <select
                id="series_id"
                v-model="form.series_id"
                :disabled="form.processing"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
              >
                <option :value="null">— নেই —</option>
                <option v-for="s in props.allSeries" :key="s.id" :value="s.id">
                  {{ s.title }}
                </option>
              </select>
            </div>
            <div>
              <label for="series_order" class="block text-xs text-gray-500 mb-1">পর্ব #</label>
              <input
                id="series_order"
                v-model="form.series_order"
                type="number"
                min="1"
                placeholder="1"
                :disabled="form.processing || !form.series_id"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900 disabled:bg-gray-100"
              />
            </div>
          </div>
          <p v-if="form.errors.series_id" class="text-red-600 text-xs">{{ form.errors.series_id }}</p>
          <p v-if="form.errors.series_order" class="text-red-600 text-xs">{{ form.errors.series_order }}</p>
        </div>

        <!-- Categories Chips -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
          <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-900">ক্যাটাগরি</h2>
            <span class="text-xs text-gray-500">{{ form.category_ids.length }} নির্বাচিত</span>
          </div>
          <input
            v-if="props.allCategories.length > 6"
            v-model="categorySearch"
            type="search"
            placeholder="ক্যাটাগরি খুঁজুন…"
            class="w-full border border-gray-200 rounded-lg px-3 py-1.5 text-xs focus:ring-zinc-900 focus:border-zinc-900"
          />
          <div class="flex flex-wrap gap-1.5 max-h-48 overflow-y-auto">
            <button
              v-for="c in filteredCategories"
              :key="c.id"
              type="button"
              :disabled="form.processing"
              class="px-2.5 py-1 rounded-full text-xs font-medium border transition-colors"
              :class="form.category_ids.includes(c.id)
                ? 'bg-zinc-900 text-white border-zinc-900'
                : 'bg-white text-gray-700 border-gray-200 hover:border-zinc-400'"
              @click="toggleId(form.category_ids, c.id)"
            >
              {{ c.name }}
            </button>
          </div>
          <p v-if="form.errors.category_ids" class="text-red-600 text-xs">{{ form.errors.category_ids }}</p>
        </div>

        <!-- Genres Chips -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
          <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-900">জেনার (Genre)</h2>
            <span class="text-xs text-gray-500">{{ form.genre_ids.length }} নির্বাচিত</span>
          </div>
          <input
            v-if="props.allGenres.length > 6"
            v-model="genreSearch"
            type="search"
            placeholder="জেনার খুঁজুন…"
            class="w-full border border-gray-200 rounded-lg px-3 py-1.5 text-xs focus:ring-zinc-900 focus:border-zinc-900"
          />
          <div class="flex flex-wrap gap-1.5 max-h-48 overflow-y-auto">
            <button
              v-for="g in filteredGenres"
              :key="g.id"
              type="button"
              :disabled="form.processing"
              class="px-2.5 py-1 rounded-full text-xs font-medium border transition-colors"
              :class="form.genre_ids.includes(g.id)
                ? 'bg-zinc-900 text-white border-zinc-900'
                : 'bg-white text-gray-700 border-gray-200 hover:border-zinc-400'"
              @click="toggleId(form.genre_ids, g.id)"
            >
              {{ g.name }}
            </button>
          </div>
          <p v-if="form.errors.genre_ids" class="text-red-600 text-xs">{{ form.errors.genre_ids }}</p>
        </div>

        <!-- Cover Image Dropzone -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
          <h2 class="text-sm font-semibold text-gray-900">কভার ছবি</h2>

          <div
            v-if="previewUrl"
            class="relative rounded-lg overflow-hidden border border-gray-200 bg-gray-50"
          >
            <img :src="previewUrl" alt="Cover preview" class="w-full h-44 object-cover" />
            <button
              type="button"
              @click="clearCover"
              class="absolute top-2 right-2 px-2.5 py-1 rounded-md bg-black/75 text-white text-xs hover:bg-black"
            >
              সরান
            </button>
          </div>

          <label
            for="cover"
            class="block cursor-pointer rounded-xl border-2 border-dashed p-5 text-center transition-colors"
            :class="isDraggingCover ? 'border-zinc-900 bg-zinc-50' : 'border-gray-300 hover:border-zinc-500'"
            @dragover.prevent="isDraggingCover = true"
            @dragleave.prevent="isDraggingCover = false"
            @drop.prevent="onCoverDrop"
          >
            <svg class="w-8 h-8 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <p class="text-xs font-medium text-gray-700">
              {{ previewUrl ? 'অন্য ছবি আপলোড করুন' : 'ছবি ড্র্যাগ করে ছাড়ুন বা ক্লিক করুন' }}
            </p>
            <p class="text-[11px] text-gray-400 mt-1">JPG, PNG, WebP (সর্বোচ্চ 2MB)</p>
            <input
              id="cover"
              type="file"
              accept="image/*"
              class="sr-only"
              :disabled="form.processing"
              @change="onCoverChange"
            />
          </label>
          <p v-if="form.errors.cover" class="text-red-600 text-xs">{{ form.errors.cover }}</p>
        </div>
      </aside>
    </form>
  </div>
</template>
