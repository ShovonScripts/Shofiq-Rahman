<script setup>
import { onBeforeUnmount, ref } from 'vue'
import { Head, useForm, Link } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import MarkdownEditor from '@/Components/MarkdownEditor.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  profile: { type: Object, default: null },
})

const profileData = props.profile ?? {
  name: '',
  pen_name: '',
  date_of_birth: '',
  location: '',
  email_public: '',
  website: '',
  bio_md: '',
  achievements_summary_md: '',
  social_links: { facebook: '', twitter: '', youtube: '', instagram: '' },
  is_active: true,
  avatar_url: null,
  cover_url: null,
}

const form = useForm({
  name: profileData.name ?? '',
  pen_name: profileData.pen_name ?? '',
  date_of_birth: profileData.date_of_birth ?? '',
  location: profileData.location ?? '',
  email_public: profileData.email_public ?? '',
  website: profileData.website ?? '',
  bio_md: profileData.bio_md ?? '',
  achievements_summary_md: profileData.achievements_summary_md ?? '',
  social_links: profileData.social_links ?? { facebook: '', twitter: '', youtube: '', instagram: '' },
  is_active: profileData.is_active ?? true,
  avatar: null,
  cover: null,
})

const avatarPreview = ref(null)
const coverPreview = ref(null)

const onAvatarChange = (e) => {
  const file = e.target.files?.[0] ?? null
  form.avatar = file
  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value)
  avatarPreview.value = file ? URL.createObjectURL(file) : null
}

const onCoverChange = (e) => {
  const file = e.target.files?.[0] ?? null
  form.cover = file
  if (coverPreview.value) URL.revokeObjectURL(coverPreview.value)
  coverPreview.value = file ? URL.createObjectURL(file) : null
}

const submit = () => {
  form
    .transform((data) => ({ ...data, _method: 'put' }))
    .post(route('dashboard.about.update'), {
      forceFormData: true,
      preserveScroll: true,
    })
}

onBeforeUnmount(() => {
  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value)
  if (coverPreview.value) URL.revokeObjectURL(coverPreview.value)
})
</script>

<template>
  <div class="py-4 sm:py-6 space-y-6">
    <Head title="Author Profile" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
          <Link href="/dashboard" class="hover:text-zinc-900">Dashboard</Link>
          <span>/</span>
          <span class="text-zinc-900 font-medium">Profile</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Author Profile</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage your public biography, photo, and social links.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <a
          href="/about"
          target="_blank"
          rel="noopener"
          class="px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50"
        >
          View Live
        </a>
        <Link
          :href="route('dashboard.about.achievements.index')"
          class="px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50"
        >
          Achievements
        </Link>
        <Link
          :href="route('dashboard.about.events.index')"
          class="px-3.5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50"
        >
          Life Events
        </Link>
      </div>
    </div>

    <!-- Flash -->
    <div
      v-if="$page.props.flash?.success"
      class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium"
    >
      {{ $page.props.flash.success }}
    </div>

    <form @submit.prevent="submit" class="space-y-6">
      <!-- Personal Info -->
      <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6 space-y-4">
        <h2 class="text-base font-semibold text-gray-900">Personal & Contact Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Full Name *</label>
            <input v-model="form.name" type="text" required class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
            <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Pen Name</label>
            <input v-model="form.pen_name" type="text" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
            <p v-if="form.errors.pen_name" class="text-xs text-red-600 mt-1">{{ form.errors.pen_name }}</p>
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Date of Birth</label>
            <input v-model="form.date_of_birth" type="date" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Location</label>
            <input v-model="form.location" type="text" placeholder="Dhaka, Bangladesh" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Public Email</label>
            <input v-model="form.email_public" type="email" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Website</label>
            <input v-model="form.website" type="url" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
          </div>
        </div>
      </section>

      <!-- Profile Media -->
      <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6 space-y-4">
        <h2 class="text-base font-semibold text-gray-900">Profile Media</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="space-y-2.5">
            <label class="block text-xs font-medium text-gray-700">Avatar Image (Square)</label>
            <img
              v-if="avatarPreview || profileData.avatar_url"
              :src="avatarPreview || profileData.avatar_url"
              alt="Avatar preview"
              class="w-24 h-24 rounded-full object-cover border border-gray-200"
            />
            <input
              type="file"
              accept="image/*"
              class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-xs file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:bg-zinc-100 file:text-zinc-900 file:font-medium hover:file:bg-zinc-200"
              @change="onAvatarChange"
            />
            <p v-if="form.errors.avatar" class="text-xs text-red-600">{{ form.errors.avatar }}</p>
          </div>

          <div class="space-y-2.5">
            <label class="block text-xs font-medium text-gray-700">Cover Image (Landscape)</label>
            <img
              v-if="coverPreview || profileData.cover_url"
              :src="coverPreview || profileData.cover_url"
              alt="Cover preview"
              class="w-full h-24 rounded-lg object-cover border border-gray-200"
            />
            <input
              type="file"
              accept="image/*"
              class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-xs file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:bg-zinc-100 file:text-zinc-900 file:font-medium hover:file:bg-zinc-200"
              @change="onCoverChange"
            />
            <p v-if="form.errors.cover" class="text-xs text-red-600">{{ form.errors.cover }}</p>
          </div>
        </div>
      </section>

      <!-- Biography -->
      <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6 space-y-4">
        <h2 class="text-base font-semibold text-gray-900">Biography</h2>
        <MarkdownEditor id="author-bio-md" v-model="form.bio_md" min-height="260px" placeholder="Write the author biography…" />
        <p v-if="form.errors.bio_md" class="text-xs text-red-600">{{ form.errors.bio_md }}</p>
      </section>

      <!-- Achievements Summary -->
      <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6 space-y-4">
        <h2 class="text-base font-semibold text-gray-900">Achievements Summary</h2>
        <MarkdownEditor id="author-ach-md" v-model="form.achievements_summary_md" min-height="180px" placeholder="Highlight key achievements…" />
        <p v-if="form.errors.achievements_summary_md" class="text-xs text-red-600">{{ form.errors.achievements_summary_md }}</p>
      </section>

      <!-- Social Links -->
      <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6 space-y-4">
        <h2 class="text-base font-semibold text-gray-900">Social Links</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Facebook</label>
            <input v-model="form.social_links.facebook" type="url" placeholder="https://facebook.com/..." class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Twitter / X</label>
            <input v-model="form.social_links.twitter" type="url" placeholder="https://x.com/..." class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">YouTube</label>
            <input v-model="form.social_links.youtube" type="url" placeholder="https://youtube.com/..." class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Instagram</label>
            <input v-model="form.social_links.instagram" type="url" placeholder="https://instagram.com/..." class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900" />
          </div>
        </div>
      </section>

      <!-- Actions -->
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 flex flex-wrap items-center justify-between gap-4">
        <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
          <input v-model="form.is_active" type="checkbox" class="rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" />
          Profile is active and visible publicly
        </label>
        <button
          type="submit"
          :disabled="form.processing"
          class="px-6 py-2.5 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium transition-colors disabled:opacity-50"
        >
          {{ form.processing ? 'Saving…' : 'Save Profile' }}
        </button>
      </div>
    </form>
  </div>
</template>
