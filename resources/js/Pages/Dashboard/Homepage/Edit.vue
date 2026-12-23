<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import MarkdownEditor from '@/Components/MarkdownEditor.vue'
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import { onBeforeUnmount, ref } from 'vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  banners: { type: Array, default: () => [] },
  author: { type: Object, default: () => ({ name: '', bio: '', photo_url: null }) },
})

/* =========================
   BANNERS
   ========================= */
const bannerForm = useForm({ title: '', link: '', image: null })
const bannerPreview = ref(null)

const onBannerImageChange = (e) => {
  const file = e.target.files?.[0] ?? null
  bannerForm.image = file
  if (bannerPreview.value) URL.revokeObjectURL(bannerPreview.value)
  bannerPreview.value = file ? URL.createObjectURL(file) : null
}

const addBanner = () => {
  bannerForm.post('/dashboard/homepage/banners', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      bannerForm.reset('title', 'link', 'image')
      if (bannerPreview.value) {
        URL.revokeObjectURL(bannerPreview.value)
        bannerPreview.value = null
      }
    },
  })
}

const updateBanner = (id, payload) => {
  useForm(payload).put(`/dashboard/homepage/banners/${id}`, { preserveScroll: true })
}

const toggleBanner = (id, isActive) => {
  router.patch(`/dashboard/homepage/banners/${id}/toggle`, { is_active: isActive }, { preserveScroll: true })
}

const deleteBanner = (id) => {
  if (!confirm('Delete this banner?')) return
  router.delete(`/dashboard/homepage/banners/${id}`, { preserveScroll: true })
}

const move = (idx, dir) => {
  const arr = [...props.banners]
  const j = dir === 'up' ? idx - 1 : idx + 1
  if (j < 0 || j >= arr.length) return
  const tmp = arr[idx]
  arr[idx] = arr[j]
  arr[j] = tmp
  const payload = arr.map((b, i) => ({ id: b.id, sort_order: i }))
  useForm({ items: payload }).post('/dashboard/homepage/banners/sort', { preserveScroll: true })
}

/* =========================
   AUTHOR CARD
   ========================= */
const authorForm = useForm({
  name: props.author?.name || '',
  bio: props.author?.bio || '',
  photo: null,
})
const authorPreview = ref(null)

const onAuthorPhotoChange = (e) => {
  const file = e.target.files?.[0] ?? null
  authorForm.photo = file
  if (authorPreview.value) URL.revokeObjectURL(authorPreview.value)
  authorPreview.value = file ? URL.createObjectURL(file) : null
}

const saveAuthor = () => {
  authorForm
    .transform((d) => ({ ...d, _method: 'PUT' }))
    .post('/dashboard/homepage/author', {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        authorForm.photo = null
        if (authorPreview.value) {
          URL.revokeObjectURL(authorPreview.value)
          authorPreview.value = null
        }
      },
    })
}

const removeAuthorPhoto = () => {
  if (!confirm('Remove author photo?')) return
  router.delete('/dashboard/homepage/author/photo', { preserveScroll: true })
}

onBeforeUnmount(() => {
  if (bannerPreview.value) URL.revokeObjectURL(bannerPreview.value)
  if (authorPreview.value) URL.revokeObjectURL(authorPreview.value)
})
</script>

<template>
  <div class="py-4 sm:py-6 space-y-6">
    <Head title="Homepage Content Management" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
          <Link href="/dashboard" class="hover:text-zinc-900">Dashboard</Link>
          <span>/</span>
          <span class="text-zinc-900 font-medium">Homepage</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Homepage Content</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage hero carousel banners and the featured author card.</p>
      </div>
      <a
        href="/"
        target="_blank"
        rel="noopener"
        class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors self-start sm:self-auto"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
        </svg>
        View Homepage
      </a>
    </div>

    <!-- Flash -->
    <div
      v-if="$page.props.flash?.success"
      class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 text-sm text-emerald-800 font-medium"
    >
      {{ $page.props.flash.success }}
    </div>

    <!-- Banners Section -->
    <section id="banners" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
        <div>
          <h2 class="text-base font-semibold text-gray-900">Hero Banners</h2>
          <p class="text-xs text-gray-500 mt-0.5">Recommended 16:9 ratio • Auto-compressed to WebP</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-zinc-100 text-zinc-800 text-xs font-semibold">
          {{ banners?.length || 0 }} / 5
        </span>
      </div>

      <div class="p-5 space-y-5">
        <!-- Add Banner Form -->
        <form class="grid grid-cols-1 md:grid-cols-12 gap-4 p-4 bg-gray-50/80 border border-gray-200 rounded-xl" @submit.prevent="addBanner">
          <div class="md:col-span-3">
            <label class="block text-xs font-medium text-gray-700 mb-1">Title (Optional)</label>
            <input
              v-model="bannerForm.title"
              type="text"
              placeholder="Banner title"
              class="w-full border border-gray-300 bg-white rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
            />
            <p v-if="bannerForm.errors.title" class="text-xs text-red-600 mt-1">{{ bannerForm.errors.title }}</p>
          </div>

          <div class="md:col-span-4">
            <label class="block text-xs font-medium text-gray-700 mb-1">Link (Optional)</label>
            <input
              v-model="bannerForm.link"
              type="text"
              placeholder="https://... or /books"
              class="w-full border border-gray-300 bg-white rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
            />
            <p v-if="bannerForm.errors.link" class="text-xs text-red-600 mt-1">{{ bannerForm.errors.link }}</p>
          </div>

          <div class="md:col-span-3">
            <label class="block text-xs font-medium text-gray-700 mb-1">Image *</label>
            <input
              type="file"
              accept="image/*"
              class="w-full border border-gray-300 bg-white rounded-lg px-2 py-1.5 text-xs file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:bg-zinc-100 file:text-zinc-900 file:font-medium hover:file:bg-zinc-200"
              @change="onBannerImageChange"
            />
            <p v-if="bannerForm.errors.image" class="text-xs text-red-600 mt-1">{{ bannerForm.errors.image }}</p>
          </div>

          <div class="md:col-span-2 flex items-end">
            <button
              type="submit"
              :disabled="bannerForm.processing"
              class="w-full py-2 px-4 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium transition-colors disabled:opacity-50"
            >
              {{ bannerForm.processing ? 'Adding…' : '+ Add Banner' }}
            </button>
          </div>

          <div v-if="bannerPreview" class="md:col-span-12">
            <img :src="bannerPreview" alt="Preview" class="h-24 rounded-lg border border-gray-200 object-cover" />
          </div>
        </form>

        <!-- Banners Table -->
        <div v-if="banners?.length" class="overflow-x-auto rounded-xl border border-gray-200">
          <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
              <tr>
                <th class="px-4 py-3 text-left">Preview</th>
                <th class="px-4 py-3 text-left">Title</th>
                <th class="px-4 py-3 text-left">Link</th>
                <th class="px-4 py-3 text-left">Active</th>
                <th class="px-4 py-3 text-left">Order</th>
                <th class="px-4 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
              <tr v-for="(b, i) in banners" :key="b.id" class="hover:bg-gray-50/60">
                <td class="px-4 py-3 whitespace-nowrap">
                  <img
                    :src="b.image_url"
                    :alt="b.title || 'Banner'"
                    class="w-28 aspect-video object-cover rounded-lg border border-gray-200"
                  />
                </td>
                <td class="px-4 py-3">
                  <input
                    :value="b.title"
                    placeholder="No title"
                    class="w-full min-w-[140px] border border-gray-200 rounded-lg px-2.5 py-1.5 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
                    @change="(e) => updateBanner(b.id, { title: e.target.value })"
                  />
                </td>
                <td class="px-4 py-3">
                  <input
                    :value="b.link"
                    placeholder="No link"
                    class="w-full min-w-[160px] border border-gray-200 rounded-lg px-2.5 py-1.5 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
                    @change="(e) => updateBanner(b.id, { link: e.target.value })"
                  />
                </td>
                <td class="px-4 py-3 whitespace-nowrap">
                  <label class="relative inline-flex items-center cursor-pointer">
                    <input
                      type="checkbox"
                      class="sr-only peer"
                      :checked="b.is_active"
                      @change="(e) => toggleBanner(b.id, e.target.checked)"
                    />
                    <div class="w-10 h-5 bg-gray-200 rounded-full peer peer-checked:bg-zinc-900 peer-focus:ring-2 peer-focus:ring-zinc-900/20 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-5"></div>
                  </label>
                </td>
                <td class="px-4 py-3 whitespace-nowrap">
                  <div class="inline-flex gap-1">
                    <button
                      type="button"
                      :disabled="i === 0"
                      class="p-1.5 rounded-md border border-gray-200 text-gray-600 hover:bg-gray-100 disabled:opacity-30"
                      title="Move up"
                      @click="move(i, 'up')"
                    >
                      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                      </svg>
                    </button>
                    <button
                      type="button"
                      :disabled="i === banners.length - 1"
                      class="p-1.5 rounded-md border border-gray-200 text-gray-600 hover:bg-gray-100 disabled:opacity-30"
                      title="Move down"
                      @click="move(i, 'down')"
                    >
                      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                      </svg>
                    </button>
                  </div>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <button
                    type="button"
                    class="px-2.5 py-1 rounded-md text-xs font-medium text-red-600 border border-red-200 hover:bg-red-50"
                    @click="deleteBanner(b.id)"
                  >
                    Delete
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-else class="text-center py-10 bg-gray-50 rounded-xl border border-dashed border-gray-300 text-sm text-gray-500">
          No banners added yet. Upload your first banner above.
        </div>
      </div>
    </section>

    <!-- Author Card Section -->
    <section id="author" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="px-5 py-4 border-b border-gray-100">
        <h2 class="text-base font-semibold text-gray-900">Featured Author Card</h2>
        <p class="text-xs text-gray-500 mt-0.5">Shown in the author section on your homepage.</p>
      </div>

      <form class="p-5 space-y-5" @submit.prevent="saveAuthor">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
          <div class="md:col-span-4 space-y-3">
            <label class="block text-xs font-medium text-gray-700">Author Photo</label>
            <div v-if="authorPreview || props.author?.photo_url" class="relative w-36 h-36 rounded-xl overflow-hidden border border-gray-200 bg-gray-50">
              <img :src="authorPreview || props.author.photo_url" alt="Author photo" class="w-full h-full object-cover" />
              <button
                v-if="!authorPreview && props.author?.photo_url"
                type="button"
                class="absolute top-2 right-2 px-2 py-0.5 rounded bg-red-600/90 text-white text-[11px] hover:bg-red-700"
                @click="removeAuthorPhoto"
              >
                Remove
              </button>
            </div>
            <input
              type="file"
              accept="image/*"
              class="w-full border border-gray-300 rounded-lg px-2 py-1.5 text-xs file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:bg-zinc-100 file:text-zinc-900 file:font-medium hover:file:bg-zinc-200"
              @change="onAuthorPhotoChange"
            />
            <p v-if="authorForm.errors.photo" class="text-xs text-red-600">{{ authorForm.errors.photo }}</p>
          </div>

          <div class="md:col-span-8 space-y-4">
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Display Name *</label>
              <input
                v-model="authorForm.name"
                type="text"
                placeholder="সফিক রহমান (Shofiq Rahman)"
                class="w-full border border-gray-300 rounded-lg px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
              />
              <p v-if="authorForm.errors.name" class="text-xs text-red-600 mt-1">{{ authorForm.errors.name }}</p>
            </div>

            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1.5">Short Bio</label>
              <MarkdownEditor
                id="home-author-bio"
                v-model="authorForm.bio"
                min-height="200px"
                placeholder="Write a concise homepage bio…"
              />
              <p v-if="authorForm.errors.bio" class="text-xs text-red-600 mt-1">{{ authorForm.errors.bio }}</p>
            </div>
          </div>
        </div>

        <div class="pt-4 border-t border-gray-100 flex justify-end">
          <button
            type="submit"
            :disabled="authorForm.processing"
            class="px-6 py-2.5 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium transition-colors disabled:opacity-50"
          >
            {{ authorForm.processing ? 'Saving…' : 'Save Author Information' }}
          </button>
        </div>
      </form>
    </section>
  </div>
</template>
