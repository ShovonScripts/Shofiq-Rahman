<script setup>
import { computed } from 'vue'
import { Head, usePage, Link } from '@inertiajs/vue3'
import MarkdownIt from 'markdown-it'
import DOMPurify from 'dompurify'

const page = usePage()
const profile = computed(() => page.props?.profile || null)
const parser = new MarkdownIt({ html: false, linkify: true, breaks: true })
const md = (t) => (t ? DOMPurify.sanitize(parser.render(t)) : '')

/* Bengali date formatter (handles ISO/YYYY) */
const formatBnDate = (val) => {
  if (!val) return ''
  const s = String(val).trim()
  if (/^\d{4}$/.test(s)) {
    try { return new Intl.NumberFormat('bn-BD').format(Number(s)) } catch { return s }
  }
  const d = new Date(s)
  if (isNaN(d)) return s.replace(/T00:00:00\.0+Z?$/i, '')
  try {
    return new Intl.DateTimeFormat('bn-BD', { year:'numeric', month:'long', day:'numeric' }).format(d)
  } catch { return s.slice(0,10) }
}
</script>

<template>
  <div class="overflow-x-hidden">
    <Head>
      <title>{{ profile?.name || $page.props.settings?.site_name || 'About' }}</title>
      <meta name="description" :content="`লেখকের জীবনী, অর্জন এবং সাহিত্যকর্ম সম্পর্কে জানুন`" />
    </Head>

    <!-- ===== Cover & Avatar ===== -->
    <section v-if="profile" class="pt-2 pb-4">
      <div class="relative w-full h-48 sm:h-64 md:h-80 rounded-2xl bg-stone-200 overflow-hidden shadow-sm border border-stone-200/80">
        <img
          v-if="profile.cover_url"
          :src="profile.cover_url"
          alt="লেখকের কভার ছবি"
          class="absolute inset-0 w-full h-full object-cover object-center"
          loading="lazy"
          decoding="async"
        />
        <div v-else class="absolute inset-0 bg-gradient-to-r from-zinc-900 to-neutral-800" />
      </div>

      <!-- Overlapping Author Portrait -->
      <div class="-mt-14 sm:-mt-16 md:-mt-20 relative z-10 flex justify-center">
        <div class="relative rounded-full p-1 bg-[#f8f5ee] shadow-xl ring-1 ring-stone-300/70">
          <img
            v-if="profile.avatar_url"
            :src="profile.avatar_url"
            :alt="profile.name || 'লেখকের ছবি'"
            class="w-28 h-28 sm:w-32 sm:h-32 md:w-36 md:h-36 rounded-full object-cover object-top bg-stone-100 ring-2 ring-white transition-transform duration-300 ease-out hover:scale-[1.03]"
            loading="eager"
            fetchpriority="high"
            decoding="async"
          />
          <div
            v-else
            class="w-28 h-28 sm:w-32 sm:h-32 md:w-36 md:h-36 rounded-full grid place-items-center bg-zinc-900 ring-2 ring-white"
          >
            <span class="text-white font-bold text-2xl sm:text-3xl font-serif">{{ profile.name?.charAt(0) || 'ল' }}</span>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== Content ===== -->
    <section class="max-w-5xl mx-auto pb-8">
      <div v-if="profile" class="space-y-6 sm:space-y-8">
        <!-- Name + chips -->
        <div class="text-center">
          <h1 class="heading-bangla font-extrabold tracking-tight text-3xl sm:text-4xl leading-tight break-words">
            {{ profile.name }}
          </h1>

          <div class="mt-3 flex flex-wrap justify-center gap-2">
            <span
              v-if="profile.pen_name"
              class="inline-flex items-center bg-zinc-100 text-black px-3 py-1.5 rounded-full text-sm font-sans"
            >
              <svg class="w-4 h-4 mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M16.862 4.487l1.414 1.414-9.9 9.9-2.829.707.707-2.829 9.9-9.9zM19 7l-2-2" />
              </svg>
              {{ profile.pen_name }}
            </span>

            <span
              v-if="profile.date_of_birth || profile.birthdate || profile.birthday || profile.dob"
              class="inline-flex items-center bg-gray-100 text-gray-800 px-3 py-1.5 rounded-full text-sm font-sans"
            >
              {{ formatBnDate(profile.date_of_birth || profile.birthdate || profile.birthday || profile.dob) }}
            </span>

            <span
              v-if="profile.location"
              class="inline-flex items-center bg-gray-100 text-gray-800 px-3 py-1.5 rounded-full text-sm font-sans"
            >
              <svg class="w-4 h-4 mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 11c1.657 0 3-1.343 3-3S13.657 5 12 5s-3 1.343-3 3 1.343 3 3 3z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M19.5 8c0 7.5-7.5 12-7.5 12S4.5 15.5 4.5 8a7.5 7.5 0 1115 0z" />
              </svg>
              {{ profile.location }}
            </span>
          </div>
        </div>

        <!-- Bio -->
        <article v-if="profile.bio_md" class="rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
          <div class="px-5 sm:px-8 py-6 sm:py-8">
            <h2 class="heading-bangla heading-bangla-2 mb-4 sm:mb-6">পরিচিতি</h2>
            <div class="prose max-w-none" v-html="md(profile.bio_md)"></div>
          </div>
        </article>

        <!-- Achievements summary -->
        <article v-if="profile.achievements_summary_md" class="rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
          <div class="px-5 sm:px-8 py-6 sm:py-8">
            <h2 class="heading-bangla heading-bangla-2 mb-4 sm:mb-6">অর্জনের সারসংক্ষেপ</h2>
            <div class="prose max-w-none" v-html="md(profile.achievements_summary_md)"></div>
          </div>
        </article>

        <!-- Achievements list -->
        <section v-if="profile.achievements?.length" class="rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
          <div class="px-5 sm:px-8 py-6 sm:py-8">
            <h2 class="heading-bangla heading-bangla-2 mb-4 sm:mb-6">অর্জনসমূহ</h2>
            <ul class="space-y-6">
              <li
                v-for="a in profile.achievements"
                :key="a.id"
                class="p-5 sm:p-6 rounded-xl border border-gray-200 hover:shadow-md transition-all duration-200 card-bangla-hover"
              >
                <div class="flex items-start justify-between gap-4 mb-3 sm:mb-4">
                  <h3 class="heading-bangla text-xl font-semibold text-ink leading-snug">{{ a.title }}</h3>
                  <span v-if="a.year" class="badge-bangla badge-bangla-primary whitespace-nowrap">
                    {{ formatBnDate(a.year) }}
                  </span>
                </div>

                <div v-if="a.image_path" class="mb-4">
                  <div class="aspect-w-16 aspect-h-9 relative rounded-xl overflow-hidden shadow-sm">
                    <img
                      :src="`/storage/${a.image_path}`"
                      :alt="a.title"
                      class="absolute inset-0 w-full h-full object-cover"
                      loading="lazy"
                      decoding="async"
                    />
                  </div>
                </div>

                <div v-if="a.description_md" class="prose max-w-none" v-html="md(a.description_md)"></div>
              </li>
            </ul>
          </div>
        </section>

        <!-- Life events -->
        <section v-if="profile.events?.length" class="rounded-2xl bg-white border border-stone-200/80 shadow-sm overflow-hidden">
          <div class="px-5 sm:px-8 py-6 sm:py-8">
            <h2 class="heading-bangla heading-bangla-2 mb-4 sm:mb-6">জীবনী</h2>

            <ol class="relative border-s border-gray-200 ps-6 md:ps-8">
              <li v-for="e in profile.events" :key="e.id" class="mb-8 ms-6">
                <span class="absolute -start-3 grid h-6 w-6 place-items-center rounded-full bg-zinc-900 ring-4 ring-white">
                  <svg class="w-3 h-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                  </svg>
                </span>

                <div class="flex flex-wrap items-center gap-3 text-sm text-muted mb-2 font-sans">
                  <span v-if="e.happened_at" class="badge-bangla badge-bangla-muted">{{ formatBnDate(e.happened_at) }}</span>
                  <span v-if="e.location" class="badge-bangla badge-bangla-muted">{{ e.location }}</span>
                </div>

                <h3 class="heading-bangla text-xl font-semibold text-ink mb-3">{{ e.headline }}</h3>

                <div v-if="e.image_path" class="mb-4">
                  <div class="aspect-w-16 aspect-h-9 relative rounded-xl overflow-hidden shadow-sm">
                    <img
                      :src="`/storage/${e.image_path}`"
                      :alt="e.headline"
                      class="absolute inset-0 w-full h-full object-cover"
                      loading="lazy"
                      decoding="async"
                    />
                  </div>
                </div>

                <div v-if="e.description_md" class="prose max-w-none mt-4" v-html="md(e.description_md)"></div>
              </li>
            </ol>
          </div>
        </section>
      </div>

      <!-- Empty state -->
      <div v-else class="rounded-md sm:rounded-xl bg-white border border-gray-100 shadow-sm text-center py-16 px-3 sm:px-8">
        <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
        </svg>
        <h2 class="heading-bangla heading-bangla-2 text-gray-900 mb-3">প্রোফাইল এখনো কনফিগার করা হয়নি</h2>
        <p class="text-muted mb-6 font-sans">অ্যাডমিন প্যানেল থেকে লেখকের প্রোফাইল সেটআপ করুন।</p>
        <Link href="/" class="btn-bangla btn-bangla-primary">হোমপেজে ফিরে যান</Link>
      </div>

      <!-- CTA -->
      <section v-if="profile" class="mt-10 sm:mt-12">
        <div class="rounded-2xl bg-gradient-to-br from-stone-100 via-white to-stone-50 border border-stone-200/90 shadow-sm">
          <div class="px-5 sm:px-10 py-8 text-center">
            <h3 class="heading-bangla text-xl sm:text-2xl mb-3">লেখকের সাহিত্যকর্ম এক্সপ্লোর করুন</h3>
            <p class="text-muted mb-5 font-sans text-sm sm:text-base">বই এবং লেখা পড়ুন</p>
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
              <Link href="/books" class="btn-bangla btn-bangla-primary">বই দেখুন</Link>
              <Link href="/blog" class="btn-bangla btn-bangla-secondary">ব্লগ পড়ুন</Link>
              <Link href="/contact" class="btn-bangla bg-white border border-stone-300 text-ink hover:bg-stone-50">যোগাযোগ করুন</Link>
            </div>
          </div>
        </div>
      </section>
    </section>
  </div>
</template>

<style scoped>
/* Aspect helpers (no plugin) */
.aspect-w-16 { position: relative; }
.aspect-h-9::before { content: ''; display: block; padding-bottom: 56.25%; }
.aspect-h-9 > * { position: absolute; inset: 0; width: 100%; height: 100%; }

/* Keep images tidy */
img { max-width: 100%; height: auto; object-fit: cover; }

/* Timeline border helper */
.relative.border-s { border-left-width: 2px; }
</style>
