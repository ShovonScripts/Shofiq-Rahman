<script>
import { ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import axios from 'axios'

export default {
  name: 'BookmarkButton',
  props: {
    type: { type: String, required: true },
    id: { type: Number, required: true },
    initiallyBookmarked: { type: Boolean, default: false },
  },
  emits: ['toggled'],
  setup(props, { emit }) {
    const page = usePage()
    const bookmarked = ref(props.initiallyBookmarked)
    const loading = ref(false)
    const error = ref('')

    watch(() => props.initiallyBookmarked, (nextVal) => {
      bookmarked.value = nextVal
    })

    const toggle = async () => {
      if (loading.value) return
      if (!page.props.auth?.user) {
        router.visit('/login')
        return
      }

      loading.value = true
      error.value = ''
      try {
        const { data } = await axios.post('/bookmarks/toggle', {
          type: props.type,
          id: props.id,
        }, { headers: { Accept: 'application/json' } })
        bookmarked.value = Boolean(data.bookmarked)
        emit('toggled', { type: props.type, id: props.id, bookmarked: bookmarked.value })
      } catch (failure) {
        if (failure.response?.status === 401) {
          router.visit('/login')
        } else {
          error.value = 'সংরক্ষণ করতে সমস্যা হয়েছে! আবার চেষ্টা করুন।'
        }
      } finally {
        loading.value = false
      }
    }

    return { bookmarked, toggle, loading, error }
  },
}
</script>

<template>
  <div class="inline-flex items-center gap-2">
    <button
      type="button"
      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 font-sans"
      :class="bookmarked
        ? 'bg-zinc-900 text-white border border-zinc-900 hover:bg-black'
        : 'bg-gray-50 text-gray-700 border border-gray-200 hover:bg-gray-100'"
      @click="toggle"
      :disabled="loading"
      :aria-pressed="bookmarked"
      :aria-label="bookmarked ? 'সংরক্ষণ থেকে সরান' : 'পড়ার তালিকায় সংরক্ষণ করুন'"
    >
      <svg v-if="loading" class="animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0a12 12 0 00-8 20.784L6 18.137A7.96 7.96 0 014 12z" />
      </svg>
      <svg v-else class="w-4 h-4" :class="bookmarked ? 'fill-current' : 'fill-none'" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
      </svg>
      <span>{{ bookmarked ? 'সংরক্ষিত' : 'সংরক্ষণ' }}</span>
    </button>
    <p v-if="error" class="text-sm text-red-600 font-sans">{{ error }}</p>
  </div>
</template>
