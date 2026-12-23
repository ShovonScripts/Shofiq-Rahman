<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineOptions({ layout: AppLayout })

const props = defineProps({
  user: { type: Object, default: () => ({}) },
  mustVerifyEmail: { type: Boolean, default: false },
  status: { type: String, default: '' },
})

const page = usePage()
const authUser = computed(() => page.props?.auth?.user || {})

const currentName = computed(() => props.user?.name ?? authUser.value?.name ?? '')
const currentEmail = computed(() => props.user?.email ?? authUser.value?.email ?? '')
const userRole = computed(() => authUser.value?.role || 'reader')
const isStaff = computed(() => userRole.value === 'admin' || userRole.value === 'author')
const isVerified = computed(() => Boolean(authUser.value?.email_verified_at))

const roleLabel = computed(() => {
  if (userRole.value === 'admin') return 'অ্যাডমিন'
  if (userRole.value === 'author') return 'লেখক'
  return 'পাঠক'
})

const initials = computed(() => {
  const n = (currentName.value || currentEmail.value || 'U').trim()
  return n.charAt(0).toUpperCase()
})

// Profile form
const profileForm = useForm({
  name: currentName.value,
  email: currentEmail.value,
  notify_new_comments: Boolean(props.user?.notify_new_comments ?? true),
})

const saveProfile = () => {
  profileForm.patch('/profile', { preserveScroll: true })
}

// Password form
const showCurrentPw = ref(false)
const showNewPw = ref(false)

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
})

const passwordStrength = computed(() => {
  const p = passwordForm.password || ''
  if (!p) return { score: 0, label: '', color: 'bg-stone-200', text: 'text-muted' }
  let score = 0
  if (p.length >= 8) score++
  if (/[a-zA-Z]/.test(p) && /[0-9]/.test(p)) score++
  if (p.length >= 12 || /[^a-zA-Z0-9]/.test(p)) score++
  if (score <= 1) return { score: 1, label: 'দুর্বল', color: 'bg-red-500', text: 'text-red-600' }
  if (score === 2) return { score: 2, label: 'মাঝারি', color: 'bg-amber-500', text: 'text-amber-700' }
  return { score: 3, label: 'শক্তিশালী', color: 'bg-emerald-500', text: 'text-emerald-700' }
})

const passwordsMatch = computed(() => {
  if (!passwordForm.password_confirmation) return null
  return passwordForm.password === passwordForm.password_confirmation
})

const changePassword = () => {
  passwordForm.patch('/profile/password', {
    preserveScroll: true,
    onSuccess: () => {
      passwordForm.reset('current_password', 'password', 'password_confirmation')
      showCurrentPw.value = false
      showNewPw.value = false
    },
  })
}

// Delete account modal
const showDeleteModal = ref(false)
const deleteForm = useForm({
  password: '',
})

const confirmDeleteAccount = () => {
  deleteForm.delete('/profile', {
    preserveScroll: true,
    onSuccess: () => { showDeleteModal.value = false },
    onError: () => {},
  })
}

const logout = () => {
  router.post('/logout', {}, { preserveScroll: true })
}
</script>

<template>
  <Head title="প্রোফাইল" />

  <div class="max-w-5xl mx-auto py-2 sm:py-4 space-y-6">
    <!-- Identity Header Card -->
    <header class="bg-white rounded-2xl border border-stone-200/90 shadow-sm overflow-hidden">
      <div class="h-1.5 w-full bg-gradient-to-r from-zinc-900 via-stone-600 to-zinc-900" />
      <div class="p-5 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div class="flex items-center gap-4 sm:gap-5 min-w-0">
          <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-zinc-900 text-white grid place-items-center text-2xl sm:text-3xl font-bold shadow-sm shrink-0">
            {{ initials }}
          </div>
          <div class="min-w-0 space-y-1.5">
            <h1 class="heading-bangla text-2xl sm:text-3xl font-bold text-ink truncate">
              {{ currentName || 'ব্যবহারকারী' }}
            </h1>
            <p class="text-sm text-muted font-sans truncate">{{ currentEmail }}</p>
            <div class="flex flex-wrap items-center gap-2 pt-0.5 font-sans">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-zinc-900 text-white">
                {{ roleLabel }}
              </span>
              <span
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium border"
                :class="isVerified
                  ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                  : 'bg-amber-50 text-amber-800 border-amber-200'"
              >
                <span class="w-1.5 h-1.5 rounded-full" :class="isVerified ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                {{ isVerified ? 'ইমেইল যাচাইকৃত' : 'অযাচাইকৃত' }}
              </span>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0 font-sans">
          <Link
            href="/reading-list"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-stone-300 text-sm font-medium text-ink hover:bg-stone-50 transition-colors"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
            </svg>
            সংরক্ষিত তালিকা
          </Link>
          <Link
            v-if="isStaff"
            href="/dashboard"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-zinc-900 hover:bg-black text-white text-sm font-medium transition-colors"
          >
            ড্যাশবোর্ড →
          </Link>
        </div>
      </div>
    </header>

    <!-- Email Verification Warning -->
    <div
      v-if="authUser && !isVerified"
      class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-sm text-amber-900 font-sans flex flex-wrap items-center justify-between gap-2"
    >
      <span>আপনার ইমেইল ঠিকানা এখনও যাচাই করা হয়নি। মন্তব্য ও সব সুবিধা পেতে যাচাই করুন।</span>
      <Link href="/verify-email" class="font-semibold underline hover:text-amber-950">যাচাইয়ের নির্দেশনা দেখুন →</Link>
    </div>

    <!-- Flash Success -->
    <div
      v-if="$page.props.flash?.success"
      class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3.5 text-sm text-emerald-800 font-medium font-sans flex items-center gap-2.5"
    >
      <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
      </svg>
      <span>{{ $page.props.flash.success }}</span>
    </div>

    <!-- Main 2-Column Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Left: Forms -->
      <div class="lg:col-span-7 space-y-6">
        <!-- Profile Info Form -->
        <section class="bg-white rounded-2xl border border-stone-200/90 shadow-sm overflow-hidden">
          <div class="px-5 sm:px-7 py-4 border-b border-stone-100 bg-stone-50/60">
            <h2 class="heading-bangla text-lg sm:text-xl font-bold text-ink">ব্যক্তিগত তথ্য</h2>
            <p class="text-xs text-muted font-sans mt-0.5">আপনার নাম, ইমেইল ও নোটিফিকেশন পছন্দ আপডেট করুন।</p>
          </div>

          <form @submit.prevent="saveProfile" class="p-5 sm:p-7 space-y-5 font-sans" novalidate>
            <div>
              <label for="name" class="block text-sm font-medium text-ink mb-1.5">
                পূর্ণ নাম <span class="text-red-500">*</span>
              </label>
              <input
                id="name"
                v-model="profileForm.name"
                type="text"
                autocomplete="name"
                placeholder="আপনার পুরো নাম"
                class="w-full rounded-xl border border-stone-300 bg-stone-50/40 focus:bg-white px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
                :class="{ 'border-red-400 focus:ring-red-200 focus:border-red-500': profileForm.errors.name }"
              />
              <p v-if="profileForm.errors.name" class="text-xs text-red-600 mt-1.5">{{ profileForm.errors.name }}</p>
            </div>

            <div>
              <label for="email" class="block text-sm font-medium text-ink mb-1.5">
                ইমেইল ঠিকানা <span class="text-red-500">*</span>
              </label>
              <input
                id="email"
                v-model="profileForm.email"
                type="email"
                autocomplete="email"
                placeholder="name@example.com"
                class="w-full rounded-xl border border-stone-300 bg-stone-50/40 focus:bg-white px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
                :class="{ 'border-red-400 focus:ring-red-200 focus:border-red-500': profileForm.errors.email }"
              />
              <p v-if="profileForm.errors.email" class="text-xs text-red-600 mt-1.5">{{ profileForm.errors.email }}</p>
            </div>

            <!-- Comment Notification Toggle -->
            <label class="flex items-start justify-between gap-4 p-4 rounded-xl bg-stone-50 border border-stone-200 cursor-pointer select-none">
              <div>
                <p class="text-sm font-medium text-ink">নতুন মন্তব্যের ইমেইল নোটিফিকেশন</p>
                <p class="text-xs text-muted mt-0.5">আপনার লেখায় বা বইয়ে নতুন মন্তব্য এলে ইমেইলে জানানো হবে।</p>
              </div>
              <input
                v-model="profileForm.notify_new_comments"
                type="checkbox"
                class="mt-1 w-4 h-4 rounded border-stone-300 text-zinc-900 focus:ring-zinc-900 shrink-0"
              />
            </label>

            <div class="pt-2 flex items-center justify-between gap-3">
              <Transition
                enter-active-class="transition ease-out duration-200"
                enter-from-class="opacity-0"
                leave-active-class="transition ease-in duration-150"
                leave-to-class="opacity-0"
              >
                <span v-if="profileForm.recentlySuccessful" class="text-xs font-medium text-emerald-700">
                  ✓ সফলভাবে সংরক্ষিত হয়েছে
                </span>
                <span v-else></span>
              </Transition>

              <button
                type="submit"
                :disabled="profileForm.processing"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-zinc-900 hover:bg-black text-white text-sm font-medium disabled:opacity-50 transition-colors"
              >
                <svg v-if="profileForm.processing" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                <span>{{ profileForm.processing ? 'সংরক্ষণ হচ্ছে…' : 'তথ্য সংরক্ষণ করুন' }}</span>
              </button>
            </div>
          </form>
        </section>

        <!-- Password Change Card -->
        <section class="bg-white rounded-2xl border border-stone-200/90 shadow-sm overflow-hidden">
          <div class="px-5 sm:px-7 py-4 border-b border-stone-100 bg-stone-50/60">
            <h2 class="heading-bangla text-lg sm:text-xl font-bold text-ink">নিরাপত্তা ও পাসওয়ার্ড</h2>
            <p class="text-xs text-muted font-sans mt-0.5">কমপক্ষে ৮ অক্ষরের ইংরেজি বর্ণ ও সংখ্যাসমৃদ্ধ শক্তিশালী পাসওয়ার্ড ব্যবহার করুন।</p>
          </div>

          <form @submit.prevent="changePassword" class="p-5 sm:p-7 space-y-5 font-sans" novalidate>
            <div>
              <label for="current_password" class="block text-sm font-medium text-ink mb-1.5">
                বর্তমান পাসওয়ার্ড <span class="text-red-500">*</span>
              </label>
              <div class="relative">
                <input
                  id="current_password"
                  v-model="passwordForm.current_password"
                  :type="showCurrentPw ? 'text' : 'password'"
                  autocomplete="current-password"
                  placeholder="আপনার বর্তমান পাসওয়ার্ড"
                  class="w-full rounded-xl border border-stone-300 bg-stone-50/40 focus:bg-white pl-4 pr-10 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
                />
                <button
                  type="button"
                  @click="showCurrentPw = !showCurrentPw"
                  class="absolute inset-y-0 right-0 px-3 text-gray-400 hover:text-zinc-900"
                  :aria-label="showCurrentPw ? 'পাসওয়ার্ড লুকান' : 'পাসওয়ার্ড দেখুন'"
                >
                  <svg v-if="showCurrentPw" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                  </svg>
                  <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
              </div>
              <p v-if="passwordForm.errors.current_password" class="text-xs text-red-600 mt-1.5">{{ passwordForm.errors.current_password }}</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label for="password" class="block text-sm font-medium text-ink mb-1.5">
                  নতুন পাসওয়ার্ড <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <input
                    id="password"
                    v-model="passwordForm.password"
                    :type="showNewPw ? 'text' : 'password'"
                    autocomplete="new-password"
                    placeholder="কমপক্ষে ৮ অক্ষর"
                    class="w-full rounded-xl border border-stone-300 bg-stone-50/40 focus:bg-white pl-4 pr-10 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
                  />
                  <button
                    type="button"
                    @click="showNewPw = !showNewPw"
                    class="absolute inset-y-0 right-0 px-3 text-gray-400 hover:text-zinc-900"
                    :aria-label="showNewPw ? 'পাসওয়ার্ড লুকান' : 'পাসওয়ার্ড দেখুন'"
                  >
                    <svg v-if="showNewPw" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                  </button>
                </div>
                <p v-if="passwordForm.errors.password" class="text-xs text-red-600 mt-1.5">{{ passwordForm.errors.password }}</p>
              </div>

              <div>
                <label for="password_confirmation" class="block text-sm font-medium text-ink mb-1.5">
                  পাসওয়ার্ড নিশ্চিত করুন <span class="text-red-500">*</span>
                </label>
                <input
                  id="password_confirmation"
                  v-model="passwordForm.password_confirmation"
                  :type="showNewPw ? 'text' : 'password'"
                  autocomplete="new-password"
                  placeholder="আবার লিখুন"
                  class="w-full rounded-xl border border-stone-300 bg-stone-50/40 focus:bg-white px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
                />
                <p v-if="passwordsMatch === true" class="text-xs text-emerald-700 mt-1.5">✓ পাসওয়ার্ড মিলেছে</p>
                <p v-else-if="passwordsMatch === false" class="text-xs text-red-600 mt-1.5">পাসওয়ার্ড মেলেনি</p>
                <p v-if="passwordForm.errors.password_confirmation" class="text-xs text-red-600 mt-1.5">{{ passwordForm.errors.password_confirmation }}</p>
              </div>
            </div>

            <!-- Live Password Strength Bar -->
            <div v-if="passwordForm.password" class="space-y-1.5">
              <div class="flex items-center justify-between text-xs">
                <span class="text-muted">পাসওয়ার্ডের শক্তি</span>
                <span class="font-semibold" :class="passwordStrength.text">{{ passwordStrength.label }}</span>
              </div>
              <div class="grid grid-cols-3 gap-1.5 h-1.5">
                <div
                  v-for="n in 3"
                  :key="n"
                  class="rounded-full transition-colors duration-200"
                  :class="n <= passwordStrength.score ? passwordStrength.color : 'bg-stone-200'"
                />
              </div>
            </div>

            <div class="pt-2 flex justify-end">
              <button
                type="submit"
                :disabled="passwordForm.processing"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-white border border-stone-300 hover:bg-stone-50 text-ink text-sm font-medium disabled:opacity-50 transition-colors"
              >
                <svg v-if="passwordForm.processing" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                <span>{{ passwordForm.processing ? 'আপডেট হচ্ছে…' : 'পাসওয়ার্ড পরিবর্তন করুন' }}</span>
              </button>
            </div>
          </form>
        </section>
      </div>

      <!-- Right: Quick Actions & Danger Zone -->
      <aside class="lg:col-span-5 space-y-6">
        <!-- Account Navigation Card -->
        <section class="bg-white rounded-2xl border border-stone-200/90 shadow-sm overflow-hidden">
          <div class="px-5 py-4 border-b border-stone-100 bg-stone-50/60">
            <h2 class="heading-bangla text-lg font-bold text-ink">দ্রুত লিংক</h2>
          </div>
          <div class="divide-y divide-stone-100 font-sans text-sm">
            <Link href="/reading-list" class="flex items-center justify-between px-5 py-3.5 hover:bg-stone-50 transition-colors">
              <span class="font-medium text-ink">সংরক্ষিত তালিকা</span>
              <span class="text-muted">→</span>
            </Link>
            <Link href="/alapcharita" class="flex items-center justify-between px-5 py-3.5 hover:bg-stone-50 transition-colors">
              <span class="font-medium text-ink">আলাপচারিতা ফিড</span>
              <span class="text-muted">→</span>
            </Link>
            <Link href="/books" class="flex items-center justify-between px-5 py-3.5 hover:bg-stone-50 transition-colors">
              <span class="font-medium text-ink">প্রকাশিত বইসমূহ</span>
              <span class="text-muted">→</span>
            </Link>
            <Link v-if="isStaff" href="/dashboard" class="flex items-center justify-between px-5 py-3.5 hover:bg-stone-50 transition-colors">
              <span class="font-medium text-ink">অ্যাডমিন ড্যাশবোর্ড</span>
              <span class="text-muted">→</span>
            </Link>
            <button
              type="button"
              @click="logout"
              class="w-full flex items-center justify-between px-5 py-3.5 text-left text-red-700 hover:bg-red-50 transition-colors font-medium"
            >
              <span>লগআউট করুন</span>
              <span>↪</span>
            </button>
          </div>
        </section>

        <!-- Danger Zone -->
        <section class="bg-white rounded-2xl border border-red-200/80 shadow-sm overflow-hidden">
          <div class="px-5 py-4 border-b border-red-100 bg-red-50/50">
            <h2 class="heading-bangla text-lg font-bold text-red-900">অ্যাকাউন্ট মুছে ফেলুন</h2>
          </div>
          <div class="p-5 space-y-4 font-sans">
            <p class="text-xs text-red-800/90 leading-relaxed">
              একবার অ্যাকাউন্ট মুছে ফেললে আপনার সংরক্ষিত তালিকা, প্রোফাইল তথ্য ও অ্যাকাউন্ট ডেটা স্থায়ীভাবে মুছে যাবে। এই কাজটি ফিরিয়ে আনা যাবে না।
            </p>
            <button
              type="button"
              @click="showDeleteModal = true"
              class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-red-50 border border-red-200 text-red-700 hover:bg-red-100 text-sm font-semibold transition-colors"
            >
              অ্যাকাউন্ট মুছে ফেলতে চাই
            </button>
          </div>
        </section>
      </aside>
    </div>
  </div>

  <!-- Delete Account Confirmation Modal -->
  <Teleport to="body">
    <div
      v-if="showDeleteModal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="delete-account-title"
      class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 p-4"
      @click.self="showDeleteModal = false"
      @keydown.escape="showDeleteModal = false"
    >
      <div class="bg-white rounded-2xl shadow-xl border border-stone-200 max-w-md w-full overflow-hidden font-sans">
        <div class="px-6 py-4 border-b border-stone-100 bg-red-50/60">
          <h3 id="delete-account-title" class="text-base font-bold text-red-900 heading-bangla">
            অ্যাকাউন্ট মুছে ফেলার নিশ্চিতকরণ
          </h3>
        </div>
        <form @submit.prevent="confirmDeleteAccount" class="p-6 space-y-4">
          <p class="text-sm text-gray-700 leading-relaxed">
            আপনার অ্যাকাউন্ট স্থায়ীভাবে মুছে ফেলতে নিচে আপনার বর্তমান পাসওয়ার্ডটি লিখুন।
          </p>
          <div>
            <label for="delete-password" class="block text-sm font-medium text-ink mb-1.5">পাসওয়ার্ড</label>
            <input
              id="delete-password"
              v-model="deleteForm.password"
              type="password"
              required
              placeholder="আপনার বর্তমান পাসওয়ার্ড"
              class="w-full rounded-xl border border-stone-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-red-200 focus:border-red-500"
            />
            <p v-if="deleteForm.errors.password" class="text-xs text-red-600 mt-1.5">{{ deleteForm.errors.password }}</p>
          </div>
          <div class="flex items-center justify-end gap-2.5 pt-2">
            <button
              type="button"
              @click="showDeleteModal = false"
              class="px-4 py-2 rounded-xl bg-white border border-stone-300 text-sm font-medium text-ink hover:bg-stone-50"
            >
              বাতিল
            </button>
            <button
              type="submit"
              :disabled="deleteForm.processing"
              class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold disabled:opacity-50"
            >
              {{ deleteForm.processing ? 'মুছছে…' : 'স্থায়ীভাবে মুছুন' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>
