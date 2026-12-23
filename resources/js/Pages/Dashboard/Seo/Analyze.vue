<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

defineProps({
  missingMetaPosts: { type: Array, default: () => [] },
  missingMetaBooks: { type: Array, default: () => [] },
  shortPosts: { type: Array, default: () => [] },
  stats: {
    type: Object,
    default: () => ({ totalPosts: 0, totalBooks: 0, goodMetaPosts: 0, goodMetaBooks: 0 }),
  },
})
</script>

<template>
  <Head title="SEO Analysis" />

  <div class="py-4 sm:py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <nav class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1.5">
          <Link :href="route('dashboard')" class="hover:text-gray-900 transition-colors">Dashboard</Link>
          <span>/</span>
          <Link href="/dashboard/seo" class="hover:text-gray-900 transition-colors">SEO Manager</Link>
          <span>/</span>
          <span class="text-gray-900">Analyze</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">SEO Analysis</h1>
        <p class="text-sm text-gray-500 mt-0.5">Identify missing metadata and short posts across published content.</p>
      </div>
      <Link
        href="/dashboard/seo"
        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors shrink-0"
      >
        ← SEO Settings
      </Link>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4">
        <p class="text-xs font-medium text-gray-500">Total Posts</p>
        <p class="text-2xl font-bold text-gray-900 tracking-tight mt-1">{{ stats.totalPosts }}</p>
      </div>
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4">
        <p class="text-xs font-medium text-gray-500">Total Books</p>
        <p class="text-2xl font-bold text-gray-900 tracking-tight mt-1">{{ stats.totalBooks }}</p>
      </div>
      <div class="bg-white rounded-xl border border-emerald-200 shadow-sm px-5 py-4">
        <p class="text-xs font-medium text-emerald-700">Posts with Meta</p>
        <p class="text-2xl font-bold text-emerald-900 tracking-tight mt-1">{{ stats.goodMetaPosts }}</p>
      </div>
      <div class="bg-white rounded-xl border border-emerald-200 shadow-sm px-5 py-4">
        <p class="text-xs font-medium text-emerald-700">Books with Meta</p>
        <p class="text-2xl font-bold text-emerald-900 tracking-tight mt-1">{{ stats.goodMetaBooks }}</p>
      </div>
    </div>

    <!-- Missing Meta: Posts -->
    <div v-if="missingMetaPosts.length" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="px-5 py-3.5 border-b border-red-100 bg-red-50/70 flex items-center justify-between">
        <div>
          <h2 class="text-sm font-semibold text-red-900">Posts Missing SEO Metadata</h2>
          <p class="text-xs text-red-700 mt-0.5">Published posts with empty meta title or description.</p>
        </div>
        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">{{ missingMetaPosts.length }}</span>
      </div>
      <div class="divide-y divide-gray-100">
        <div v-for="p in missingMetaPosts" :key="p.id" class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-gray-50/60">
          <div class="min-w-0">
            <p class="text-sm font-medium text-gray-900 truncate">{{ p.title }}</p>
            <p class="text-xs text-gray-500 font-mono truncate">/lekha/{{ p.slug }}</p>
          </div>
          <Link :href="`/dashboard/posts/${p.id}/edit`" class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 shrink-0">
            Edit
          </Link>
        </div>
      </div>
    </div>

    <!-- Missing Meta: Books -->
    <div v-if="missingMetaBooks.length" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="px-5 py-3.5 border-b border-red-100 bg-red-50/70 flex items-center justify-between">
        <div>
          <h2 class="text-sm font-semibold text-red-900">Books Missing SEO Metadata</h2>
          <p class="text-xs text-red-700 mt-0.5">Published books with empty meta title or description.</p>
        </div>
        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">{{ missingMetaBooks.length }}</span>
      </div>
      <div class="divide-y divide-gray-100">
        <div v-for="b in missingMetaBooks" :key="b.id" class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-gray-50/60">
          <div class="min-w-0">
            <p class="text-sm font-medium text-gray-900 truncate">{{ b.title }}</p>
            <p class="text-xs text-gray-500 font-mono truncate">/books/{{ b.slug }}</p>
          </div>
          <Link :href="`/dashboard/books/${b.id}/edit`" class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 shrink-0">
            Edit
          </Link>
        </div>
      </div>
    </div>

    <!-- Short Content -->
    <div v-if="shortPosts.length" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="px-5 py-3.5 border-b border-amber-100 bg-amber-50/70 flex items-center justify-between">
        <div>
          <h2 class="text-sm font-semibold text-amber-900">Thin Content</h2>
          <p class="text-xs text-amber-700 mt-0.5">Posts with fewer than 300 characters of body text.</p>
        </div>
        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">{{ shortPosts.length }}</span>
      </div>
      <div class="divide-y divide-gray-100">
        <div v-for="p in shortPosts" :key="p.id" class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-gray-50/60">
          <div class="min-w-0">
            <p class="text-sm font-medium text-gray-900 truncate">{{ p.title }}</p>
            <p class="text-xs text-gray-500 font-mono truncate">/lekha/{{ p.slug }}</p>
          </div>
          <Link :href="`/dashboard/posts/${p.id}/edit`" class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 shrink-0">
            Edit
          </Link>
        </div>
      </div>
    </div>

    <!-- All Good -->
    <div
      v-if="!missingMetaPosts.length && !missingMetaBooks.length && !shortPosts.length"
      class="bg-white rounded-xl border border-gray-200 shadow-sm p-12 text-center"
    >
      <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      </div>
      <h3 class="text-base font-semibold text-gray-900">Everything looks healthy</h3>
      <p class="text-sm text-gray-500 mt-1">All published posts and books have SEO metadata configured.</p>
    </div>
  </div>
</template>
