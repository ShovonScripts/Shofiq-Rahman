<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  seo: { type: Object, required: true },
})

const form = useForm({
  meta_title: props.seo.meta_title || '',
  meta_description: props.seo.meta_description || '',
  meta_keywords: props.seo.meta_keywords || '',
  meta_image: props.seo.meta_image || '',
  google_analytics_id: props.seo.google_analytics_id || '',
  google_tag_manager_id: props.seo.google_tag_manager_id || '',
  google_site_verification: props.seo.google_site_verification || '',
  bing_site_verification: props.seo.bing_site_verification || '',
  yandex_site_verification: props.seo.yandex_site_verification || '',
  facebook_pixel_id: props.seo.facebook_pixel_id || '',
  facebook_app_id: props.seo.facebook_app_id || '',
  twitter_handle: props.seo.twitter_handle || '',
})

const submit = () => {
  form.patch('/dashboard/seo', { preserveScroll: true })
}

const pages = [
  { name: 'Home', route: '/' },
  { name: 'Blog', route: '/blog' },
  { name: 'Books', route: '/books' },
  { name: 'About', route: '/about' },
  { name: 'Contact', route: '/contact' },
]
</script>

<template>
  <Head title="SEO Manager" />

  <div class="py-4 sm:py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <nav class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1.5">
          <Link :href="route('dashboard')" class="hover:text-gray-900 transition-colors">Dashboard</Link>
          <span>/</span>
          <span class="text-gray-900">SEO Manager</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">SEO Manager</h1>
        <p class="text-sm text-gray-500 mt-0.5">Configure global metadata, verification tags, Open Graph, and analytics.</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <a
          href="/sitemap.xml"
          target="_blank"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
        >
          Sitemap ↗
        </a>
        <Link
          href="/dashboard/seo/analyze"
          class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium transition-colors"
        >
          Analyze Health
        </Link>
      </div>
    </div>

    <!-- Flash -->
    <div v-if="$page.props.flash?.success" class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium flex items-center gap-2.5">
      <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      <span>{{ $page.props.flash.success }}</span>
    </div>

    <form @submit.prevent="submit" class="space-y-6">
      <!-- Global Meta -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
          <h2 class="text-sm font-semibold text-gray-900">Global Meta Tags</h2>
          <p class="text-xs text-gray-500 mt-0.5">Default title, description, keywords, and Open Graph image for pages without overrides.</p>
        </div>
        <div class="p-5 sm:p-6 space-y-5">
          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label for="meta_title" class="text-sm font-medium text-gray-700">Default Meta Title</label>
              <span class="text-xs text-gray-400 tabular-nums">{{ form.meta_title.length }}/70</span>
            </div>
            <input
              id="meta_title"
              v-model="form.meta_title"
              type="text"
              maxlength="70"
              class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
              placeholder="e.g. Shofiq Rahman | Writer & Publisher"
            />
            <p v-if="form.errors.meta_title" class="text-xs text-red-600 mt-1">{{ form.errors.meta_title }}</p>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label for="meta_description" class="text-sm font-medium text-gray-700">Default Meta Description</label>
              <span class="text-xs text-gray-400 tabular-nums">{{ form.meta_description.length }}/160</span>
            </div>
            <textarea
              id="meta_description"
              v-model="form.meta_description"
              rows="3"
              maxlength="160"
              class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
              placeholder="Brief summary for search engine results"
            ></textarea>
            <p v-if="form.errors.meta_description" class="text-xs text-red-600 mt-1">{{ form.errors.meta_description }}</p>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label for="meta_keywords" class="block text-sm font-medium text-gray-700 mb-1.5">Meta Keywords</label>
              <input
                id="meta_keywords"
                v-model="form.meta_keywords"
                type="text"
                maxlength="255"
                class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
                placeholder="bangla literature, books, poetry"
              />
              <p v-if="form.errors.meta_keywords" class="text-xs text-red-600 mt-1">{{ form.errors.meta_keywords }}</p>
            </div>
            <div>
              <label for="meta_image" class="block text-sm font-medium text-gray-700 mb-1.5">Default OG Image URL</label>
              <input
                id="meta_image"
                v-model="form.meta_image"
                type="url"
                maxlength="500"
                class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
                placeholder="https://example.com/images/og-default.jpg"
              />
              <p class="text-xs text-gray-400 mt-1">Recommended: 1200×630px.</p>
              <p v-if="form.errors.meta_image" class="text-xs text-red-600 mt-1">{{ form.errors.meta_image }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Analytics & Verification -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
          <h2 class="text-sm font-semibold text-gray-900">Analytics & Verification</h2>
          <p class="text-xs text-gray-500 mt-0.5">Tracking IDs and search engine site ownership meta codes.</p>
        </div>
        <div class="p-5 sm:p-6 space-y-5">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label for="google_analytics_id" class="block text-sm font-medium text-gray-700 mb-1.5">Google Analytics ID</label>
              <input id="google_analytics_id" v-model="form.google_analytics_id" type="text" placeholder="G-XXXXXXXXXX" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
              <p v-if="form.errors.google_analytics_id" class="text-xs text-red-600 mt-1">{{ form.errors.google_analytics_id }}</p>
            </div>
            <div>
              <label for="google_tag_manager_id" class="block text-sm font-medium text-gray-700 mb-1.5">Google Tag Manager ID</label>
              <input id="google_tag_manager_id" v-model="form.google_tag_manager_id" type="text" placeholder="GTM-XXXXXXX" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
              <p v-if="form.errors.google_tag_manager_id" class="text-xs text-red-600 mt-1">{{ form.errors.google_tag_manager_id }}</p>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label for="google_site_verification" class="block text-sm font-medium text-gray-700 mb-1.5">Google Verification</label>
              <input id="google_site_verification" v-model="form.google_site_verification" type="text" placeholder="Verification code" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
              <p v-if="form.errors.google_site_verification" class="text-xs text-red-600 mt-1">{{ form.errors.google_site_verification }}</p>
            </div>
            <div>
              <label for="bing_site_verification" class="block text-sm font-medium text-gray-700 mb-1.5">Bing Verification</label>
              <input id="bing_site_verification" v-model="form.bing_site_verification" type="text" placeholder="Verification code" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
              <p v-if="form.errors.bing_site_verification" class="text-xs text-red-600 mt-1">{{ form.errors.bing_site_verification }}</p>
            </div>
            <div>
              <label for="yandex_site_verification" class="block text-sm font-medium text-gray-700 mb-1.5">Yandex Verification</label>
              <input id="yandex_site_verification" v-model="form.yandex_site_verification" type="text" placeholder="Verification code" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
              <p v-if="form.errors.yandex_site_verification" class="text-xs text-red-600 mt-1">{{ form.errors.yandex_site_verification }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Social & Open Graph -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
          <h2 class="text-sm font-semibold text-gray-900">Social & Open Graph</h2>
          <p class="text-xs text-gray-500 mt-0.5">Metadata for Facebook, X/Twitter, and link sharing previews.</p>
        </div>
        <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label for="facebook_app_id" class="block text-sm font-medium text-gray-700 mb-1.5">Facebook App ID</label>
            <input id="facebook_app_id" v-model="form.facebook_app_id" type="text" placeholder="123456789012345" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
            <p v-if="form.errors.facebook_app_id" class="text-xs text-red-600 mt-1">{{ form.errors.facebook_app_id }}</p>
          </div>
          <div>
            <label for="facebook_pixel_id" class="block text-sm font-medium text-gray-700 mb-1.5">Facebook Pixel ID</label>
            <input id="facebook_pixel_id" v-model="form.facebook_pixel_id" type="text" placeholder="123456789012345" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
            <p v-if="form.errors.facebook_pixel_id" class="text-xs text-red-600 mt-1">{{ form.errors.facebook_pixel_id }}</p>
          </div>
          <div>
            <label for="twitter_handle" class="block text-sm font-medium text-gray-700 mb-1.5">Twitter/X Handle</label>
            <input id="twitter_handle" v-model="form.twitter_handle" type="text" placeholder="@username" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
            <p v-if="form.errors.twitter_handle" class="text-xs text-red-600 mt-1">{{ form.errors.twitter_handle }}</p>
          </div>
        </div>
      </div>

      <!-- Page Preview Table -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
          <h2 class="text-sm font-semibold text-gray-900">Key Page Preview</h2>
          <p class="text-xs text-gray-500 mt-0.5">Expected titles and descriptions rendered on primary public routes.</p>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50/80">
              <tr>
                <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Page</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Expected Title</th>
                <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Expected Description</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="p in pages" :key="p.name" class="hover:bg-gray-50/60">
                <td class="px-5 py-3 whitespace-nowrap">
                  <a :href="p.route" target="_blank" class="text-sm font-medium text-gray-900 hover:underline">{{ p.name }} ↗</a>
                </td>
                <td class="px-5 py-3 text-sm text-gray-700">
                  {{ p.name === 'Home' ? (form.meta_title || seo.meta_title || 'Site Title') : `${p.name} — ${form.meta_title || seo.meta_title || 'Site Title'}` }}
                </td>
                <td class="px-5 py-3 text-xs text-gray-500 max-w-sm truncate">
                  {{ form.meta_description || seo.meta_description || 'Site description' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Actions -->
      <div class="flex items-center justify-end">
        <button
          type="submit"
          :disabled="form.processing"
          class="inline-flex items-center gap-2 px-6 py-2.5 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium disabled:opacity-50 transition-colors"
        >
          <svg v-if="form.processing" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
          <span>{{ form.processing ? 'Saving...' : 'Save SEO Settings' }}</span>
        </button>
      </div>
    </form>
  </div>
</template>
