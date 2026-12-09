<script setup>
import { ref } from 'vue'
import Checkbox from '@/Components/Checkbox.vue'
import GuestLayout from '@/Layouts/GuestLayout.vue'
import InputError from '@/Components/InputError.vue'
import InputLabel from '@/Components/InputLabel.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import TextInput from '@/Components/TextInput.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'

defineProps({
  canResetPassword: { type: Boolean, default: true },
  status: { type: String, default: '' },
})

const showPassword = ref(false)

const form = useForm({
  email: '',
  password: '',
  remember: false,
})

const submit = () => {
  form.post('/login', {
    onFinish: () => form.reset('password'),
  })
}
</script>

<template>
  <GuestLayout>
    <Head title="লগইন" />

    <div class="text-center mb-6">
      <h2 class="text-2xl font-bold text-ink heading-bangla">স্বাগতম</h2>
      <p class="text-sm text-muted mt-1 font-sans">আপনার অ্যাকাউন্টে প্রবেশ করতে লগইন করুন</p>
    </div>

    <div v-if="status" class="mb-5 rounded-xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800 border border-green-200 font-sans">
      {{ status }}
    </div>

    <form @submit.prevent="submit" class="space-y-5 font-sans">
      <div>
        <InputLabel for="email" value="ইমেইল" />
        <div class="relative mt-1.5">
          <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
          </div>
          <TextInput
            id="email"
            type="email"
            class="pl-10 bg-stone-50/60 focus:bg-white"
            v-model="form.email"
            required
            autofocus
            inputmode="email"
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
            placeholder="name@example.com"
            :aria-invalid="!!form.errors.email"
            :aria-describedby="form.errors.email ? 'email-error' : undefined"
          />
        </div>
        <InputError id="email-error" class="mt-1.5" :message="form.errors.email" />
      </div>

      <div>
        <div class="flex items-center justify-between">
          <InputLabel for="password" value="পাসওয়ার্ড" />
          <Link
            v-if="canResetPassword"
            href="/forgot-password"
            class="text-xs text-zinc-900 hover:text-black font-medium transition-colors"
          >
            পাসওয়ার্ড ভুলে গেছেন?
          </Link>
        </div>
        <div class="relative mt-1.5">
          <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
          </div>
          <TextInput
            id="password"
            :type="showPassword ? 'text' : 'password'"
            class="pl-10 pr-10 bg-stone-50/60 focus:bg-white"
            v-model="form.password"
            required
            autocomplete="current-password"
            placeholder="••••••••"
            :aria-invalid="!!form.errors.password"
            :aria-describedby="form.errors.password ? 'password-error' : undefined"
          />
          <button
            type="button"
            @click="showPassword = !showPassword"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600 focus-visible:outline-none focus-visible:text-zinc-900"
            :aria-label="showPassword ? 'পাসওয়ার্ড লুকান' : 'পাসওয়ার্ড দেখুন'"
          >
            <svg v-if="showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
            </svg>
            <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
          </button>
        </div>
        <InputError id="password-error" class="mt-1.5" :message="form.errors.password" />
      </div>

      <label class="flex items-center gap-2 cursor-pointer select-none">
        <Checkbox name="remember" v-model:checked="form.remember" />
        <span class="text-sm text-gray-600">আমাকে মনে রাখুন</span>
      </label>

      <PrimaryButton
        class="w-full justify-center py-2.5 text-sm font-semibold active:scale-[0.98] transition-transform"
        :class="{ 'opacity-50 cursor-not-allowed': form.processing }"
        :disabled="form.processing"
        :aria-busy="form.processing"
      >
        <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
        </svg>
        <span v-if="form.processing">লগইন হচ্ছে...</span>
        <span v-else>লগইন করুন</span>
      </PrimaryButton>

      <p class="text-center text-sm text-muted pt-1">
        অ্যাকাউন্ট নেই?
        <Link href="/register" class="text-zinc-900 hover:text-black font-semibold transition-colors">নিবন্ধন করুন</Link>
      </p>
    </form>
  </GuestLayout>
</template>
