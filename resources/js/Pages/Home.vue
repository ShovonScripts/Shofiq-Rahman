<!-- resources/js/Pages/Home.vue -->
<script>
import AppLayout from '@/Layouts/AppLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
import MarkdownIt from 'markdown-it'
import DOMPurify from 'dompurify'
import PostCard from '@/Components/PostCard.vue'
import BookCard from '@/Components/BookCard.vue'
import FacebookFollowCard from '@/Components/FacebookFollowCard.vue'

const md = new MarkdownIt({ html:false, linkify:true, breaks:true })

export default {
  name: 'Home',
  layout: AppLayout,
  components: { Head, Link, PostCard, BookCard, FacebookFollowCard },
  props: {
    banners: Array,
    latest_posts: Array,
    latest_books: Array,
    author: Object,
    latest_updates: { type: Array, default: () => [] },
    genres: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
  },
  data() {
    return {
      currentSlide: 0,
      autoPlay: null,
      isPaused: false,
      isHovered: false,
      slideDuration: 5500,
      progressKey: 0,
      touchStartX: 0,
      touchDeltaX: 0,
      currentTickerIndex: 0,
      tickerInterval: null,
      revealObserver: null,
    }
  },
  computed: {
    bioHtml() {
      return DOMPurify.sanitize(md.render(this.author?.bio || ''))
    },
    authorDetails() {
      return this.author || {}
    },
    tickerItems() {
      const genres = (this.genres || []).map(g => ({
        type: 'genre',
        ...g,
        url: g.url || `/blog?genre=${g.slug}`
      }))
      const categories = (this.categories || []).map(c => ({
        type: 'category',
        ...c,
        url: c.url || `/category/${c.slug}`
      }))
      return [...genres, ...categories]
    },
    currentTickerItem() {
      if (this.tickerItems.length === 0) return null
      return this.tickerItems[this.currentTickerIndex]
    },
    leadPost() {
      return this.latest_posts?.length ? this.latest_posts[0] : null
    },
    secondaryPosts() {
      return this.latest_posts?.length > 1 ? this.latest_posts.slice(1, 5) : []
    },
  },
  methods: {
    nextSlide() {
      if (!this.banners || this.banners.length === 0) return
      this.currentSlide = (this.currentSlide + 1) % this.banners.length
      this.progressKey++
      this.restartAutoPlay()
    },
    prevSlide() {
      if (!this.banners || this.banners.length === 0) return
      this.currentSlide = (this.currentSlide - 1 + this.banners.length) % this.banners.length
      this.progressKey++
      this.restartAutoPlay()
    },
    goToSlide(index) {
      if (index === this.currentSlide) return
      this.currentSlide = index
      this.progressKey++
      this.restartAutoPlay()
    },
    togglePause() {
      this.isPaused = !this.isPaused
      if (this.isPaused) {
        this.stopAutoPlay()
      } else {
        this.progressKey++
        this.startAutoPlay()
      }
    },
    onSliderEnter() {
      this.isHovered = true
      this.stopAutoPlay()
    },
    onSliderLeave() {
      this.isHovered = false
      if (!this.isPaused) {
        this.progressKey++
        this.startAutoPlay()
      }
    },
    onTouchStart(e) {
      this.touchStartX = e.touches?.[0]?.clientX ?? 0
      this.touchDeltaX = 0
    },
    onTouchMove(e) {
      if (!this.touchStartX) return
      this.touchDeltaX = (e.touches?.[0]?.clientX ?? 0) - this.touchStartX
    },
    onTouchEnd() {
      if (Math.abs(this.touchDeltaX) > 45) {
        if (this.touchDeltaX < 0) this.nextSlide()
        else this.prevSlide()
      }
      this.touchStartX = 0
      this.touchDeltaX = 0
    },
    startAutoPlay() {
      this.stopAutoPlay()
      if (!this.isPaused && !this.isHovered && this.banners && this.banners.length > 1) {
        this.autoPlay = setInterval(() => {
          this.currentSlide = (this.currentSlide + 1) % this.banners.length
          this.progressKey++
        }, this.slideDuration)
      }
    },
    restartAutoPlay() {
      if (!this.isPaused && !this.isHovered) {
        this.startAutoPlay()
      }
    },
    stopAutoPlay() {
      if (this.autoPlay) {
        clearInterval(this.autoPlay)
        this.autoPlay = null
      }
    },
    nextTickerItem() {
      if (this.tickerItems.length === 0) return
      this.currentTickerIndex = (this.currentTickerIndex + 1) % this.tickerItems.length
    },
    startTicker() {
      if (this.tickerItems.length > 0) {
        this.tickerInterval = setInterval(() => {
          this.nextTickerItem()
        }, 3000)
      }
    },
    stopTicker() {
      if (this.tickerInterval) {
        clearInterval(this.tickerInterval)
        this.tickerInterval = null
      }
    },
    setupScrollReveal() {
      if (typeof window === 'undefined') return
      const els = this.$el?.querySelectorAll?.('.reveal-section') || []
      if (!els.length) return
      const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches
      if (reduced || !('IntersectionObserver' in window)) {
        els.forEach((el) => el.classList.add('is-visible'))
        return
      }
      this.revealObserver = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-visible')
              this.revealObserver?.unobserve(entry.target)
            }
          })
        },
        { threshold: 0.1, rootMargin: '0px 0px -40px 0px' }
      )
      els.forEach((el) => this.revealObserver.observe(el))
    }
  },
  mounted() {
    this.startAutoPlay()
    this.startTicker()
    this.$nextTick(() => this.setupScrollReveal())
  },
  beforeUnmount() {
    this.stopAutoPlay()
    this.stopTicker()
    if (this.revealObserver) {
      this.revealObserver.disconnect()
      this.revealObserver = null
    }
  }
}
</script>

<template>
  <div>
    <Head>
      <title>{{ $page.props.settings?.site_name || 'Writer' }}</title>
      <meta name="description" :content="`${$page.props.settings?.site_name || 'Writer'} — বাংলা সাহিত্যের সমৃদ্ধ সংগ্রহ। শিশুসাহিত্য, প্রবন্ধ ও সমকালীন রচনা।`" />
    </Head>

    <!-- =========================
         Hero Carousel (Interactive & Accessible)
         ========================= -->
    <section
      v-if="banners && banners.length > 0"
      class="full-bleed mb-2 hero-enter"
      role="region"
      aria-roledescription="carousel"
      aria-label="প্রধান স্লাইডার"
      tabindex="0"
      @mouseenter="onSliderEnter"
      @mouseleave="onSliderLeave"
      @keydown.left.prevent="prevSlide"
      @keydown.right.prevent="nextSlide"
      @touchstart.passive="onTouchStart"
      @touchmove.passive="onTouchMove"
      @touchend="onTouchEnd"
    >
      <div class="group relative overflow-hidden rounded-xl md:rounded-2xl shadow-md md:shadow-lg border border-stone-200/80 bg-zinc-900">
        <!-- Slides -->
        <div class="relative banner-aspect overflow-hidden">
          <div
            v-for="(banner, index) in banners"
            :key="banner.id"
            class="absolute inset-0 w-full h-full transition-all duration-700 ease-out"
            :class="currentSlide === index ? 'opacity-100 z-10 pointer-events-auto' : 'opacity-0 z-0 pointer-events-none'"
          >
            <component
              :is="banner.link ? 'a' : 'div'"
              :href="banner.link || undefined"
              class="block w-full h-full relative"
            >
              <img
                :src="banner.image_url"
                :alt="banner.title || `স্লাইড ${index + 1}`"
                class="w-full h-full object-cover object-center transition-transform duration-[5500ms] ease-out"
                :class="currentSlide === index && !isPaused && !isHovered ? 'scale-[1.03]' : 'scale-100'"
                loading="eager"
                fetchpriority="high"
                decoding="async"
              />
              <!-- Subtle bottom gradient for legibility -->
              <div
                class="absolute inset-x-0 bottom-0 h-24 sm:h-32 bg-gradient-to-t from-black/65 via-black/25 to-transparent pointer-events-none"
              />
              <div
                v-if="banner.title"
                class="absolute bottom-8 sm:bottom-10 left-4 sm:left-8 right-16 z-10 pointer-events-none"
              >
                <h2 class="text-lg sm:text-2xl md:text-3xl font-bold text-white heading-bangla drop-shadow">
                  {{ banner.title }}
                </h2>
              </div>
            </component>
          </div>
        </div>

        <!-- Previous Button (z-20 so always clickable!) -->
        <button
          v-if="banners.length > 1"
          type="button"
          @click.stop="prevSlide"
          class="absolute left-2.5 sm:left-4 top-1/2 -translate-y-1/2 z-20 w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-black/45 hover:bg-black/75 backdrop-blur-md text-white grid place-items-center border border-white/20 shadow-lg transition-all duration-200 hover:scale-105 active:scale-95 focus-bangla"
          aria-label="আগের ছবি দেখুন"
        >
          <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
          </svg>
        </button>

        <!-- Next Button (z-20 so always clickable!) -->
        <button
          v-if="banners.length > 1"
          type="button"
          @click.stop="nextSlide"
          class="absolute right-2.5 sm:right-4 top-1/2 -translate-y-1/2 z-20 w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-black/45 hover:bg-black/75 backdrop-blur-md text-white grid place-items-center border border-white/20 shadow-lg transition-all duration-200 hover:scale-105 active:scale-95 focus-bangla"
          aria-label="পরের ছবি দেখুন"
        >
          <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
          </svg>
        </button>

        <!-- Pill Dots Indicator (z-20 so always clickable!) -->
        <div
          v-if="banners.length > 1"
          class="absolute bottom-3.5 sm:bottom-4 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2 px-3 py-1.5 rounded-full bg-black/35 backdrop-blur-sm border border-white/15"
        >
          <button
            v-for="(banner, index) in banners"
            :key="banner.id"
            type="button"
            @click.stop="goToSlide(index)"
            class="h-2 rounded-full transition-all duration-300 focus-bangla"
            :class="currentSlide === index ? 'w-7 bg-white shadow-sm' : 'w-2 bg-white/55 hover:bg-white/85'"
            :aria-label="`স্লাইড ${index + 1}-এ যান`"
            :aria-current="currentSlide === index ? 'true' : undefined"
          />
        </div>

        <!-- Animated Auto-Play Progress Bar -->
        <div
          v-if="banners.length > 1"
          class="absolute inset-x-0 bottom-0 h-1 bg-white/20 z-20 pointer-events-none"
        >
          <div
            :key="`${progressKey}-${isPaused}-${isHovered}`"
            class="h-full bg-white"
            :class="!isPaused && !isHovered ? 'slider-progress-run' : 'w-0'"
            :style="!isPaused && !isHovered ? { animationDuration: `${slideDuration}ms` } : {}"
          />
        </div>
      </div>
    </section>

    <!-- =========================
         Ticker
         ========================= -->
    <section
      v-if="tickerItems.length > 0"
      class="mt-4 rounded-xl bg-zinc-900 text-white border border-zinc-800 shadow-sm overflow-hidden"
      @mouseenter="stopTicker"
      @mouseleave="startTicker"
    >
      <div class="px-3 sm:px-5">
        <div class="flex items-center py-2.5 sm:py-3 gap-3">
          <div class="flex items-center gap-1.5 shrink-0 bg-white/10 border border-white/15 px-2.5 py-1 rounded-full">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
            <span class="text-[11px] sm:text-xs font-semibold tracking-wide font-sans text-stone-100">বিষয়সমূহ</span>
          </div>

          <div class="flex-1 overflow-hidden">
            <transition name="ticker-fade" mode="out-in">
              <div :key="currentTickerIndex" class="ticker-content">
                <Link
                  v-if="currentTickerItem"
                  :href="currentTickerItem.url"
                  class="inline-flex items-center gap-2 sm:gap-2.5 hover:text-stone-200 transition-colors duration-200 focus-bangla rounded"
                >
                  <span
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium border border-white/20 bg-white/10 text-stone-200 font-sans"
                  >
                    {{ currentTickerItem.type === 'genre' ? 'ধরন' : 'বিভাগ' }}
                  </span>
                  <span class="text-sm sm:text-base font-medium tracking-wide font-sans">{{ currentTickerItem.name }}</span>
                  <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                  </svg>
                </Link>
              </div>
            </transition>
          </div>

          <div class="hidden sm:flex items-center gap-2 ml-2 shrink-0">
            <button
              @click="nextTickerItem"
              class="p-1 rounded-full hover:bg-white/15 text-stone-300 hover:text-white transition-colors duration-200 focus-bangla"
              aria-label="পরবর্তী বিষয়"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
              </svg>
            </button>
            <div class="hidden md:flex items-center gap-1">
              <div
                v-for="(item, index) in tickerItems"
                :key="item.id"
                class="h-1.5 rounded-full transition-all duration-300"
                :class="currentTickerIndex === index ? 'w-4 bg-white' : 'w-1.5 bg-white/30'"
              />
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Latest Blog Posts (Zero-orphan editorial lead + 2x2 grid) -->
    <section class="py-10 sm:py-14 reveal-section">
      <div class="flex items-end justify-between gap-4 mb-6 sm:mb-8 pb-3 border-b border-stone-200/80">
        <div>
          <p class="text-[11px] font-semibold uppercase tracking-widest text-muted font-sans mb-1">সাম্প্রতিক</p>
          <h2 class="heading-bangla text-2xl sm:text-3xl">সর্বশেষ রচনা</h2>
        </div>
        <Link
          href="/blog"
          class="inline-flex items-center text-sm text-zinc-900 hover:text-black font-medium transition-colors duration-200 group font-sans focus-bangla rounded shrink-0"
        >
          সব রচনা দেখুন
          <svg class="w-4 h-4 ml-1 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
          </svg>
        </Link>
      </div>

      <div v-if="leadPost" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <!-- Featured Lead Post -->
        <article class="lg:col-span-6 group flex flex-col overflow-hidden rounded-2xl bg-white border border-stone-200/80 shadow-sm hover:shadow-md hover:border-stone-300 transition-all duration-200">
          <Link :href="`/lekha/${leadPost.slug}`" class="block aspect-[16/10] lg:aspect-auto lg:flex-1 lg:min-h-[320px] overflow-hidden bg-stone-100 relative">
            <img
              v-if="leadPost.cover_url"
              :src="leadPost.cover_url"
              :alt="leadPost.title"
              class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500"
              loading="lazy"
            />
            <div v-else class="w-full h-full bg-gradient-to-br from-stone-100 via-[#f6f1e7] to-stone-200/70 flex flex-col items-center justify-center p-8 text-center">
              <span class="font-serif text-6xl sm:text-7xl font-bold text-stone-300 select-none leading-none mb-3">“</span>
              <p class="font-serif text-lg sm:text-xl font-semibold text-stone-600 max-w-sm leading-relaxed line-clamp-3">
                {{ leadPost.title }}
              </p>
              <span class="mt-4 w-10 h-px bg-stone-300"></span>
            </div>
          </Link>
          <div class="p-5 sm:p-7 flex flex-col shrink-0">
            <div class="flex items-center gap-2 mb-3 font-sans">
              <span class="px-2.5 py-0.5 rounded-full bg-zinc-900 text-white text-[11px] font-semibold">সর্বশেষ</span>
              <span v-if="leadPost.date" class="text-xs text-muted">{{ leadPost.date }}</span>
            </div>
            <h3 class="heading-bangla text-xl sm:text-2xl font-bold text-ink mb-2.5 group-hover:underline leading-snug">
              <Link :href="`/lekha/${leadPost.slug}`">{{ leadPost.title }}</Link>
            </h3>
            <p v-if="leadPost.excerpt" class="text-sm sm:text-[15px] text-muted leading-relaxed-bangla line-clamp-4 font-sans">
              {{ leadPost.excerpt }}
            </p>
            <Link
              :href="`/lekha/${leadPost.slug}`"
              class="inline-flex items-center gap-1.5 mt-5 text-sm font-semibold text-zinc-900 hover:text-black font-sans group/lead self-start"
            >
              <span>সম্পূর্ণ পড়ুন</span>
              <svg class="w-4 h-4 transform group-hover/lead:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
              </svg>
            </Link>
          </div>
        </article>

        <!-- Secondary 4 Posts (2x2 Grid) -->
        <div v-if="secondaryPosts.length" class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
          <PostCard
            v-for="post in secondaryPosts"
            :key="post.id"
            :post="post"
          />
        </div>
      </div>
      <div v-else class="text-center py-12 rounded-2xl border border-dashed border-stone-300 bg-white/60">
        <p class="text-muted text-sm font-sans">এখনও কোনো পোস্ট প্রকাশিত হয়নি।</p>
      </div>
    </section>

    <!-- Latest Books (Smooth Infinite Marquee) -->
    <section class="reveal-section rounded-2xl bg-white/80 border border-stone-200/80 shadow-sm p-5 sm:p-8 my-2 overflow-hidden">
      <div class="flex items-end justify-between gap-4 mb-6 sm:mb-8 pb-3 border-b border-stone-200/80">
        <div>
          <p class="text-[11px] font-semibold uppercase tracking-widest text-muted font-sans mb-1">গ্রন্থাবলি</p>
          <h2 class="heading-bangla text-2xl sm:text-3xl">প্রকাশিত বইসমূহ</h2>
        </div>
        <Link
          href="/books"
          class="inline-flex items-center text-sm text-zinc-900 hover:text-black font-medium transition-colors duration-200 group font-sans focus-bangla rounded shrink-0"
        >
          সব বই দেখুন
          <svg class="w-4 h-4 ml-1 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
          </svg>
        </Link>
      </div>

      <div v-if="latest_books?.length" class="books-marquee-viewport">
        <div
          class="books-marquee-track"
          :class="{ 'is-single': latest_books.length < 3 }"
        >
          <div class="books-marquee-group">
            <div
              v-for="book in latest_books"
              :key="`m1-${book.id}`"
              class="books-marquee-item"
            >
              <BookCard :book="book" />
            </div>
          </div>
          <!-- Seamless duplicate track -->
          <div v-if="latest_books.length >= 3" class="books-marquee-group" aria-hidden="true">
            <div
              v-for="book in latest_books"
              :key="`m2-${book.id}`"
              class="books-marquee-item"
            >
              <BookCard :book="book" />
            </div>
          </div>
        </div>
      </div>
      <div v-else class="text-center py-10">
        <p class="text-muted text-sm font-sans">এখনও কোনো বই প্রকাশিত হয়নি।</p>
      </div>
    </section>

    <!-- Author Section -->
    <section
      v-if="authorDetails && authorDetails.name"
      class="py-10 sm:py-14 reveal-section"
    >
      <div class="rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-0 items-stretch">
          <!-- Author Image -->
          <div class="lg:col-span-1 bg-stone-100">
            <img
              v-if="authorDetails?.photo"
              :src="authorDetails.photo"
              :alt="authorDetails.name"
              class="w-full h-full max-h-[340px] lg:max-h-none object-cover object-top"
              loading="lazy"
            >
            <div
              v-else
              class="w-full aspect-square bg-gradient-to-br from-zinc-100 to-stone-200 flex items-center justify-center"
            >
              <div class="text-center p-6">
                <div
                  class="w-16 h-16 sm:w-20 sm:h-20 bg-zinc-900 rounded-full flex items-center justify-center text-white text-xl sm:text-2xl font-bold mx-auto mb-3"
                >
                  {{ authorDetails.name.charAt(0) }}
                </div>
                <h3 class="text-base sm:text-lg font-bold text-ink heading-bangla">
                  {{ authorDetails.name }}
                </h3>
              </div>
            </div>
          </div>

          <!-- Author Bio -->
          <div class="lg:col-span-3 flex flex-col">
            <header class="px-5 sm:px-8 pt-6 pb-4 border-b border-stone-100 flex flex-wrap items-end justify-between gap-3">
              <div>
                <p class="text-[11px] font-semibold uppercase tracking-widest text-muted font-sans mb-1">লেখক পরিচিতি</p>
                <h2 class="heading-bangla text-2xl sm:text-3xl">
                  {{ authorDetails.name }}
                </h2>
              </div>
              <Link
                href="/about"
                class="text-sm font-medium text-zinc-900 hover:underline font-sans inline-flex items-center gap-1"
              >
                বিস্তারিত পড়ুন →
              </Link>
            </header>

            <article
              v-if="bioHtml"
              class="prose max-w-none text-ink leading-relaxed-bangla px-5 sm:px-8 py-5 sm:py-6"
              v-html="bioHtml"
            />
          </div>
        </div>
      </div>
    </section>

    <!-- Recent Alapcharita Highlights -->
    <section v-if="latest_updates?.length" class="pb-8 sm:pb-10 reveal-section">
      <div class="flex items-end justify-between gap-4 mb-5 pb-3 border-b border-stone-200/80">
        <div>
          <p class="text-[11px] font-semibold uppercase tracking-widest text-muted font-sans mb-1">টুকরো কথা</p>
          <h2 class="heading-bangla text-2xl sm:text-3xl">সাম্প্রতিক আলাপচারিতা</h2>
        </div>
        <Link
          href="/alapcharita"
          class="inline-flex items-center text-sm text-zinc-900 hover:text-black font-medium transition-colors duration-200 group font-sans shrink-0"
        >
          সব দেখুন
          <svg class="w-4 h-4 ml-1 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
          </svg>
        </Link>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
        <Link
          v-for="u in latest_updates"
          :key="u.id"
          :href="`/alapcharita#post-${u.id}`"
          class="group rounded-2xl bg-white border border-stone-200/80 shadow-sm hover:shadow-md hover:border-stone-300 p-5 flex flex-col justify-between gap-3 transition-all duration-200"
        >
          <div class="space-y-2.5">
            <div class="flex items-center justify-between gap-2 text-xs text-muted font-sans">
              <span>{{ u.published_human || '' }}</span>
              <span v-if="u.mood" class="px-2 py-0.5 rounded-full bg-stone-100 text-stone-700 text-[11px] font-medium">
                {{ u.mood }}
              </span>
            </div>
            <p class="text-sm text-gray-800 leading-relaxed line-clamp-3 font-sans whitespace-pre-line">
              {{ u.content }}
            </p>
          </div>
          <span class="text-xs font-medium text-zinc-900 font-sans group-hover:underline">পড়ুন →</span>
        </Link>
      </div>
    </section>

    <!-- Follow me on Facebook -->
    <FacebookFollowCard
      v-if="($page.props.settings?.facebook_card?.enabled ?? true) && $page.props.settings?.social_links?.facebook"
      :url="$page.props.settings?.social_links?.facebook"
      :name="authorDetails?.name || 'সফিক রহমান (Shofiq Rahman)'"
      :eyebrow="$page.props.settings?.facebook_card?.eyebrow || 'Follow me on Facebook'"
      :description="$page.props.settings?.facebook_card?.description || ''"
      :handle="$page.props.settings?.facebook_card?.handle || ''"
      :button-text="$page.props.settings?.facebook_card?.button_text || 'ফেসবুকে ফলো করুন'"
      :photo="authorDetails?.photo || null"
    />

    <!-- CTA -->
    <section class="py-10 sm:py-12 reveal-section">
      <div class="rounded-2xl bg-gradient-to-br from-stone-100 via-white to-stone-50 border border-stone-200/90 shadow-sm">
        <div class="px-5 sm:px-10 py-8 sm:py-10 text-center">
          <p class="text-[11px] font-semibold uppercase tracking-widest text-muted font-sans mb-2">সাহিত্য ভুবন</p>
          <h3 class="heading-bangla text-2xl sm:text-3xl mb-3">আরও সাহিত্যকর্ম এক্সপ্লোর করুন</h3>
          <p class="text-muted mb-6 font-sans text-sm sm:text-base max-w-xl mx-auto">প্রকাশিত বই, সাম্প্রতিক প্রবন্ধ, গল্প ও লেখকের জীবনকথা একসাথে পড়ুন।</p>
          <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <Link href="/books" class="btn-bangla btn-bangla-primary">বই দেখুন</Link>
            <Link href="/blog" class="btn-bangla btn-bangla-secondary">ব্লগ পড়ুন</Link>
            <Link href="/about" class="btn-bangla bg-white border border-stone-300 text-ink hover:bg-stone-50">লেখক সম্পর্কে</Link>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
/* ---------- Banner container aligned cleanly with page width ---------- */
.full-bleed {
  position: relative;
  width: 100%;
  max-width: 100%;
}

/* Ticker Animation */
.ticker-fade-enter-active,
.ticker-fade-leave-active { transition: all 0.5s ease; }
.ticker-fade-enter-from { opacity: 0; transform: translateX(30px); }
.ticker-fade-leave-to { opacity: 0; transform: translateX(-30px); }
.ticker-content { white-space: nowrap; }

/* Banner responsive aspect ratio:
   Mobile: 16:9
   Desktop (md+): 8:3 */
.banner-aspect {
  position: relative;
  aspect-ratio: 16 / 9;
}

@media (min-width: 768px) {
  .banner-aspect {
    aspect-ratio: 8 / 3;
  }
}

@supports not (aspect-ratio: 16 / 9) {
  .banner-aspect::before { content: ''; display: block; padding-bottom: 56.25%; }
  .banner-aspect > * {
    position: absolute; height: 100%; width: 100%;
    top: 0; right: 0; bottom: 0; left: 0;
  }

  @media (min-width: 768px) {
    .banner-aspect::before { padding-bottom: 37.5%; }
  }
}

/* Images */
.banner-aspect img { width: 100%; height: 100%; object-fit: cover; }

/* Auto-play progress bar */
@keyframes sliderProgress {
  from { width: 0%; }
  to { width: 100%; }
}
.slider-progress-run {
  animation-name: sliderProgress;
  animation-timing-function: linear;
  animation-fill-mode: forwards;
}

/* Strong UI ease-out curve for entrances */
.hero-enter {
  animation: heroReveal 560ms cubic-bezier(0.23, 1, 0.32, 1) both;
}
@keyframes heroReveal {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Scroll-triggered section reveal (GPU-only transform + opacity) */
.reveal-section {
  opacity: 0;
  transform: translateY(18px);
  transition:
    opacity 540ms cubic-bezier(0.23, 1, 0.32, 1),
    transform 540ms cubic-bezier(0.23, 1, 0.32, 1);
  will-change: opacity, transform;
}
.reveal-section.is-visible {
  opacity: 1;
  transform: translateY(0);
}

/* Books infinite marquee */
.books-marquee-viewport {
  position: relative;
  overflow: hidden;
  padding-block: 6px;
  margin-inline: -1.25rem;
  padding-inline: 0.75rem;
  -webkit-mask-image: linear-gradient(to right, transparent 0%, black 3%, black 97%, transparent 100%);
  mask-image: linear-gradient(to right, transparent 0%, black 3%, black 97%, transparent 100%);
}
@media (min-width: 640px) {
  .books-marquee-viewport {
    margin-inline: -2rem;
    padding-inline: 0;
    -webkit-mask-image: linear-gradient(to right, transparent 0%, black 4%, black 96%, transparent 100%);
    mask-image: linear-gradient(to right, transparent 0%, black 4%, black 96%, transparent 100%);
  }
}
.books-marquee-track {
  display: flex;
  width: max-content;
  will-change: transform;
  animation: booksMarquee 42s linear infinite;
}
.books-marquee-track.is-single {
  animation: none;
  width: 100%;
  justify-content: center;
}
.books-marquee-group {
  display: flex;
  gap: 0.875rem;
  padding-right: 0.875rem;
}
@media (min-width: 640px) {
  .books-marquee-group {
    gap: 1.25rem;
    padding-right: 1.25rem;
  }
}
.books-marquee-item {
  flex: 0 0 156px;
  width: 156px;
}
@media (min-width: 640px) {
  .books-marquee-item {
    flex: 0 0 210px;
    width: 210px;
  }
}
@media (min-width: 1024px) {
  .books-marquee-item {
    flex: 0 0 225px;
    width: 225px;
  }
}
.books-marquee-viewport:hover .books-marquee-track,
.books-marquee-viewport:focus-within .books-marquee-track {
  animation-play-state: paused;
}
@keyframes booksMarquee {
  from {
    transform: translateX(0);
  }
  to {
    transform: translateX(-50%);
  }
}

/* Accessibility: respect reduced motion */
@media (prefers-reduced-motion: reduce) {
  .hero-enter {
    animation: none;
  }
  .reveal-section {
    opacity: 1;
    transform: none;
    transition: none;
  }
  .books-marquee-viewport {
    overflow-x: auto;
    -webkit-mask-image: none;
    mask-image: none;
  }
  .books-marquee-track {
    animation: none;
  }
  .books-marquee-group[aria-hidden="true"] {
    display: none;
  }
}
</style>
