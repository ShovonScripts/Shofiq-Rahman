<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import LikeButton from '@/Components/LikeButton.vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'

defineOptions({ layout: AppLayout })

const props = defineProps({
  updates: { type: Object, required: true },
  author: { type: Object, default: () => ({}) },
})

const page = usePage()
const authUser = computed(() => page.props?.auth?.user || null)
const isAdmin = computed(() => authUser.value?.role === 'admin')

// Local reactive comment state per post id (so new auto-approved comments & deletes update instantly)
const commentsMap = reactive({})
const openComments = reactive({})
const draftBodies = reactive({})
const submittingPost = ref(null)
const deletingComment = ref(null)
const commentErrors = reactive({})

const syncCommentsFromProps = () => {
  for (const item of props.updates?.data || []) {
    commentsMap[item.id] = [...(item.comments || [])]
    if (draftBodies[item.id] === undefined) draftBodies[item.id] = ''
  }
}

syncCommentsFromProps()
watch(() => props.updates?.data, syncCommentsFromProps)

const toggleComments = (id) => {
  openComments[id] = !openComments[id]
}

const submitComment = async (postId) => {
  if (!authUser.value) {
    router.visit('/login')
    return
  }
  const body = (draftBodies[postId] || '').trim()
  if (body.length < 2) {
    commentErrors[postId] = 'অন্তত ২ অক্ষরের মন্তব্য লিখুন।'
    return
  }

  commentErrors[postId] = ''
  submittingPost.value = postId

  try {
    const { data } = await axios.post(
      '/comments',
      { type: 'status', id: postId, body },
      { headers: { Accept: 'application/json' } }
    )

    if (data?.comment) {
      if (!Array.isArray(commentsMap[postId])) commentsMap[postId] = []
      commentsMap[postId].unshift(data.comment)
      draftBodies[postId] = ''
      openComments[postId] = true
    }
  } catch (err) {
    if (err.response?.status === 401) {
      router.visit('/login')
    } else if (err.response?.status === 403) {
      commentErrors[postId] = 'মন্তব্য করতে ইমেইল ভেরিফিকেশন প্রয়োজন হতে পারে।'
    } else {
      commentErrors[postId] = err.response?.data?.message || 'মন্তব্য পোস্ট করতে সমস্যা হয়েছে।'
    }
  } finally {
    submittingPost.value = null
  }
}

const canDeleteComment = (comment) => {
  if (!authUser.value) return false
  return isAdmin.value || Number(authUser.value.id) === Number(comment.user_id)
}

const deleteComment = async (postId, commentId) => {
  if (!window.confirm('এই মন্তব্যটি মুছে ফেলতে চান?')) return
  deletingComment.value = commentId
  commentErrors[postId] = ''

  try {
    await axios.delete(`/comments/${commentId}`, { headers: { Accept: 'application/json' } })
    commentsMap[postId] = (commentsMap[postId] || []).filter((c) => c.id !== commentId)
  } catch {
    commentErrors[postId] = 'মন্তব্য মুছতে সমস্যা হয়েছে।'
  } finally {
    deletingComment.value = null
  }
}

const deleteStatus = (postId) => {
  if (!window.confirm('এই আলাপচারিতা পোস্টটি স্থায়ীভাবে মুছে ফেলতে চান?')) return
  router.delete(`/dashboard/alapcharita/${postId}`, { preserveScroll: true })
}

const lightboxUrl = ref(null)
const copiedId = ref(null)

const openLightbox = (url) => { lightboxUrl.value = url }
const closeLightbox = () => { lightboxUrl.value = null }

const onKeydown = (e) => {
  if (e.key === 'Escape' && lightboxUrl.value) closeLightbox()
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

// Safely split text into plain chunks and http(s) URLs (no v-html XSS risk)
const parseChunks = (text) => {
  if (!text) return []
  const regex = /(https?:\/\/[^\s<>"']+)/g
  return String(text).split(regex).map((part) => ({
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

          <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <Link
              v-if="isAdmin"
              href="/dashboard/alapcharita"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-zinc-900 hover:bg-black text-white text-xs font-semibold transition-colors font-sans"
            >
              + নতুন পোস্ট
            </Link>
            <a
              v-if="author?.facebook_url"
              :href="author.facebook_url"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-[#1877F2] hover:bg-[#166FE5] text-white text-xs font-semibold transition-colors font-sans"
            >
              <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
              </svg>
              Facebook
            </a>
          </div>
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
                <p class="text-xs text-muted font-sans mt-0.5" :title="item.published_date">
                  {{ item.published_human || item.published_date }}
                </p>
              </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
              <span
                v-if="item.is_pinned"
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200 font-sans"
              >
                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M16 3l5 5-2 2-2-1-4 4 2 5-2 2-4-5-5 5-1-1 5-5-5-4 2-2 5 2 4-4-1-2 2-2z" />
                </svg>
                পিন করা
              </span>

              <!-- Admin Quick Actions directly on frontend -->
              <template v-if="isAdmin">
                <Link
                  :href="`/dashboard/alapcharita/${item.id}/edit`"
                  class="px-2 py-1 rounded-lg text-[11px] font-medium text-gray-600 hover:text-zinc-900 hover:bg-stone-100 transition-colors font-sans"
                >
                  সম্পাদনা
                </Link>
                <button
                  type="button"
                  class="px-2 py-1 rounded-lg text-[11px] font-medium text-red-600 hover:bg-red-50 transition-colors font-sans"
                  @click="deleteStatus(item.id)"
                >
                  মুছুন
                </button>
              </template>
            </div>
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

          <!-- Action Bar (Like / Comment / Copy) -->
          <div class="px-4 sm:px-5 py-2.5 flex items-center justify-between gap-2 border-t border-stone-100">
            <div class="flex items-center gap-2">
              <LikeButton
                type="status"
                :id="item.id"
                :initial-count="item.likes_count || 0"
                :initially-liked="Boolean(item.liked_by_me)"
              />

              <button
                type="button"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium border transition-colors font-sans"
                :class="openComments[item.id]
                  ? 'bg-zinc-900 text-white border-zinc-900'
                  : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100'"
                @click="toggleComments(item.id)"
              >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
                <span>মন্তব্য ({{ (commentsMap[item.id] || []).length }})</span>
              </button>
            </div>

            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg hover:bg-stone-100 text-gray-700 text-xs font-medium transition-colors font-sans"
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

          <!-- Inline Comments Panel -->
          <div
            v-if="openComments[item.id]"
            class="px-4 sm:px-5 py-4 bg-stone-50/70 border-t border-stone-100 space-y-3"
          >
            <!-- Comment Form -->
            <form v-if="authUser" @submit.prevent="submitComment(item.id)" class="flex gap-2 items-start">
              <div class="w-8 h-8 rounded-full bg-zinc-900 text-white grid place-items-center text-xs font-bold shrink-0 mt-0.5">
                {{ (authUser.name || 'U').charAt(0).toUpperCase() }}
              </div>
              <div class="flex-1 flex gap-2">
                <input
                  v-model="draftBodies[item.id]"
                  type="text"
                  maxlength="3000"
                  :disabled="submittingPost === item.id"
                  placeholder="আপনার মন্তব্য লিখুন…"
                  class="flex-1 rounded-full border border-gray-300 bg-white px-4 py-2 text-sm focus:border-zinc-900 focus:ring-1 focus:ring-zinc-900 font-sans"
                />
                <button
                  type="submit"
                  :disabled="submittingPost === item.id"
                  class="shrink-0 px-4 py-2 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-semibold disabled:opacity-50 transition-colors font-sans"
                >
                  {{ submittingPost === item.id ? '…' : 'পাঠান' }}
                </button>
              </div>
            </form>
            <p v-else class="text-xs text-muted font-sans">
              মন্তব্য করতে <Link href="/login" class="text-zinc-900 font-medium underline">লগইন</Link> করুন।
            </p>

            <p v-if="commentErrors[item.id]" class="text-xs text-red-600 font-sans">
              {{ commentErrors[item.id] }}
            </p>

            <!-- Comments List -->
            <div v-if="(commentsMap[item.id] || []).length" class="space-y-2.5 pt-1">
              <div
                v-for="c in commentsMap[item.id]"
                :key="c.id"
                class="flex items-start gap-2.5"
              >
                <div class="w-7 h-7 rounded-full bg-stone-300 text-zinc-900 grid place-items-center text-[11px] font-bold shrink-0 mt-0.5">
                  {{ (c.author || 'প').charAt(0).toUpperCase() }}
                </div>
                <div class="flex-1 bg-white border border-stone-200 rounded-2xl px-3.5 py-2">
                  <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 flex-wrap">
                      <span class="text-xs font-semibold text-ink font-sans">{{ c.author || 'পাঠক' }}</span>
                      <span class="text-[11px] text-muted font-sans">{{ c.time }}</span>
                    </div>
                    <button
                      v-if="canDeleteComment(c)"
                      type="button"
                      class="text-[11px] font-medium text-red-600 hover:text-red-800 hover:underline disabled:opacity-50 font-sans"
                      :disabled="deletingComment === c.id"
                      @click="deleteComment(item.id, c.id)"
                    >
                      {{ deletingComment === c.id ? 'মুছছে…' : 'মুছুন' }}
                    </button>
                  </div>
                  <p class="text-sm text-gray-800 mt-0.5 whitespace-pre-line font-sans">{{ c.body }}</p>
                </div>
              </div>
            </div>
            <p v-else class="text-xs text-muted font-sans">এখনও কোনো মন্তব্য নেই—প্রথম মন্তব্যটি আপনিই করুন!</p>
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
