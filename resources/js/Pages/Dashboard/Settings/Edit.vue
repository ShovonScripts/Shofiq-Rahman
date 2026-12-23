<script setup>
import { computed, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  form: { type: Object, default: () => ({}) },
  settings: { type: Object, default: () => ({}) },
})

const settings = useForm({
  site_name: props.form?.site_name ?? '',
  tagline: props.form?.tagline ?? '',
  rss_title: props.form?.rss_title ?? '',
  comment_policy: props.form?.comment_policy ?? '',
  mail_from_name: props.form?.mail_from_name ?? '',
  mail_from_address: props.form?.mail_from_address ?? '',
  social_links: {
    facebook: props.form?.social_links?.facebook ?? '',
    twitter: props.form?.social_links?.twitter ?? '',
    youtube: props.form?.social_links?.youtube ?? '',
  },
  facebook_card: {
    enabled: props.form?.facebook_card?.enabled ?? true,
    eyebrow: props.form?.facebook_card?.eyebrow ?? 'Follow me on Facebook',
    description: props.form?.facebook_card?.description ?? 'নতুন বই, লেখালেখি, বইমেলার খবর এবং আমার সাথে সরাসরি যুক্ত থাকতে ফেসবুকে ফলো করুন।',
    handle: props.form?.facebook_card?.handle ?? '@shofiq.rahman.14',
    button_text: props.form?.facebook_card?.button_text ?? 'ফেসবুকে ফলো করুন',
  },
  logo: null,
  favicon: null,
})

const currentLogoUrl = computed(() => props.form?.site_logo_url ?? null)
const currentFaviconUrl = computed(() => props.form?.site_favicon_url ?? null)

const logoPreview = ref(null)
const faviconPreview = ref(null)

const onLogoChange = (e) => {
  const file = e.target.files?.[0]
  settings.logo = file ?? null
  if (logoPreview.value) URL.revokeObjectURL(logoPreview.value)
  logoPreview.value = file ? URL.createObjectURL(file) : null
}

const onFaviconChange = (e) => {
  const file = e.target.files?.[0]
  settings.favicon = file ?? null
  if (faviconPreview.value) URL.revokeObjectURL(faviconPreview.value)
  faviconPreview.value = file ? URL.createObjectURL(file) : null
}

const save = () => {
  settings
    .transform((data) => ({ ...data, _method: 'patch' }))
    .post(route('dashboard.settings.update'), {
      preserveScroll: true,
      forceFormData: true,
      onSuccess: () => {
        if (logoPreview.value) {
          URL.revokeObjectURL(logoPreview.value)
          logoPreview.value = null
        }
        if (faviconPreview.value) {
          URL.revokeObjectURL(faviconPreview.value)
          faviconPreview.value = null
        }
        settings.logo = null
        settings.favicon = null
      },
    })
}

const testEmailForm = useForm({ to: '' })
const sendTestEmail = () => {
  testEmailForm.post(route('dashboard.settings.test'), { preserveScroll: true })
}
</script>

<template>
  <Head title="Site Settings" />

  <div class="py-4 sm:py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <nav class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1.5">
          <Link :href="route('dashboard')" class="hover:text-gray-900 transition-colors">Dashboard</Link>
          <span>/</span>
          <span class="text-gray-900">Settings</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Site Settings</h1>
        <p class="text-sm text-gray-500 mt-0.5">Configure site identity, mail, social profiles, Facebook Follow Card, and branding.</p>
      </div>
    </div>

    <!-- Flash -->
    <div v-if="$page.props.flash?.success" class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium flex items-center gap-2.5">
      <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      <span>{{ $page.props.flash.success }}</span>
    </div>
    <div v-if="$page.props.flash?.error" class="bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-800 font-medium">
      {{ $page.props.flash.error }}
    </div>

    <form @submit.prevent="save" enctype="multipart/form-data" class="space-y-6">
      <!-- Site Information -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
          <h2 class="text-sm font-semibold text-gray-900">Site Information</h2>
          <p class="text-xs text-gray-500 mt-0.5">Core identity and feed metadata.</p>
        </div>
        <div class="p-5 sm:p-6 space-y-5">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label for="site_name" class="block text-sm font-medium text-gray-700 mb-1.5">Site Name <span class="text-red-500">*</span></label>
              <input id="site_name" v-model="settings.site_name" type="text" required class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="Your Website Name" />
              <p v-if="settings.errors.site_name" class="text-xs text-red-600 mt-1">{{ settings.errors.site_name }}</p>
            </div>
            <div>
              <label for="tagline" class="block text-sm font-medium text-gray-700 mb-1.5">Tagline</label>
              <input id="tagline" v-model="settings.tagline" type="text" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="Your website tagline" />
            </div>
            <div>
              <label for="rss_title" class="block text-sm font-medium text-gray-700 mb-1.5">RSS Title <span class="text-red-500">*</span></label>
              <input id="rss_title" v-model="settings.rss_title" type="text" required class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="RSS Feed Title" />
              <p v-if="settings.errors.rss_title" class="text-xs text-red-600 mt-1">{{ settings.errors.rss_title }}</p>
            </div>
          </div>

          <div>
            <label for="comment_policy" class="block text-sm font-medium text-gray-700 mb-1.5">Comment Policy</label>
            <textarea id="comment_policy" v-model="settings.comment_policy" rows="3" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="Guidelines shown to readers before commenting"></textarea>
          </div>
        </div>
      </div>

      <!-- Mail Configuration -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
          <h2 class="text-sm font-semibold text-gray-900">Mail Configuration</h2>
          <p class="text-xs text-gray-500 mt-0.5">Default sender identity for outgoing notifications and replies.</p>
        </div>
        <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label for="mail_from_name" class="block text-sm font-medium text-gray-700 mb-1.5">Mail From Name <span class="text-red-500">*</span></label>
            <input id="mail_from_name" v-model="settings.mail_from_name" type="text" required class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="Sender Name" />
            <p v-if="settings.errors.mail_from_name" class="text-xs text-red-600 mt-1">{{ settings.errors.mail_from_name }}</p>
          </div>
          <div>
            <label for="mail_from_address" class="block text-sm font-medium text-gray-700 mb-1.5">Mail From Address <span class="text-red-500">*</span></label>
            <input id="mail_from_address" v-model="settings.mail_from_address" type="email" required class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="sender@example.com" />
            <p v-if="settings.errors.mail_from_address" class="text-xs text-red-600 mt-1">{{ settings.errors.mail_from_address }}</p>
          </div>
        </div>
      </div>

      <!-- Social Links -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
          <h2 class="text-sm font-semibold text-gray-900">Social Links</h2>
          <p class="text-xs text-gray-500 mt-0.5">Public profile URLs displayed across the site and footer.</p>
        </div>
        <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label for="social_fb" class="block text-sm font-medium text-gray-700 mb-1.5">Facebook</label>
            <input id="social_fb" v-model="settings.social_links.facebook" type="url" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="https://facebook.com/yourpage" />
            <p v-if="settings.errors['social_links.facebook']" class="text-xs text-red-600 mt-1">{{ settings.errors['social_links.facebook'] }}</p>
          </div>
          <div>
            <label for="social_tw" class="block text-sm font-medium text-gray-700 mb-1.5">Twitter / X</label>
            <input id="social_tw" v-model="settings.social_links.twitter" type="url" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="https://x.com/yourhandle" />
            <p v-if="settings.errors['social_links.twitter']" class="text-xs text-red-600 mt-1">{{ settings.errors['social_links.twitter'] }}</p>
          </div>
          <div>
            <label for="social_yt" class="block text-sm font-medium text-gray-700 mb-1.5">YouTube</label>
            <input id="social_yt" v-model="settings.social_links.youtube" type="url" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="https://youtube.com/@yourchannel" />
            <p v-if="settings.errors['social_links.youtube']" class="text-xs text-red-600 mt-1">{{ settings.errors['social_links.youtube'] }}</p>
          </div>
        </div>
      </div>

      <!-- Facebook Follow Card -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-[#1877F2] shrink-0" fill="currentColor" viewBox="0 0 24 24">
              <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
            </svg>
            <div>
              <h2 class="text-sm font-semibold text-gray-900">Facebook Follow Card (Homepage)</h2>
              <p class="text-xs text-gray-500">Uses the Facebook URL configured in Social Links above.</p>
            </div>
          </div>
          <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 cursor-pointer select-none">
            <input v-model="settings.facebook_card.enabled" type="checkbox" class="w-4 h-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" />
            <span>হোমপেজে কার্ডটি দেখান</span>
          </label>
        </div>

        <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label for="fb_eyebrow" class="block text-sm font-medium text-gray-700 mb-1.5">Label (Eyebrow)</label>
            <input id="fb_eyebrow" v-model="settings.facebook_card.eyebrow" type="text" maxlength="80" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="Follow me on Facebook" />
          </div>
          <div>
            <label for="fb_handle" class="block text-sm font-medium text-gray-700 mb-1.5">Handle / Username</label>
            <input id="fb_handle" v-model="settings.facebook_card.handle" type="text" maxlength="80" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="@shofiq.rahman.14" />
          </div>
          <div>
            <label for="fb_button" class="block text-sm font-medium text-gray-700 mb-1.5">Button Text</label>
            <input id="fb_button" v-model="settings.facebook_card.button_text" type="text" maxlength="60" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="ফেসবুকে ফলো করুন" />
          </div>
          <div class="md:col-span-2">
            <label for="fb_desc" class="block text-sm font-medium text-gray-700 mb-1.5">Description</label>
            <textarea id="fb_desc" v-model="settings.facebook_card.description" rows="2" maxlength="300" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" placeholder="নতুন বই, লেখালেখি, বইমেলার খবর এবং আমার সাথে সরাসরি যুক্ত থাকতে ফেসবুকে ফলো করুন।"></textarea>
          </div>
        </div>
      </div>

      <!-- Branding -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
          <h2 class="text-sm font-semibold text-gray-900">Branding</h2>
          <p class="text-xs text-gray-500 mt-0.5">Upload your site logo and browser favicon.</p>
        </div>
        <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="space-y-3">
            <label class="block text-sm font-medium text-gray-700">Site Logo</label>
            <input
              type="file"
              accept=".svg,.png,.jpg,.jpeg,.webp,.ico"
              @change="onLogoChange"
              class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-gray-300 file:text-xs file:font-medium file:bg-white file:text-gray-700 hover:file:bg-gray-50"
            />
            <p class="text-xs text-gray-400">SVG, PNG, JPG, WEBP, ICO • Max 2MB</p>
            <p v-if="settings.errors.logo" class="text-xs text-red-600">{{ settings.errors.logo }}</p>
            <div v-if="logoPreview || currentLogoUrl" class="p-3 rounded-lg bg-gray-50 border border-gray-200 flex items-center gap-4">
              <img :src="logoPreview || currentLogoUrl" alt="Logo preview" class="h-12 object-contain" />
              <span class="text-xs text-gray-500">{{ logoPreview ? 'New logo selected' : 'Current logo' }}</span>
            </div>
          </div>

          <div class="space-y-3">
            <label class="block text-sm font-medium text-gray-700">Favicon</label>
            <input
              type="file"
              accept=".ico,.png,.svg,.jpg,.jpeg,.webp"
              @change="onFaviconChange"
              class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-gray-300 file:text-xs file:font-medium file:bg-white file:text-gray-700 hover:file:bg-gray-50"
            />
            <p class="text-xs text-gray-400">ICO, PNG, SVG, JPG, WEBP • Max 1MB</p>
            <p v-if="settings.errors.favicon" class="text-xs text-red-600">{{ settings.errors.favicon }}</p>
            <div v-if="faviconPreview || currentFaviconUrl" class="p-3 rounded-lg bg-gray-50 border border-gray-200 flex items-center gap-4">
              <img :src="faviconPreview || currentFaviconUrl" alt="Favicon preview" class="h-8 w-8 object-contain" />
              <span class="text-xs text-gray-500">{{ faviconPreview ? 'New favicon selected' : 'Current favicon' }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Save Button -->
      <div class="flex items-center justify-end">
        <button
          type="submit"
          :disabled="settings.processing"
          class="inline-flex items-center gap-2 px-6 py-2.5 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium disabled:opacity-50 transition-colors"
        >
          <svg v-if="settings.processing" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
          <span>{{ settings.processing ? 'Saving Settings...' : 'Save Settings' }}</span>
        </button>
      </div>
    </form>

    <!-- Test Email Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
        <h2 class="text-sm font-semibold text-gray-900">Test Email Configuration</h2>
        <p class="text-xs text-gray-500 mt-0.5">Send a quick test message to verify SMTP delivery.</p>
      </div>
      <form @submit.prevent="sendTestEmail" class="p-5 sm:p-6 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
          <div>
            <label for="test_to" class="block text-sm font-medium text-gray-700 mb-1.5">Recipient Email</label>
            <input
              id="test_to"
              v-model="testEmailForm.to"
              type="email"
              placeholder="your@email.com"
              class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
            />
            <p v-if="testEmailForm.errors.to" class="text-xs text-red-600 mt-1">{{ testEmailForm.errors.to }}</p>
          </div>
          <button
            type="submit"
            :disabled="testEmailForm.processing"
            class="inline-flex items-center justify-center gap-2 px-5 py-2 rounded-lg bg-white border border-gray-300 text-sm font-medium text-gray-800 hover:bg-gray-50 disabled:opacity-50 transition-colors"
          >
            {{ testEmailForm.processing ? 'Sending Test...' : 'Send Test Email' }}
          </button>
        </div>
        <div class="rounded-lg bg-gray-50 border border-gray-200 px-4 py-2.5 text-xs text-gray-600">
          <strong class="text-gray-900">Current From:</strong>
          {{ settings.mail_from_name }} &lt;{{ settings.mail_from_address }}&gt;
        </div>
      </form>
    </div>
  </div>
</template>
