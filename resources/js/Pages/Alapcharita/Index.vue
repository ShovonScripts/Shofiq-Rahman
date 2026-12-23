<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
import { onBeforeUnmount, onMounted, ref } from 'vue'

defineOptions({ layout: AppLayout })

const props = defineProps({
  updates: { type: Object, required: true },
  author: { type: Object, default: () => ({}) },
})

const lightboxUrl = ref(null)
const copiedId = ref(null)

const openLightbox = (url) => {
  lightboxUrl.value = url
}

const closeLightbox = () => {
  lightboxUrl.value = null
}

const onKeydown = (e) => {
  if (e.key === 'Escape' && lightboxUrl.value) {
    closeLightbox()
  }
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))

const copyPostText = async (item) => {
  const url = `${window.location.origin}/alapcharita#post-${item.id}`
  const text = item.content ? `${item.content}\n\n— ${url}` : url
  try {
    await navigator.clipboard.writeText(text)
    copiedId.value = item.id
    setTimeout(() => {
      if (copiedId.value === item.id) copiedId.value = null
    }, 2000)
  } catch {}
}

// Safely split text into plain chunks and http(s) URLs so no v-html XSS risk
const parseChunks = (text) => {
  if (!text) return []
  const regex = /(https?:\/\/[^\s<>"']+)/g
  const parts = String(text).split(regex)
  return parts.map((part) => ({
    text: part,
    isLink: /^https?:\/\//i.test(part),
  }))
}
</script>

<template>
  <div class="min-h-screen">
    <Head>
      <title>আলাপচারিতা — {{ author?.name || 'সফিক রহমান' }}</title>
      <meta
        name="description"
        content="লেখকের দৈনন্দিন জীবনের ছবি, ছোট ছোট ভাবনা ও স্ট্যাটাসের ধারাবাহিক ফিড।"
      />
    </Head>

    <div class="max-w-2xl mx-auto px-0 sm:px-4 space-y-5">
      <!-- Author Feed Header Card -->
      <header class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="h-1.5 w-full bg-gradient-to-r from-zinc-900 via-stone-500 to-zinc-900" />
        <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="flex items-center gap-4">
            <img
              v-if="author?.avatar_url"
              :src="author.avatar_url"
              :alt="author?.name || 'সফিক রহমান'"
              class="w-16 h-16 rounded-full object-cover ring-2 ring-stone-200 shrink-0"
              loading="eager"
            />
            <div
              v-else
              class="w-16 h-16 rounded-full bg-zinc-900 text-white grid place-items-center text-2xl font-bold ring-2 ring-stone-200 shrink-0"
            >
              {{ (author?.name || 'স').charAt(0) }}
            </div>

            <div>
              <h1 class="heading-bangla text-2xl font-bold text-ink leading-tight">
                আলাপচারিতা
              </h1>
              <p class="text-sm text-gray-700 font-medium font-sans mt-0.5">
                {{ author?.name || 'সফিক রহমান' }}
                <span v-if="author?.location" class="text-muted font-normal">· {{ author.location }}</span>
              </p>
              <p class="text-xs text-muted font-sans mt-1">
                দৈনন্দিন জীবন, ছবি, ভাবনা ও টুকরো কথার ফিড
              </p>
            </div>
          </div>

          <a
            v-if="author?.facebook_url"
            :href="author.facebook_url"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-[#1877F2] hover:bg-[#166FE5] text-white text-xs font-semibold transition-colors shrink-0 font-sans"
          >
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
            </svg>
            Facebook-এ ফলো করুন
          </a>
        </div>
      </header>

      <!-- Empty State -->
      <div
        v-if="!updates?.data?.length"
        class="bg-white rounded-2xl border border-stone-200 shadow-sm p-10 text-center space-y-2"
      >
        <p class="text-lg font-bold text-ink heading-bangla">এখনও কোনো স্ট্যাটাস পোস্ট করা হয়নি</p>
        <p class="text-sm text-muted font-sans">শীঘ্রই এখানে নতুন ভাবনা ও ছবি যুক্ত করা হবে।</p>
      </div>

      <!-- Feed Stream -->
      <div v-else class="space-y-4">
        <article
          v-for="item in updates.data"
          :id="`post-${item.id}`"
          :key="item.id"
          class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden transition-shadow hover:shadow-md"
        >
          <!-- Card Header -->
          <div class="px-4 sm:px-5 pt-4 pb-3 flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              <img
                v-if="author?.avatar_url"
                :src="author.avatar_url"
                :alt="author?.name || item.author_name"
                class="w-11 h-11 rounded-full object-cover ring-1 ring-stone-200 shrink-0"
                loading="lazy"
              />
              <div
                v-else
                class="w-11 h-11 rounded-full bg-zinc-900 text-white grid place-items-center font-bold shrink-0"
              >
                {{ (author?.name || item.author_name || 'স').charAt(0) }}
              </div>

              <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="font-semibold text-ink font-sans text-sm sm:text-base">
                    {{ author?.name || item.author_name }}
                  </span>
                  <span
                    v-if="item.mood"
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-stone-100 text-stone-700 font-sans"
                  >
                    {{ item.mood }}
                  </span>
                </div>
                <p
                  class="text-xs text-muted font-sans mt-0.5"
                  :title="item.published_date"
                >
                  {{ item.published_human || item.published_date }}
                </p>
              </div>
            </div>

            <span
              v-if="item.is_pinned"
              class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200 font-sans"
            >
              <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M16 3l5 5-2 2-2-1-4 4 2 5-2 2-4-5-5 5-1-1 5-5-5-4 2-2 5 2 4-4-1-2 2-2z" />
              </svg>
              পিন করা
            </span>
          </div>

          <!-- Status Text -->
          <div
            v-if="item.content"
            class="px-4 sm:px-5 pb-3.5 text-[15.5px] sm:text-base leading-relaxed text-gray-900 whitespace-pre-line font-sans break-words"
          >
            <template v-for="(chunk, idx) in parseChunks(item.content)" :key="idx">
              <a
                v-if="chunk.isLink"
                :href="chunk.text"
                target="_blank"
                rel="noopener noreferrer"
                class="text-blue-700 hover:underline break-all"
              >{{ chunk.text }}</a>
              <span v-else>{{ chunk.text }}</span>
            </template>
          </div>

          <!-- Status Photo -->
          <div v-if="item.image_url" class="bg-stone-100 border-y border-stone-100">
            <button
              type="button"
              class="block w-full focus:outline-none cursor-zoom-in"
              @click="openLightbox(item.image_url)"
              aria-label="ছবি বড় করে দেখুন"
            >
              <img
                :src="item.image_url"
                :alt="item.content ? item.content.slice(0, 80) : 'আলাপচারিতা ছবি'"
                class="w-full max-h-[600px] object-cover hover:opacity-95 transition-opacity"
                loading="lazy"
                decoding="async"
              />
            </button>
          </div>

          <!-- Card Footer Actions -->
          <div class="px-4 sm:px-5 py-2.5 flex items-center justify-between border-t border-stone-100 text-xs text-muted font-sans">
            <span>{{ item.published_date }}</span>
            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg hover:bg-stone-100 text-gray-700 font-medium transition-colors"
              @click="copyPostText(item)"
            >
              <svg v-if="copiedId === item.id" class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
              <svg v-else class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
              </svg>
              <span>{{ copiedId === item.id ? 'কপি হয়েছে' : 'লিংক কপি' }}</span>
            </button>
          </div>
        </article>
      </div>

      <!-- Pagination -->
      <nav
        v-if="updates?.links?.length > 3"
        class="pt-4 flex justify-center"
        aria-label="পৃষ্ঠা নেভিগেশন"
      >
        <div class="flex flex-wrap items-center justify-center gap-1 bg-white rounded-xl border border-stone-200 shadow-sm p-2">
          <template v-for="(link, i) in updates.links" :key="i">
            <Link
              v-if="link.url"
              :href="link.url"
              class="min-w-[2.5rem] h-9 px-3 inline-flex items-center justify-center rounded-lg text-sm font-medium transition-colors font-sans"
              :class="link.active ? 'bg-zinc-900 text-white' : 'text-gray-700 hover:bg-stone-100'"
            >
              {{ link.label.includes('Previous') ? '← পূর্ববর্তী' : link.label.includes('Next') ? 'পরবর্তী →' : link.label }}
            </Link>
            <span
              v-else
              class="min-w-[2.5rem] h-9 px-3 inline-flex items-center justify-center rounded-lg text-sm text-gray-400 font-sans"
            >
              {{ link.label.includes('Previous') ? '← পূর্ববর্তী' : link.label.includes('Next') ? 'পরবর্তী →' : link.label }}
            </span>
          </template>
        </div>
      </nav>
    </div>

    <!-- Image Lightbox -->
    <div
      v-if="lightboxUrl"
      class="fixed inset-0 z-[100] bg-black/90 flex items-center justify-center p-4"
      @click.self="closeLightbox"
    >
      <button
        type="button"
        class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white grid place-items-center transition-colors"
        aria-label="বন্ধ করুন"
        @click="closeLightbox"
      >
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
      <img
        :src="lightboxUrl"
        alt="বড় ছবি"
        class="max-w-full max-h-[90vh] object-contain rounded-lg shadow-2xl"
      />
    </div>
  </div>
</template>
