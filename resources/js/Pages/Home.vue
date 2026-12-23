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
      tickerInterval: null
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
    }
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
    }
  },
  mounted() {
    this.startAutoPlay()
    this.startTicker()
  },
  beforeUnmount() {
    this.stopAutoPlay()
    this.stopTicker()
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
      class="full-bleed mb-2"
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

        <!-- Top-Right Slide Counter + Pause/Play -->
        <div
          v-if="banners.length > 1"
          class="absolute top-3 right-3 sm:top-4 sm:right-4 z-20 flex items-center gap-1.5"
        >
          <span class="px-2.5 py-1 rounded-full bg-black/50 backdrop-blur-md text-white text-[11px] sm:text-xs font-medium tracking-wide border border-white/15">
            {{ currentSlide + 1 }} / {{ banners.length }}
          </span>
          <button
            type="button"
            @click.stop="togglePause"
            class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-black/50 hover:bg-black/75 backdrop-blur-md text-white grid place-items-center transition-colors border border-white/15 focus-bangla"
            :aria-label="isPaused ? 'স্লাইডার চালু করুন' : 'স্লাইডার থামান'"
            :title="isPaused ? 'চালু করুন' : 'থামান'"
          >
            <svg v-if="!isPaused" class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M6 4h4v16H6V4zm8 0h4v16h-4V4z" />
            </svg>
            <svg v-else class="w-3.5 h-3.5 ml-0.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M8 5v14l11-7z" />
            </svg>
          </button>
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

    <!-- Latest Blog Posts -->
    <section class="py-10 sm:py-14">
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

      <div v-if="latest_posts?.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
        <PostCard
          v-for="post in latest_posts"
          :key="post.id"
          :post="post"
        />
      </div>
      <div v-else class="text-center py-12 rounded-2xl border border-dashed border-stone-300 bg-white/60">
        <p class="text-muted text-sm font-sans">এখনও কোনো পোস্ট প্রকাশিত হয়নি।</p>
      </div>
    </section>

    <!-- Latest Books -->
    <section class="rounded-2xl bg-white/80 border border-stone-200/80 shadow-sm p-5 sm:p-8 my-2">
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

      <div v-if="latest_books?.length" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-5">
        <BookCard
          v-for="book in latest_books"
          :key="book.id"
          :book="book"
        />
      </div>
      <div v-else class="text-center py-10">
        <p class="text-muted text-sm font-sans">এখনও কোনো বই প্রকাশিত হয়নি।</p>
      </div>
    </section>

    <!-- Author Section -->
    <section
      v-if="authorDetails && authorDetails.name"
      class="py-10 sm:py-14"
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
    <section class="py-10 sm:py-12">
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
</style>
