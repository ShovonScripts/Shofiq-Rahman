<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { useForm, Link, Head, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import MarkdownEditor from '@/Components/MarkdownEditor.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  book: { type: Object, required: true },
  genres: { type: Array, default: () => [] },
  categories: { type: Array, default: () => [] },
})

const storePresets = [
  { label: 'রকমারি' },
  { label: 'PBS' },
  { label: 'বইশালা' },
  { label: 'Mamun Books' },
  { label: 'Amazon' },
]

const previewUrl = ref(null)
const isDraggingCover = ref(false)
const categorySearch = ref('')
const genreSearch = ref('')

const initialGenreIds = Array.isArray(props.book.genre_ids)
  ? [...props.book.genre_ids]
  : (() => {
      const names = (props.book.genres || '').toString().split(/[,\uFF0C\u060C;|]+/u).map((s) => s.trim()).filter(Boolean)
      return props.genres.filter((g) => names.some((n) => n.toLowerCase() === g.name.toLowerCase())).map((g) => g.id)
    })()

const initialCategoryIds = Array.isArray(props.book.category_ids)
  ? [...props.book.category_ids]
  : (() => {
      const names = (props.book.categories || '').toString().split(/[,\uFF0C\u060C;|]+/u).map((s) => s.trim()).filter(Boolean)
      return props.categories.filter((c) => names.some((n) => n.toLowerCase() === c.name.toLowerCase())).map((c) => c.id)
    })()

const initialLinks = Array.isArray(props.book.links)
  ? props.book.links.map((l) => ({
      id: l.id,
      label: (l.label ?? '').toString(),
      url: (l.url ?? '').toString(),
      is_primary: !!l.is_primary,
      sort_order: Number.isFinite(l.sort_order) ? l.sort_order : 0,
      click_count: Number.isFinite(l.click_count) ? l.click_count : 0,
    }))
  : []

const form = useForm({
  title: props.book.title ?? '',
  subtitle: props.book.subtitle ?? '',
  description: props.book.description ?? '',
  status: props.book.status ?? 'draft',
  published_at: props.book.published_at ?? null,
  cover: null,
  remove_cover: false,
  isbn: props.book.isbn ?? '',
  language: props.book.language ?? 'bn',
  pages: props.book.pages ?? '',
  release_date: props.book.release_date ?? '',
  genres: initialGenreIds,
  categories: initialCategoryIds,
  links: initialLinks,
})

const filteredCategories = computed(() => {
  const q = categorySearch.value.trim().toLowerCase()
  return q ? props.categories.filter((c) => c.name.toLowerCase().includes(q)) : props.categories
})

const filteredGenres = computed(() => {
  const q = genreSearch.value.trim().toLowerCase()
  return q ? props.genres.filter((g) => g.name.toLowerCase().includes(q)) : props.genres
})

const toggleId = (arr, id) => {
  const idx = arr.indexOf(id)
  if (idx === -1) arr.push(id)
  else arr.splice(idx, 1)
}

const applyCoverFile = (file) => {
  if (!file || !file.type.startsWith('image/')) return
  form.cover = file
  form.remove_cover = false
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = URL.createObjectURL(file)
}

const onCoverChange = (e) => applyCoverFile(e.target.files?.[0] ?? null)

const onCoverDrop = (e) => {
  isDraggingCover.value = false
  applyCoverFile(e.dataTransfer?.files?.[0] ?? null)
}

const clearNewCover = () => {
  form.cover = null
  if (previewUrl.value) {
    URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = null
  }
}

const addLink = (presetLabel = '') => {
  form.links.push({
    label: presetLabel,
    url: '',
    is_primary: form.links.length === 0,
    sort_order: form.links.length,
    click_count: 0,
  })
}

const removeLink = (i) => form.links.splice(i, 1)

const submit = () => {
  const trimmedTitle = (form.title || '').trim()
  if (!trimmedTitle) {
    form.setError('title', 'The title field is required.')
    return
  }
  form
    .transform((data) => {
      const toCsv = (ids, opts) =>
        (ids || []).map((id) => opts.find((o) => o.id === id)?.name).filter(Boolean).join(', ')
      const cleanLinks = (data.links || []).map((l, idx) => ({
        id: l.id ?? null,
        label: (l.label || '').trim() || 'Buy',
        url: (l.url || '').trim(),
        is_primary: !!l.is_primary,
        sort_order: Number.isFinite(l.sort_order) ? l.sort_order : idx,
      }))
      return {
        ...data,
        title: trimmedTitle,
        genres: toCsv(data.genres, props.genres),
        categories: toCsv(data.categories, props.categories),
        links: cleanLinks.length ? cleanLinks : null,
        _method: 'put',
      }
    })
    .post(`/dashboard/books/${props.book.id}`, {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => router.visit(`/dashboard/books/${props.book.id}/edit`, { replace: true, preserveScroll: true }),
    })
}

onBeforeUnmount(() => {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
})
</script>

<template>
  <div class="py-4 sm:py-6">
    <Head :title="`Edit: ${props.book.title || 'Book'}`" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
      <div>
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
          <Link href="/dashboard/books" class="hover:text-zinc-900">Books</Link>
          <span>/</span>
          <span class="text-zinc-900 font-medium">#{{ props.book.id }}</span>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap">
          <h1 class="text-2xl font-bold text-gray-900 tracking-tight">বই সম্পাদনা করুন</h1>
          <span
            class="px-2.5 py-0.5 rounded-full text-xs font-medium"
            :class="form.status === 'published' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'"
          >
            {{ form.status === 'published' ? 'Published' : 'Draft' }}
          </span>
        </div>
      </div>

      <div class="flex items-center gap-2.5 flex-wrap">
        <a
          v-if="props.book.slug && props.book.status === 'published'"
          :href="`/books/${props.book.slug}`"
          target="_blank"
          rel="noopener"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
          </svg>
          লাইভ দেখুন
        </a>
        <Link
          href="/dashboard/books"
          class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
        >
          Back
        </Link>
        <button
          type="button"
          :disabled="form.processing"
          @click="submit"
          class="inline-flex items-center px-5 py-2 bg-zinc-900 text-white text-sm font-medium rounded-lg hover:bg-black transition-colors disabled:opacity-50 shadow-sm"
        >
          {{ form.processing ? 'Saving…' : 'Save Changes' }}
        </button>
      </div>
    </div>

    <!-- Flash -->
    <div v-if="$page.props.flash?.success" class="mb-5 bg-green-50 border border-green-200 rounded-xl p-4 text-sm text-green-800 font-medium">
      {{ $page.props.flash.success }}
    </div>

    <!-- Validation Summary -->
    <div v-if="Object.keys(form.errors).length" class="mb-5 bg-red-50 border border-red-200 rounded-xl p-4">
      <p class="text-sm font-semibold text-red-800 mb-1">ফর্মে কিছু সমস্যা আছে:</p>
      <ul class="list-disc list-inside text-sm text-red-700 space-y-0.5">
        <li v-for="(msg, key) in form.errors" :key="key">{{ msg }}</li>
      </ul>
    </div>

    <!-- 2-Column Book Studio -->
    <form @submit.prevent="submit" novalidate class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Main Column -->
      <div class="lg:col-span-8 space-y-5">
        <!-- Title & Subtitle -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
          <div>
            <label for="title" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">
              বইয়ের নাম (Title) *
            </label>
            <input
              id="title"
              v-model="form.title"
              type="text"
              required
              placeholder="বইয়ের নাম"
              class="w-full border-0 p-0 text-2xl sm:text-3xl font-bold text-gray-900 placeholder:text-gray-300 focus:ring-0 focus:outline-none font-serif"
            />
            <p v-if="form.errors.title" class="text-xs text-red-600 mt-1">{{ form.errors.title }}</p>
          </div>

          <div class="pt-3 border-t border-gray-100">
            <label for="subtitle" class="block text-xs text-gray-500 mb-1">সাবটাইটেল / ধরন (ঐচ্ছিক)</label>
            <input
              id="subtitle"
              v-model="form.subtitle"
              type="text"
              placeholder="যেমন: শিশুতোষ গল্পের বই বা কাব্যগ্রন্থ"
              class="w-full border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
            />
            <p v-if="form.errors.subtitle" class="text-xs text-red-600 mt-1">{{ form.errors.subtitle }}</p>
          </div>
        </div>

        <!-- Custom Markdown Description Editor -->
        <div>
          <label for="description" class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">
            বইয়ের বিবরণ (Description)
          </label>
          <MarkdownEditor
            id="description"
            v-model="form.description"
            :disabled="form.processing"
            :has-error="!!form.errors.description"
            min-height="320px"
            placeholder="বই সম্পর্কে বিস্তারিত লিখুন—প্রকাশক, সংস্করণ, বিষয়বস্তু ইত্যাদি…"
          />
          <p v-if="form.errors.description" class="text-xs text-red-600 mt-1">{{ form.errors.description }}</p>
        </div>

        <!-- Book Metadata Card -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
          <h2 class="text-sm font-semibold text-gray-900">বইয়ের তথ্য (Metadata)</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
              <label for="isbn" class="block text-xs text-gray-500 mb-1">ISBN</label>
              <input
                id="isbn"
                v-model="form.isbn"
                type="text"
                placeholder="978984..."
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
              />
              <p v-if="form.errors.isbn" class="text-xs text-red-600 mt-1">{{ form.errors.isbn }}</p>
            </div>

            <div>
              <label for="language" class="block text-xs text-gray-500 mb-1">ভাষা (Language)</label>
              <select
                id="language"
                v-model="form.language"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
              >
                <option value="bn">বাংলা (bn)</option>
                <option value="en">English (en)</option>
              </select>
              <p v-if="form.errors.language" class="text-xs text-red-600 mt-1">{{ form.errors.language }}</p>
            </div>

            <div>
              <label for="pages" class="block text-xs text-gray-500 mb-1">পৃষ্ঠা সংখ্যা (Pages)</label>
              <input
                id="pages"
                v-model.number="form.pages"
                type="number"
                min="1"
                placeholder="যেমন: 120"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
              />
              <p v-if="form.errors.pages" class="text-xs text-red-600 mt-1">{{ form.errors.pages }}</p>
            </div>

            <div>
              <label for="release_date" class="block text-xs text-gray-500 mb-1">প্রকাশের তারিখ</label>
              <input
                id="release_date"
                v-model="form.release_date"
                type="date"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
              />
              <p v-if="form.errors.release_date" class="text-xs text-red-600 mt-1">{{ form.errors.release_date }}</p>
            </div>
          </div>
        </div>

        <!-- Purchase Links Studio -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
              <h2 class="text-sm font-semibold text-gray-900">কোথায় পাওয়া যাবে (Purchase Links)</h2>
              <p class="text-xs text-gray-500 mt-0.5">এক ক্লিকে রকমারি, PBS, বইশালা বা কাস্টম লিংক যোগ করুন</p>
            </div>
            <button
              type="button"
              @click="addLink('')"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-900 text-white text-xs font-medium hover:bg-black shrink-0"
            >
              + কাস্টম লিংক
            </button>
          </div>

          <!-- Quick Retailer Presets -->
          <div class="flex flex-wrap gap-1.5">
            <button
              v-for="preset in storePresets"
              :key="preset.label"
              type="button"
              @click="addLink(preset.label)"
              class="px-2.5 py-1 rounded-full text-xs font-medium bg-stone-100 hover:bg-stone-200 text-gray-800 border border-stone-200 transition-colors"
            >
              + {{ preset.label }}
            </button>
          </div>

          <div v-if="form.links.length" class="space-y-3">
            <div
              v-for="(link, index) in form.links"
              :key="link.id ?? `new-${index}`"
              class="rounded-xl border border-gray-200 bg-gray-50/60 p-3.5 grid grid-cols-1 md:grid-cols-12 gap-3 items-end"
            >
              <div class="md:col-span-3">
                <div class="flex items-center justify-between mb-1">
                  <label class="text-[11px] font-medium text-gray-500">দোকান / লেবেল</label>
                  <span v-if="link.click_count > 0" class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded">
                    {{ link.click_count }} ক্লিক
                  </span>
                </div>
                <input
                  v-model="link.label"
                  type="text"
                  placeholder="রকমারি (৳150)"
                  class="w-full border border-gray-300 bg-white rounded-lg px-3 py-1.5 text-sm focus:ring-zinc-900 focus:border-zinc-900"
                />
              </div>

              <div class="md:col-span-5">
                <label class="block text-[11px] font-medium text-gray-500 mb-1">লিংক (URL)</label>
                <input
                  v-model="link.url"
                  type="url"
                  placeholder="https://..."
                  class="w-full border border-gray-300 bg-white rounded-lg px-3 py-1.5 text-sm focus:ring-zinc-900 focus:border-zinc-900"
                />
                <p v-if="form.errors[`links.${index}.url`]" class="text-xs text-red-600 mt-1">{{ form.errors[`links.${index}.url`] }}</p>
              </div>

              <div class="md:col-span-1">
                <label class="block text-[11px] font-medium text-gray-500 mb-1">ক্রম</label>
                <input
                  v-model.number="link.sort_order"
                  type="number"
                  min="0"
                  class="w-full border border-gray-300 bg-white rounded-lg px-2 py-1.5 text-sm focus:ring-zinc-900 focus:border-zinc-900"
                />
              </div>

              <div class="md:col-span-3 flex items-center justify-between gap-2 pb-1">
                <label class="inline-flex items-center gap-1.5 text-xs text-gray-700 cursor-pointer">
                  <input type="checkbox" v-model="link.is_primary" class="rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" />
                  প্রধান (Primary)
                </label>
                <button
                  type="button"
                  @click="removeLink(index)"
                  class="px-2 py-1 rounded-md text-xs text-red-600 hover:bg-red-50 font-medium"
                  aria-label="Remove link"
                >
                  মুছুন
                </button>
              </div>
            </div>
          </div>

          <div v-else class="rounded-xl border border-dashed border-gray-300 p-6 text-center text-xs text-gray-500">
            কোনো ক্রয়ের লিংক নেই। উপরের বাটন থেকে সহজেই যুক্ত করুন।
          </div>
          <p v-if="form.errors.links" class="text-xs text-red-600">{{ form.errors.links }}</p>
        </div>
      </div>

      <!-- Sticky Right Sidebar -->
      <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
        <!-- Publish Box -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
          <h2 class="text-sm font-semibold text-gray-900">প্রকাশনা সেটিংস</h2>
          <div>
            <label for="status" class="block text-xs text-gray-500 mb-1">Status</label>
            <select
              id="status"
              v-model="form.status"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
            >
              <option value="published">Published</option>
              <option value="draft">Draft</option>
            </select>
          </div>
          <div v-if="form.status === 'published'">
            <label for="published_at" class="block text-xs text-gray-500 mb-1">Published Date (ঐচ্ছিক)</label>
            <input
              id="published_at"
              v-model="form.published_at"
              type="date"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-zinc-900 focus:border-zinc-900"
            />
          </div>
          <button
            type="submit"
            :disabled="form.processing"
            class="w-full py-2.5 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium transition-colors disabled:opacity-50"
          >
            {{ form.processing ? 'Saving…' : 'Save Changes' }}
          </button>
        </div>

        <!-- Cover Dropzone -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
          <h2 class="text-sm font-semibold text-gray-900">বইয়ের কভার (3:4)</h2>

          <div v-if="previewUrl" class="relative rounded-lg overflow-hidden border border-gray-200 bg-stone-100">
            <img :src="previewUrl" alt="New cover preview" class="w-full aspect-[3/4] object-cover" />
            <button
              type="button"
              @click="clearNewCover"
              class="absolute top-2 right-2 px-2.5 py-1 rounded-md bg-black/75 text-white text-xs hover:bg-black"
            >
              বাতিল
            </button>
          </div>

          <div
            v-else-if="props.book.cover_url && !form.remove_cover"
            class="relative rounded-lg overflow-hidden border border-gray-200 bg-stone-100"
          >
            <img :src="props.book.cover_url" :alt="props.book.title" class="w-full aspect-[3/4] object-cover" />
            <button
              type="button"
              @click="form.remove_cover = true; form.cover = null"
              class="absolute top-2 right-2 px-2.5 py-1 rounded-md bg-red-600/90 text-white text-xs hover:bg-red-700"
            >
              মুছুন
            </button>
          </div>

          <p v-else-if="form.remove_cover" class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
            সেভ করলে বর্তমান কভার ছবি মুছে যাবে।
            <button type="button" class="underline font-medium ml-1" @click="form.remove_cover = false">Undo</button>
          </p>

          <label
            for="cover"
            class="block cursor-pointer rounded-xl border-2 border-dashed p-5 text-center transition-colors"
            :class="isDraggingCover ? 'border-zinc-900 bg-zinc-50' : 'border-gray-300 hover:border-zinc-500'"
            @dragover.prevent="isDraggingCover = true"
            @dragleave.prevent="isDraggingCover = false"
            @drop.prevent="onCoverDrop"
          >
            <p class="text-xs font-medium text-gray-700">
              {{ (props.book.cover_url && !form.remove_cover) || previewUrl ? 'কভার পরিবর্তন করুন' : 'কভার ছবি ড্র্যাগ করুন বা ক্লিক করুন' }}
            </p>
            <p class="text-[11px] text-gray-400 mt-1">অটো কম্প্রেস WebP • সর্বোচ্চ 8MB</p>
            <input id="cover" type="file" accept="image/*" class="sr-only" @change="onCoverChange" />
          </label>
          <p v-if="form.errors.cover" class="text-xs text-red-600">{{ form.errors.cover }}</p>
        </div>

        <!-- Categories Chips -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
          <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-900">ক্যাটাগরি</h2>
            <span class="text-xs text-gray-500">{{ form.categories.length }} নির্বাচিত</span>
          </div>
          <input
            v-if="props.categories.length > 6"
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
              class="px-2.5 py-1 rounded-full text-xs font-medium border transition-colors"
              :class="form.categories.includes(c.id)
                ? 'bg-zinc-900 text-white border-zinc-900'
                : 'bg-white text-gray-700 border-gray-200 hover:border-zinc-400'"
              @click="toggleId(form.categories, c.id)"
            >
              {{ c.name }}
            </button>
          </div>
        </div>

        <!-- Genres Chips -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
          <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-900">জেনার (Genre)</h2>
            <span class="text-xs text-gray-500">{{ form.genres.length }} নির্বাচিত</span>
          </div>
          <input
            v-if="props.genres.length > 6"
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
              class="px-2.5 py-1 rounded-full text-xs font-medium border transition-colors"
              :class="form.genres.includes(g.id)
                ? 'bg-zinc-900 text-white border-zinc-900'
                : 'bg-white text-gray-700 border-gray-200 hover:border-zinc-400'"
              @click="toggleId(form.genres, g.id)"
            >
              {{ g.name }}
            </button>
          </div>
        </div>
      </aside>
    </form>
  </div>
</template>
