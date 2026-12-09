<script setup>
import { Link } from '@inertiajs/vue3'
</script>

<template>
  <div class="min-h-screen bg-transparent relative z-[1] flex flex-col items-center justify-center px-4 py-10">
    <div class="w-full max-w-[440px]">
      <!-- Brand Emblem & Title -->
      <div class="text-center mb-7">
        <Link href="/" class="inline-flex flex-col items-center no-underline group focus-bangla rounded-xl p-1">
          <img
            v-if="$page.props.brand?.logo"
            :src="$page.props.brand.logo"
            :alt="$page.props.settings?.site_name || 'Writer'"
            class="h-12 w-auto object-contain mb-3"
          />
          <div
            v-else
            class="w-14 h-14 bg-zinc-900 text-white rounded-2xl flex items-center justify-center shadow-md shadow-stone-400/30 border border-stone-700/40 group-hover:bg-black transition-colors duration-200 mb-3"
          >
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
            </svg>
          </div>
          <h1 class="text-2xl font-bold text-ink heading-bangla tracking-tight">
            {{ $page.props.settings?.site_name || 'Writer' }}
          </h1>
          <p v-if="$page.props.settings?.tagline" class="text-sm text-muted mt-1 font-sans">
            {{ $page.props.settings.tagline }}
          </p>
        </Link>
      </div>

      <!-- Paper-elevated Card -->
      <div class="bg-white/95 backdrop-blur-sm rounded-2xl border border-stone-200/90 shadow-[0_14px_38px_-12px_rgba(28,25,23,0.14),0_2px_8px_-2px_rgba(28,25,23,0.06)] overflow-hidden">
        <div class="h-1 w-full bg-zinc-900" />
        <div class="px-6 py-7 sm:px-8 sm:py-8">
          <slot />
        </div>
      </div>

      <!-- Footer Links -->
      <div class="text-center mt-6 flex flex-wrap items-center justify-center gap-3 text-sm font-sans">
        <Link href="/" class="text-muted hover:text-ink transition-colors font-medium">
          ← মূল পাতা
        </Link>
        <span class="text-stone-300">·</span>
        <Link href="/login" class="text-muted hover:text-zinc-900 transition-colors font-medium">লগইন</Link>
        <span class="text-stone-300">·</span>
        <Link href="/register" class="text-muted hover:text-zinc-900 transition-colors font-medium">নিবন্ধন</Link>
      </div>
    </div>
  </div>
</template>
