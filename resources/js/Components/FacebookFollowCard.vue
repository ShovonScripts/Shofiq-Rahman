<script setup>
defineProps({
  url: {
    type: String,
    default: '',
  },
  name: {
    type: String,
    default: 'সফিক রহমান (Shofiq Rahman)',
  },
  eyebrow: {
    type: String,
    default: 'Follow me on Facebook',
  },
  description: {
    type: String,
    default: 'নতুন বই, লেখালেখি, বইমেলার খবর এবং আমার সাথে সরাসরি যুক্ত থাকতে ফেসবুকে ফলো করুন।',
  },
  handle: {
    type: String,
    default: '@shofiq.rahman.14',
  },
  buttonText: {
    type: String,
    default: 'ফেসবুকে ফলো করুন',
  },
  photo: {
    type: String,
    default: null,
  },
})
</script>

<template>
  <section v-if="url" class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-6 sm:py-8">
    <div class="relative overflow-hidden rounded-2xl bg-white border border-stone-200 shadow-sm">
      <!-- Subtle top accent bar -->
      <div class="h-1 w-full bg-gradient-to-r from-[#1877F2] via-zinc-900 to-[#1877F2]/80" />

      <div class="p-6 sm:p-8 flex flex-col sm:flex-row items-center justify-between gap-6">
        <!-- Left: Facebook Icon / Author Identity -->
        <div class="flex flex-col sm:flex-row items-center text-center sm:text-left gap-4 sm:gap-5">
          <div class="relative shrink-0">
            <img
              v-if="photo"
              :src="photo"
              :alt="name"
              class="w-16 h-16 sm:w-20 sm:h-20 rounded-full object-cover ring-2 ring-stone-200 shadow-sm"
              loading="lazy"
            />
            <div
              v-else
              class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-zinc-900 text-white grid place-items-center text-2xl font-bold ring-2 ring-stone-200 shadow-sm"
            >
              {{ name.charAt(0) }}
            </div>

            <!-- Small Facebook Badge -->
            <span
              class="absolute -bottom-1 -right-1 w-7 h-7 rounded-full bg-[#1877F2] text-white grid place-items-center ring-2 ring-white shadow"
              aria-hidden="true"
            >
              <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
              </svg>
            </span>
          </div>

          <div class="space-y-1">
            <p class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-[#1877F2] font-sans">
              {{ eyebrow }}
            </p>
            <h3 class="heading-bangla text-xl sm:text-2xl font-bold text-ink">
              {{ name }}
            </h3>
            <p v-if="description" class="text-sm text-muted font-sans max-w-md leading-relaxed">
              {{ description }}
            </p>
            <p v-if="handle" class="text-xs text-gray-400 font-sans">{{ handle }}</p>
          </div>
        </div>

        <!-- Right: CTA Button -->
        <a
          :href="url"
          target="_blank"
          rel="noopener noreferrer"
          class="shrink-0 inline-flex items-center justify-center gap-2.5 px-6 py-3 rounded-xl bg-[#1877F2] hover:bg-[#166FE5] text-white text-sm font-semibold shadow-sm hover:shadow transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-[#1877F2] focus:ring-offset-2 font-sans"
        >
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
          </svg>
          <span>{{ buttonText }}</span>
          <svg class="w-4 h-4 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
          </svg>
        </a>
      </div>
    </div>
  </section>
</template>
