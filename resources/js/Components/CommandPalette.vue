<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])

const query = ref('')
const loading = ref(false)
const results = ref({ posts: [], books: [], series: [] })
const activeIndex = ref(-1)
const inputRef = ref(null)

let debounceTimer = null
let activeController = null

const isOpen = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val),
})

const flatItems = computed(() => {
  const list = []
  for (const p of results.value.posts || []) {
    list.push({ ...p, group: 'লেখালেখি' })
  }
  for (const b of results.value.books || []) {
    list.push({ ...b, group: 'বই' })
  }
  for (const s of results.value.series || []) {
    list.push({ ...s, group: 'ধারাবাহিক' })
  }
  return list
})

const close = () => {
  isOpen.value = false
}

const navigateTo = (url) => {
  close()
  router.visit(url)
}

const submitFullSearch = () => {
  const trimmed = query.value.trim()
  if (!trimmed) return
  close()
  router.get('/search', { q: trimmed })
}

const fetchSuggestions = async (term) => {
  if (activeController) {
    activeController.abort()
  }

  if (term.trim().length < 2) {
    results.value = { posts: [], books: [], series: [] }
    loading.value = false
    activeIndex.value = -1
    return
  }

  activeController = new AbortController()
  loading.value = true
  try {
    const { data } = await axios.get('/search/suggest', {
      params: { q: term.trim() },
      signal: activeController.signal,
      headers: { Accept: 'application/json' },
    })
    results.value = {
      posts: data.posts || [],
      books: data.books || [],
      series: data.series || [],
    }
    activeIndex.value = flatItems.value.length > 0 ? 0 : -1
  } catch (err) {
    if (err.name !== 'CanceledError' && err.code !== 'ERR_CANCELED') {
      results.value = { posts: [], books: [], series: [] }
    }
  } finally {
    loading.value = false
  }
}

watch(query, (nextQuery) => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    fetchSuggestions(nextQuery)
  }, 200)
})

watch(isOpen, async (opened) => {
  if (opened) {
    await nextTick()
    inputRef.value?.focus()
  } else {
    activeIndex.value = -1
  }
})

const onGlobalKeydown = (e) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault()
    isOpen.value = !isOpen.value
    return
  }

  if (!isOpen.value) return

  if (e.key === 'Escape') {
    e.preventDefault()
    close()
  } else if (e.key === 'ArrowDown') {
    e.preventDefault()
    if (flatItems.value.length > 0) {
      activeIndex.value = (activeIndex.value + 1) % flatItems.value.length
    }
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    if (flatItems.value.length > 0) {
      activeIndex.value = (activeIndex.value - 1 + flatItems.value.length) % flatItems.value.length
    }
  } else if (e.key === 'Enter') {
    if (activeIndex.value >= 0 && flatItems.value[activeIndex.value]) {
      e.preventDefault()
      navigateTo(flatItems.value[activeIndex.value].url)
    } else if (query.value.trim()) {
      e.preventDefault()
      submitFullSearch()
    }
  }
}

onMounted(() => {
  window.addEventListener('keydown', onGlobalKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onGlobalKeydown)
  clearTimeout(debounceTimer)
  if (activeController) activeController.abort()
})
</script>

<template>
  <Teleport to="body">
    <div
      v-if="isOpen"
      class="fixed inset-0 z-[100] flex items-start justify-center pt-16 sm:pt-24 px-4 bg-black/50 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      aria-label="দ্রুত অনুসন্ধান"
      @click.self="close"
    >
      <div class="w-full max-w-xl bg-white border border-stone-200 rounded-2xl shadow-2xl overflow-hidden font-sans">
        <!-- Input -->
        <div class="flex items-center gap-3 px-4 py-3 border-b border-stone-200">
          <svg class="w-5 h-5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
          <input
            ref="inputRef"
            v-model="query"
            type="search"
            placeholder="লেখা, বই বা ধারাবাহিক খুঁজুন…"
            class="flex-1 bg-transparent border-0 text-sm text-ink placeholder:text-gray-400 focus:outline-none focus:ring-0"
          />
          <button
            type="button"
            @click="close"
            class="text-xs px-2 py-1 rounded border border-stone-200 text-gray-500 hover:text-ink"
          >
            Esc
          </button>
        </div>

        <!-- Results -->
        <div class="max-h-96 overflow-y-auto divide-y divide-stone-100">
          <div v-if="loading" class="p-6 text-center text-sm text-muted">
            খোঁজা হচ্ছে…
          </div>

          <div v-else-if="query.trim().length < 2" class="p-6 text-center text-sm text-muted">
            কমপক্ষে ২ অক্ষর লিখুন (যেমন: গল্প, কবিতা, বইয়ের নাম)
          </div>

          <div v-else-if="flatItems.length === 0" class="p-6 text-center text-sm text-muted">
            "{{ query.trim() }}"-এর জন্য কোনো তাৎক্ষণিক ফলাফল পাওয়া যায়নি।
          </div>

          <template v-else>
            <div v-if="results.posts.length" class="p-2">
              <p class="px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-muted">লেখালেখি</p>
              <button
                v-for="item in results.posts"
                :key="`p-${item.id}`"
                type="button"
                @click="navigateTo(item.url)"
                class="w-full text-left px-3 py-2.5 rounded-lg flex items-center justify-between gap-3 transition-colors"
                :class="flatItems[activeIndex]?.url === item.url ? 'bg-zinc-900 text-white' : 'hover:bg-stone-100 text-ink'"
              >
                <span class="font-medium text-sm truncate">{{ item.title }}</span>
                <span v-if="item.meta" class="text-xs opacity-70 shrink-0">{{ item.meta }}</span>
              </button>
            </div>

            <div v-if="results.books.length" class="p-2">
              <p class="px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-muted">বই</p>
              <button
                v-for="item in results.books"
                :key="`b-${item.id}`"
                type="button"
                @click="navigateTo(item.url)"
                class="w-full text-left px-3 py-2.5 rounded-lg flex items-center justify-between gap-3 transition-colors"
                :class="flatItems[activeIndex]?.url === item.url ? 'bg-zinc-900 text-white' : 'hover:bg-stone-100 text-ink'"
              >
                <span class="font-medium text-sm truncate">{{ item.title }}</span>
                <span v-if="item.meta" class="text-xs opacity-70 truncate max-w-[140px]">{{ item.meta }}</span>
              </button>
            </div>

            <div v-if="results.series.length" class="p-2">
              <p class="px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-muted">ধারাবাহিক</p>
              <button
                v-for="item in results.series"
                :key="`s-${item.id}`"
                type="button"
                @click="navigateTo(item.url)"
                class="w-full text-left px-3 py-2.5 rounded-lg flex items-center justify-between gap-3 transition-colors"
                :class="flatItems[activeIndex]?.url === item.url ? 'bg-zinc-900 text-white' : 'hover:bg-stone-100 text-ink'"
              >
                <span class="font-medium text-sm truncate">{{ item.title }}</span>
                <span class="text-xs opacity-70 shrink-0">{{ item.meta }}</span>
              </button>
            </div>
          </template>
        </div>

        <!-- Footer -->
        <div
          v-if="query.trim()"
          class="px-4 py-2.5 bg-stone-50 border-t border-stone-200 flex items-center justify-between text-xs text-muted"
        >
          <span>↑↓ নির্বাচন • Enter খুলুন</span>
          <button
            type="button"
            @click="submitFullSearch"
            class="font-medium text-ink hover:underline"
          >
            সব ফলাফল দেখুন →
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
