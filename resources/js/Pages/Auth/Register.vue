<script setup>
import { ref } from 'vue'
import GuestLayout from '@/Layouts/GuestLayout.vue'
import InputError from '@/Components/InputError.vue'
import InputLabel from '@/Components/InputLabel.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import TextInput from '@/Components/TextInput.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'

const showPassword = ref(false)

const form = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})

const submit = () => {
  form.post('/register', {
    onFinish: () => form.reset('password', 'password_confirmation'),
  })
}
</script>

<template>
  <GuestLayout>
    <Head title="নিবন্ধন" />

    <div class="text-center mb-6">
      <h2 class="text-2xl font-bold text-ink heading-bangla">নতুন অ্যাকাউন্ট</h2>
      <p class="text-sm text-muted mt-1 font-sans">মন্তব্য করতে ও লেখা সংরক্ষণ করতে যুক্ত হোন</p>
    </div>

    <form @submit.prevent="submit" class="space-y-4 font-sans">
      <div>
        <InputLabel for="name" value="নাম" />
        <div class="relative mt-1.5">
          <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
          </div>
          <TextInput
            id="name"
            type="text"
            class="pl-10 bg-stone-50/60 focus:bg-white"
            v-model="form.name"
            required
            autofocus
            autocomplete="name"
            placeholder="আপনার পুরো নাম"
          />
        </div>
        <InputError class="mt-1.5" :message="form.errors.name" />
      </div>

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
            autocomplete="username"
            placeholder="name@example.com"
          />
        </div>
        <InputError class="mt-1.5" :message="form.errors.email" />
      </div>

      <div>
        <InputLabel for="password" value="পাসওয়ার্ড" />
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
            autocomplete="new-password"
            placeholder="কমপক্ষে ৮ অক্ষর"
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
        <InputError class="mt-1.5" :message="form.errors.password" />
      </div>

      <div>
        <InputLabel for="password_confirmation" value="পাসওয়ার্ড নিশ্চিত করুন" />
        <div class="relative mt-1.5">
          <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <TextInput
            id="password_confirmation"
            :type="showPassword ? 'text' : 'password'"
            class="pl-10 bg-stone-50/60 focus:bg-white"
            v-model="form.password_confirmation"
            required
            autocomplete="new-password"
            placeholder="পাসওয়ার্ড আবার লিখুন"
          />
        </div>
        <InputError class="mt-1.5" :message="form.errors.password_confirmation" />
      </div>

      <PrimaryButton
        class="w-full justify-center py-2.5 text-sm font-semibold active:scale-[0.98] transition-transform"
        :class="{ 'opacity-50 cursor-not-allowed': form.processing }"
        :disabled="form.processing"
      >
        <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
        </svg>
        <span v-if="form.processing">অ্যাকাউন্ট তৈরি হচ্ছে...</span>
        <span v-else>নিবন্ধন করুন</span>
      </PrimaryButton>

      <p class="text-center text-sm text-muted pt-1">
        ইতিমধ্যেই অ্যাকাউন্ট আছে?
        <Link href="/login" class="text-zinc-900 hover:text-black font-semibold transition-colors">লগইন করুন</Link>
      </p>
    </form>
  </GuestLayout>
</template>
