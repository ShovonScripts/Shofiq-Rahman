<!-- resources/js/Pages/PostShow.vue -->
<script>
import AppLayout from '../Layouts/AppLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
import MarkdownIt from 'markdown-it'
import DOMPurify from 'dompurify'
import Comments from '../Components/Comments.vue'
import LikeButton from '../Components/LikeButton.vue'
import BookmarkButton from '../Components/BookmarkButton.vue'
import PostCard from '../Components/PostCard.vue'

// Markdown parser
const md = new MarkdownIt({
  html: false,
  linkify: true,
  breaks: true,
})

export default {
  name: 'PostShow',
  layout: AppLayout,
  components: { Head, Link, Comments, LikeButton, BookmarkButton, PostCard },
  props: {
    post: {
      type: Object,
      required: true,
      default: () => ({}),
    },
    relatedPosts: {
      type: Array,
      default: () => [],
    },
  },

  data() {
    return { progress: 0, _onScroll: null, localComments: this.post?.comments || [], copied: false }
  },

  computed: {
    /** Markdown → safe HTML */
    htmlBody() {
      return DOMPurify.sanitize(md.render(this.post?.body || ''))
    },

    /** Meta info for SEO */
    metaTitle() {
      return (
        this.post?.meta_json?.title ||
        this.post?.meta?.title ||
        this.post?.title ||
        'Post'
      )
    },
    metaDescription() {
      return (
        this.post?.meta_json?.description ||
        this.post?.meta?.description ||
        this.post?.excerpt ||
        ''
      )
    },
    canonicalUrl() {
      const base = this.$page?.props?.app?.url || window.location.origin
      return `${base}/lekha/${this.post?.slug || ''}`
    },
    coverUrl() {
      return this.post?.cover_url || this.post?.coverUrl || null
    },
  },

  mounted() {
    const onScroll = () => {
      const doc = document.documentElement
      const body = document.body
      const scrollTop = doc.scrollTop || body.scrollTop
      const scrollHeight = (doc.scrollHeight || body.scrollHeight) - doc.clientHeight
      this.progress = scrollHeight > 0 ? Math.round((scrollTop / scrollHeight) * 100) : 0
    }
    this._onScroll = onScroll
    onScroll()
    window.addEventListener('scroll', this._onScroll, { passive: true })
  },

  beforeUnmount() {
    if (this._onScroll) {
      window.removeEventListener('scroll', this._onScroll)
      this._onScroll = null
    }
  },

  methods: {
    shareOn(platform) {
      const url = encodeURIComponent(window.location.href)
      const title = encodeURIComponent(this.post?.title || '')
      const target = platform === 'facebook'
        ? `https://www.facebook.com/sharer/sharer.php?u=${url}`
        : `https://twitter.com/intent/tweet?url=${url}&text=${title}`
      window.open(target, '_blank', 'noopener,noreferrer,width=600,height=450')
    },
    async copyLink() {
      try {
        await navigator.clipboard.writeText(window.location.href)
        this.copied = true
        setTimeout(() => { this.copied = false }, 2000)
      } catch {}
    },
    scrollToTop() {
      window.scrollTo({ top: 0, behavior: 'smooth' })
    },
  },
}
</script>

<template>
  <div>
    <!-- SEO Head -->
    <Head>
      <title>{{ metaTitle }}</title>
      <meta name="description" :content="metaDescription" />
      <link rel="canonical" :href="canonicalUrl" />
      <meta property="og:type" content="article" />
      <meta property="og:title" :content="metaTitle" />
      <meta property="og:description" :content="metaDescription" />
      <meta property="og:url" :content="canonicalUrl" />
      <meta v-if="coverUrl" property="og:image" :content="coverUrl" />
      <meta name="twitter:card" content="summary_large_image" />
      <meta name="twitter:title" :content="metaTitle" />
      <meta name="twitter:description" :content="metaDescription" />
      <meta v-if="coverUrl" name="twitter:image" :content="coverUrl" />
    </Head>

    <!-- Reading Progress -->
    <div class="fixed top-0 left-0 w-full z-[60]">
      <div class="bg-zinc-900" :style="{ height: '3px', width: progress + '%', transition: 'width .1s linear' }" />
    </div>

    <!-- Back Button -->
    <div class="max-w-4xl mx-auto px-3 sm:px-6 lg:px-8 pt-8">
      <Link
        href="/blog"
        class="inline-flex items-center text-zinc-900 hover:text-black font-medium transition-colors duration-200 mb-4 sm:mb-6 font-sans focus-bangla rounded"
      >
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        ব্লগে ফিরে যান
      </Link>
    </div>

    <!-- Full-bleed Cover (edge-to-edge on mobile; boxed from sm+) -->
    <div v-if="coverUrl" class="w-full">
      <div class="px-0 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto">
          <div class="relative aspect-[16/9] overflow-hidden rounded-none sm:rounded-2xl shadow sm:shadow-md bg-gray-100">
            <img
              :src="coverUrl"
              :alt="post.title"
              class="absolute inset-0 w-full h-full object-cover"
              loading="eager"
              fetchpriority="high"
              decoding="async"
            />
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <article class="max-w-4xl mx-auto px-0 sm:px-6 lg:px-8 py-6 sm:py-8">
      <div class="rounded-none sm:rounded-xl bg-white border-0 sm:border sm:border-gray-200 shadow-none sm:shadow-sm overflow-hidden">
        <!-- Header -->
        <header class="px-3 sm:px-8 pt-6 sm:pt-8 pb-4">
          <h1 class="heading-bangla text-2xl sm:text-3xl md:text-4xl mb-3 sm:mb-4">
            {{ post.title }}
          </h1>

          <!-- Meta info -->
          <div class="flex flex-wrap items-center gap-3 sm:gap-4 text-xs sm:text-sm text-muted mb-4 sm:mb-6 font-sans">
            <!-- Author -->
            <div v-if="post.author" class="flex items-center">
              <svg class="w-4 h-4 mr-1.5 sm:mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
              </svg>
              <span>{{ post.author }}</span>
            </div>

            <!-- Date -->
            <div v-if="post.published_at" class="flex items-center">
              <svg class="w-4 h-4 mr-1.5 sm:mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
              </svg>
              <span>{{ post.published_at }}</span>
            </div>

            <!-- Reading Time -->
            <div class="flex items-center">
              <svg class="w-4 h-4 mr-1.5 sm:mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <span>{{ post.reading_time }} মিনিট পড়া</span>
            </div>
          </div>

          <!-- Categories & Genres -->
          <div class="flex flex-wrap gap-1.5 sm:gap-2">
            <!-- Categories -->
            <Link
              v-for="c in post.categories || []"
              :key="`c-${c.slug}`"
              :href="`/category/${c.slug}`"
              class="badge-bangla badge-bangla-muted hover:bg-gray-200 transition-colors focus-bangla"
            >
              #{{ c.name }}
            </Link>

            <!-- Genres -->
            <Link
              v-for="g in post.genres || []"
              :key="`g-${g.slug}`"
              :href="`/genre/${g.slug}`"
              class="badge-bangla badge-bangla-primary hover:bg-black transition-colors focus-bangla"
            >
              {{ g.name }}
            </Link>
          </div>
        </header>

        <!-- Article Content -->
        <!-- px-0 on mobile so text touches left/right edge (green line),
             with comfy gutters from sm+ -->
        <div class="px-0 sm:px-8 pb-6 sm:pb-8">
          <!-- Series Banner (if part of a published series) -->
          <div
            v-if="post.series"
            class="mb-6 rounded-xl border border-stone-200 bg-stone-50/80 px-4 py-3 flex flex-wrap items-center justify-between gap-2 font-sans text-sm"
          >
            <div>
              <span class="text-xs uppercase tracking-wider text-muted block">ধারাবাহিক</span>
              <Link :href="`/series/${post.series.slug}`" class="font-semibold text-ink hover:underline">
                {{ post.series.title }}
              </Link>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-white border border-stone-200 text-xs font-medium text-ink">
              পর্ব {{ post.series.current_part }} / {{ post.series.total_parts }}
            </span>
          </div>

          <!-- Markdown Content (neutralized horizontal margins) -->
          <div
            class="prose max-w-none sm:prose-lg m-0 p-0
                   prose-p:m-0 prose-headings:m-0 prose-ul:my-0 prose-ol:my-0 prose-blockquote:m-0
                   prose-img:mx-0 prose-table:mx-0"
            v-html="htmlBody"
          ></div>

          <!-- Series Prev / Next Navigation -->
          <nav
            v-if="post.series && (post.series.prev || post.series.next)"
            aria-label="ধারাবাহিক পর্ব নেভিগেশন"
            class="mt-8 pt-6 border-t border-stone-200 grid grid-cols-1 sm:grid-cols-2 gap-3 font-sans"
          >
            <Link
              v-if="post.series.prev"
              :href="`/lekha/${post.series.prev.slug}`"
              class="rounded-xl border border-stone-200 p-4 hover:border-zinc-900 transition-colors text-left"
            >
              <span class="text-xs text-muted block mb-1">← পূর্ববর্তী পর্ব</span>
              <span class="font-semibold text-ink text-sm line-clamp-1">{{ post.series.prev.title }}</span>
            </Link>
            <div v-else class="hidden sm:block"></div>

            <Link
              v-if="post.series.next"
              :href="`/lekha/${post.series.next.slug}`"
              class="rounded-xl border border-stone-200 p-4 hover:border-zinc-900 transition-colors text-right"
            >
              <span class="text-xs text-muted block mb-1">পরবর্তী পর্ব →</span>
              <span class="font-semibold text-ink text-sm line-clamp-1">{{ post.series.next.title }}</span>
            </Link>
          </nav>

          <!-- Like & Share Bar -->
          <div class="mt-8 pt-6 border-t border-stone-200 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-2">
              <LikeButton
                :type="'post'"
                :id="post.id"
                :initialCount="post.likes_count || 0"
                :initiallyLiked="post.liked_by_me || false"
              />
              <BookmarkButton
                :type="'post'"
                :id="post.id"
                :initiallyBookmarked="post.bookmarked_by_me || false"
              />
            </div>

            <div class="flex items-center gap-2 font-sans">
              <span class="text-xs text-muted mr-1">শেয়ার:</span>
              <button
                type="button"
                @click="shareOn('facebook')"
                class="p-2 bg-stone-100 text-slate-700 rounded-lg hover:bg-zinc-100 hover:text-zinc-900 transition-colors focus-bangla"
                aria-label="ফেসবুকে শেয়ার করুন"
              >
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
              </button>
              <button
                type="button"
                @click="shareOn('twitter')"
                class="p-2 bg-stone-100 text-slate-700 rounded-lg hover:bg-zinc-100 hover:text-zinc-900 transition-colors focus-bangla"
                aria-label="টুইটার/এক্স-এ শেয়ার করুন"
              >
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/></svg>
              </button>
              <button
                type="button"
                @click="copyLink"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-stone-100 text-slate-700 rounded-lg hover:bg-stone-200 text-xs font-medium transition-colors focus-bangla"
                aria-label="লিংক কপি করুন"
              >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path v-if="copied" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                  <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
                <span>{{ copied ? 'কপি হয়েছে' : 'লিংক কপি' }}</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Comments Section -->
      <section class="mt-8 sm:mt-10">
        <Comments
          :type="'post'"
          :parentId="post.id"
          :items="localComments"
          :canPost="!!$page.props.auth?.user"
          @deleted="localComments = localComments.filter(c => c.id !== $event)"
        />
      </section>

      <!-- Related Posts -->
      <section v-if="relatedPosts?.length" class="mt-10 sm:mt-12 px-3 sm:px-0">
        <h2 class="heading-bangla text-xl sm:text-2xl mb-5">আরও পড়ুন</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
          <PostCard v-for="rel in relatedPosts" :key="rel.id" :post="rel" />
        </div>
      </section>

      <!-- CTA Section -->
      <section class="mt-10 sm:mt-12 mb-12">
        <div class="rounded-md sm:rounded-xl bg-gradient-to-r from-zinc-100 to-stone-100 border border-stone-200 shadow-sm">
          <div class="px-4 sm:px-8 py-6 sm:py-8 text-center">
            <h3 class="heading-bangla text-xl sm:text-2xl mb-3 sm:mb-4">আরও লেখা পড়ুন</h3>
            <p class="text-muted mb-5 sm:mb-6 font-sans text-base sm:text-lg">আরও লেখা এক্সপ্লোর করুন</p>
            <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 justify-center">
              <Link href="/blog" class="btn-bangla btn-bangla-primary">সকল ব্লগ পোস্ট</Link>
              <Link href="/books" class="btn-bangla btn-bangla-secondary">বই দেখুন</Link>
              <Link href="/about" class="btn-bangla btn-bangla-ghost">লেখক সম্পর্কে</Link>
            </div>
          </div>
        </div>
      </section>
    </article>

    <!-- Scroll to Top -->
    <button
      v-if="progress > 25"
      type="button"
      @click="scrollToTop"
      class="fixed bottom-6 right-6 z-40 p-3 rounded-full bg-white border border-stone-200 shadow-md text-slate-700 hover:text-zinc-900 hover:border-zinc-400 transition-all focus-bangla"
      aria-label="উপরে যান"
    >
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
      </svg>
    </button>
  </div>
</template>

<style scoped>
/* 16:9 aspect ratio without plugin */
.aspect-w-16 { position: relative; }
.aspect-h-9::before { content: ''; display: block; padding-bottom: 56.25%; }
.aspect-h-9 > * { position: absolute; inset: 0; width: 100%; height: 100%; }

/* Improve anchor scroll positions for headings */
.prose :where(h1,h2,h3,h4){ scroll-margin-top: 80px; }

/* Kill horizontal margins/padding from Typography children to meet the green edge */
.prose :where(p, h1, h2, h3, h4, h5, h6, ul, ol, blockquote, pre, table, img){
  margin-left: 0 !important;
  margin-right: 0 !important;
  padding-left: 0 !important;
  padding-right: 0 !important;
}

/* Progress bar helpers (scoped) */
.fixed { position: fixed; }
.top-0 { top: 0; }
.left-0 { left: 0; }
</style>
