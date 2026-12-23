<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import LikeButton from '@/Components/LikeButton.vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'

defineOptions({ layout: AppLayout })

const props = defineProps({
  photos: { type: Object, required: true },
  isEnabled: { type: Boolean, default: false },
  author: { type: Object, default: () => ({}) },
})

const page = usePage()
const authUser = computed(() => page.props?.auth?.user || null)
const isAdmin = computed(() => authUser.value?.role === 'admin')

const selectedPhoto = ref(null)
const commentsMap = reactive({})
const likesMap = reactive({})
const draftBody = ref('')
const submitting = ref(false)
const deletingComment = ref(null)
const commentError = ref('')

const syncMaps = () => {
  for (const p of props.photos?.data || []) {
    commentsMap[p.id] = [...(p.comments || [])]
    likesMap[p.id] = { count: p.likes_count || 0, liked: Boolean(p.liked_by_me) }
  }
}

syncMaps()
watch(() => props.photos?.data, syncMaps)

const openPhoto = (photo) => {
  selectedPhoto.value = photo
  draftBody.value = ''
  commentError.value = ''
  document.body.style.overflow = 'hidden'
}

const closePhoto = () => {
  selectedPhoto.value = null
  document.body.style.overflow = ''
}

const onKeydown = (e) => {
  if (e.key === 'Escape' && selectedPhoto.value) closePhoto()
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
  document.body.style.overflow = ''
})

const submitComment = async () => {
  if (!selectedPhoto.value) return
  if (!authUser.value) {
    router.visit('/login')
    return
  }
  const body = draftBody.value.trim()
  if (body.length < 2) {
    commentError.value = 'অন্তত ২ অক্ষরের মন্তব্য লিখুন।'
    return
  }

  submitting.value = true
  commentError.value = ''

  try {
    const pid = selectedPhoto.value.id
    const { data } = await axios.post(
      '/comments',
      { type: 'photo', id: pid, body },
      { headers: { Accept: 'application/json' } }
    )
    if (data?.comment) {
      if (!Array.isArray(commentsMap[pid])) commentsMap[pid] = []
      commentsMap[pid].unshift(data.comment)
      draftBody.value = ''
    }
  } catch (err) {
    if (err.response?.status === 401) {
      router.visit('/login')
    } else if (err.response?.status === 403) {
      commentError.value = 'মন্তব্য করতে ইমেইল ভেরিফিকেশন প্রয়োজন হতে পারে।'
    } else {
      commentError.value = err.response?.data?.message || 'মন্তব্য পোস্ট করতে সমস্যা হয়েছে।'
    }
  } finally {
    submitting.value = false
  }
}

const canDeleteComment = (c) => {
  if (!authUser.value) return false
  return isAdmin.value || Number(authUser.value.id) === Number(c.user_id)
}

const deleteComment = async (photoId, commentId) => {
  if (!window.confirm('এই মন্তব্যটি মুছে ফেলতে চান?')) return
  deletingComment.value = commentId
  commentError.value = ''
  try {
    await axios.delete(`/comments/${commentId}`, { headers: { Accept: 'application/json' } })
    commentsMap[photoId] = (commentsMap[photoId] || []).filter((c) => c.id !== commentId)
  } catch {
    commentError.value = 'মন্তব্য মুছতে সমস্যা হয়েছে।'
  } finally {
    deletingComment.value = null
  }
}

const deletePhoto = (photoId) => {
  if (!window.confirm('এই ফটোগ্রাফিটি স্থায়ীভাবে মুছে ফেলতে চান?')) return
  closePhoto()
  router.delete(`/dashboard/photography/${photoId}`, { preserveScroll: true })
}
</script>

<template>
  <div class="min-h-screen">
    <Head>
      <title>ফটোগ্রাফি — {{ author?.name || 'সফিক রহমান' }}</title>
      <meta name="description" content="সফিক রহমানের তোলা নির্বাচিত ফটোগ্রাফি ও আলোকচিত্র সংকলন।" />
    </Head>

    <div class="max-w-7xl mx-auto px-0 sm:px-4 space-y-6">
      <!-- Admin hidden preview banner -->
      <div
        v-if="isAdmin && !isEnabled"
        class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-sm text-amber-900"
      >
        <span>⚠️ ফটোগ্রাফি পেজটি বর্তমানে <strong>বন্ধ (OFF)</strong> আছে — শুধুমাত্র অ্যাডমিন হিসেবে আপনি দেখতে পাচ্ছেন।</span>
        <Link href="/dashboard/photography" class="underline font-semibold">ম্যানেজ করুন</Link>
      </div>

      <!-- Header -->
      <header class="bg-white rounded-2xl border border-stone-200 shadow-sm p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <p class="text-xs uppercase tracking-widest text-muted font-sans mb-1">আলোকচিত্র সংকলন</p>
          <h1 class="heading-bangla text-3xl sm:text-4xl font-bold text-ink">ফটোগ্রাফি</h1>
          <p class="text-sm text-muted font-sans mt-1.5">
            {{ author?.name || 'সফিক রহমান' }}-এর ক্যামেরায় ধরা মুহূর্ত, প্রকৃতি ও দৈনন্দিন জীবনের গল্প।
          </p>
        </div>

        <Link
          v-if="isAdmin"
          href="/dashboard/photography"
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-zinc-900 hover:bg-black text-white text-sm font-medium shrink-0 font-sans"
        >
          + ছবি আপলোড / ম্যানেজ
        </Link>
      </header>

      <!-- Empty state -->
      <div
        v-if="!photos?.data?.length"
        class="bg-white rounded-2xl border border-stone-200 p-12 text-center space-y-2"
      >
        <p class="text-xl font-bold heading-bangla text-ink">এখনও কোনো ফটোগ্রাফি প্রকাশিত হয়নি</p>
        <p class="text-sm text-muted font-sans">ছবি আপলোড করলেই এখানে গ্যালারিটি প্রদর্শিত হবে।</p>
      </div>

      <!-- Gallery Grid -->
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <article
          v-for="photo in photos.data"
          :key="photo.id"
          class="group bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden flex flex-col hover:shadow-md transition-all"
        >
          <button
            type="button"
            class="relative block w-full aspect-[4/3] overflow-hidden bg-stone-100 focus:outline-none cursor-zoom-in"
            @click="openPhoto(photo)"
          >
            <img
              :src="photo.image_url"
              :alt="photo.title"
              class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
              loading="lazy"
              decoding="async"
            />
            <span
              v-if="photo.is_featured"
              class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-black/70 text-white text-[11px] font-medium backdrop-blur-sm"
            >
              Featured
            </span>
          </button>

          <div class="p-4 flex flex-col flex-1 gap-2">
            <h2
              class="heading-bangla text-lg font-bold text-ink line-clamp-1 cursor-pointer hover:underline"
              @click="openPhoto(photo)"
            >
              {{ photo.title }}
            </h2>
            <p v-if="photo.caption" class="text-sm text-gray-600 line-clamp-2 font-sans">
              {{ photo.caption }}
            </p>
            <div v-if="photo.location || photo.taken_at" class="text-xs text-muted font-sans flex flex-wrap gap-x-2">
              <span v-if="photo.location">📍 {{ photo.location }}</span>
              <span v-if="photo.taken_at">• {{ photo.taken_at }}</span>
            </div>

            <div class="mt-auto pt-3 border-t border-stone-100 flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <LikeButton
                  type="photo"
                  :id="photo.id"
                  :initial-count="photo.likes_count || 0"
                  :initially-liked="Boolean(photo.liked_by_me)"
                />
                <button
                  type="button"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium bg-gray-50 text-gray-600 border border-gray-200 hover:bg-gray-100 transition-colors font-sans"
                  @click="openPhoto(photo)"
                >
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                  </svg>
                  <span>{{ (commentsMap[photo.id] || []).length }}</span>
                </button>
              </div>

              <button
                v-if="isAdmin"
                type="button"
                class="text-xs text-red-600 hover:underline font-medium font-sans"
                @click="deletePhoto(photo.id)"
              >
                মুছুন
              </button>
            </div>
          </div>
        </article>
      </div>

      <!-- Pagination -->
      <nav v-if="photos?.links?.length > 3" class="pt-4 flex justify-center">
        <div class="flex flex-wrap items-center gap-1 bg-white rounded-xl border border-stone-200 shadow-sm p-2">
          <template v-for="(link, i) in photos.links" :key="i">
            <Link
              v-if="link.url"
              :href="link.url"
              class="min-w-[2.5rem] h-9 px-3 inline-flex items-center justify-center rounded-lg text-sm font-medium font-sans"
              :class="link.active ? 'bg-zinc-900 text-white' : 'text-gray-700 hover:bg-stone-100'"
            >
              {{ link.label.includes('Previous') ? '← পূর্ববর্তী' : link.label.includes('Next') ? 'পরবর্তী →' : link.label }}
            </Link>
          </template>
        </div>
      </nav>
    </div>

    <!-- Interactive Photo Detail + Comments Modal -->
    <div
      v-if="selectedPhoto"
      class="fixed inset-0 z-[100] bg-black/85 flex items-center justify-center p-2 sm:p-6"
      @click.self="closePhoto"
    >
      <div class="relative bg-white rounded-2xl overflow-hidden shadow-2xl max-w-5xl w-full max-h-[92vh] grid grid-cols-1 lg:grid-cols-12">
        <button
          type="button"
          class="absolute top-3 right-3 z-20 w-9 h-9 rounded-full bg-black/60 hover:bg-black text-white grid place-items-center transition-colors"
          aria-label="বন্ধ করুন"
          @click="closePhoto"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>

        <!-- Image pane -->
        <div class="lg:col-span-7 bg-black flex items-center justify-center max-h-[50vh] lg:max-h-[92vh]">
          <img
            :src="selectedPhoto.image_url"
            :alt="selectedPhoto.title"
            class="max-w-full max-h-[50vh] lg:max-h-[92vh] object-contain"
          />
        </div>

        <!-- Details + Comments pane -->
        <div class="lg:col-span-5 flex flex-col max-h-[42vh] lg:max-h-[92vh]">
          <div class="p-4 sm:p-5 border-b border-stone-200 space-y-2">
            <h2 class="heading-bangla text-xl font-bold text-ink pr-8">{{ selectedPhoto.title }}</h2>
            <p v-if="selectedPhoto.caption" class="text-sm text-gray-700 whitespace-pre-line font-sans leading-relaxed">
              {{ selectedPhoto.caption }}
            </p>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted font-sans">
              <span>{{ author?.name || selectedPhoto.author_name }}</span>
              <span v-if="selectedPhoto.location">📍 {{ selectedPhoto.location }}</span>
              <span v-if="selectedPhoto.taken_at">{{ selectedPhoto.taken_at }}</span>
            </div>
            <div class="pt-2 flex items-center gap-3">
              <LikeButton
                type="photo"
                :id="selectedPhoto.id"
                :initial-count="selectedPhoto.likes_count || 0"
                :initially-liked="Boolean(selectedPhoto.liked_by_me)"
              />
              <template v-if="isAdmin">
                <Link
                  :href="`/dashboard/photography/${selectedPhoto.id}/edit`"
                  class="text-xs font-medium text-gray-600 hover:text-zinc-900 underline font-sans"
                >
                  সম্পাদনা
                </Link>
                <button
                  type="button"
                  class="text-xs font-medium text-red-600 hover:underline font-sans"
                  @click="deletePhoto(selectedPhoto.id)"
                >
                  ছবি মুছুন
                </button>
              </template>
            </div>
          </div>

          <!-- Comments scroll area -->
          <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3 bg-stone-50/60">
            <p class="text-xs font-semibold text-gray-700 font-sans">
              মন্তব্য ({{ (commentsMap[selectedPhoto.id] || []).length }})
            </p>

            <div v-if="(commentsMap[selectedPhoto.id] || []).length" class="space-y-2.5">
              <div
                v-for="c in commentsMap[selectedPhoto.id]"
                :key="c.id"
                class="bg-white border border-stone-200 rounded-xl px-3.5 py-2.5"
              >
                <div class="flex items-center justify-between gap-2">
                  <span class="text-xs font-semibold text-ink font-sans">
                    {{ c.author }}
                    <span class="font-normal text-muted ml-1">· {{ c.time }}</span>
                  </span>
                  <button
                    v-if="canDeleteComment(c)"
                    type="button"
                    class="text-[11px] font-medium text-red-600 hover:underline disabled:opacity-50 font-sans"
                    :disabled="deletingComment === c.id"
                    @click="deleteComment(selectedPhoto.id, c.id)"
                  >
                    {{ deletingComment === c.id ? 'মুছছে…' : 'মুছুন' }}
                  </button>
                </div>
                <p class="text-sm text-gray-800 mt-1 whitespace-pre-line font-sans">{{ c.body }}</p>
              </div>
            </div>
            <p v-else class="text-xs text-muted font-sans">এখনও কোনো মন্তব্য নেই।</p>
          </div>

          <!-- Comment form -->
          <div class="p-4 border-t border-stone-200 bg-white">
            <form v-if="authUser" @submit.prevent="submitComment" class="flex gap-2">
              <input
                v-model="draftBody"
                type="text"
                maxlength="3000"
                :disabled="submitting"
                placeholder="আপনার মন্তব্য লিখুন…"
                class="flex-1 rounded-full border border-gray-300 px-4 py-2 text-sm focus:border-zinc-900 focus:ring-1 focus:ring-zinc-900 font-sans"
              />
              <button
                type="submit"
                :disabled="submitting"
                class="px-4 py-2 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-semibold disabled:opacity-50 font-sans"
              >
                {{ submitting ? '…' : 'পাঠান' }}
              </button>
            </form>
            <p v-else class="text-xs text-muted font-sans">
              মন্তব্য করতে <Link href="/login" class="text-zinc-900 font-medium underline">লগইন</Link> করুন।
            </p>
            <p v-if="commentError" class="text-xs text-red-600 mt-1.5 font-sans">{{ commentError }}</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
