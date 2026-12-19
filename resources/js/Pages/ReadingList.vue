<script>
import { Head, Link } from '@inertiajs/vue3'
import axios from 'axios'
import AppLayout from '../Layouts/AppLayout.vue'

export default {
  name: 'ReadingList',
  layout: AppLayout,
  components: { Head, Link },
  props: {
    posts: {
      type: Array,
      default: () => [],
    },
    books: {
      type: Array,
      default: () => [],
    },
  },
  data() {
    return {
      activeTab: 'all',
      savedPosts: [...(this.posts || [])],
      savedBooks: [...(this.books || [])],
      removingKey: null,
      errorMessage: '',
    }
  },
  computed: {
    totalCount() {
      return this.savedPosts.length + this.savedBooks.length
    },
    showPosts() {
      return this.activeTab === 'all' || this.activeTab === 'posts'
    },
    showBooks() {
      return this.activeTab === 'all' || this.activeTab === 'books'
    },
  },
  methods: {
    async removeBookmark(type, id) {
      const key = `${type}-${id}`
      if (this.removingKey === key) return
      this.removingKey = key
      this.errorMessage = ''
      try {
        const { data } = await axios.post('/bookmarks/toggle', { type, id }, {
          headers: { Accept: 'application/json' },
        })
        if (!data.bookmarked) {
          if (type === 'post') {
            this.savedPosts = this.savedPosts.filter((p) => p.id !== id)
          } else {
            this.savedBooks = this.savedBooks.filter((b) => b.id !== id)
          }
        }
      } catch {
        this.errorMessage = 'তালিকা থেকে সরাতে সমস্যা হয়েছে! অনুগ্রহ করে আবার চেষ্টা করুন।'
      } finally {
        this.removingKey = null
      }
    },
  },
}
</script>

<template>
  <Head title="সংরক্ষিত তালিকা" />

  <div class="max-w-5xl mx-auto space-y-8">
    <!-- Header -->
    <header class="border-b border-stone-200 pb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
      <div>
        <p class="text-xs uppercase tracking-widest text-muted font-sans mb-1">ব্যক্তিগত পাঠাগার</p>
        <h1 class="text-3xl font-bold text-ink heading-bangla">সংরক্ষিত তালিকা</h1>
        <p class="text-sm text-muted font-sans mt-1">আপনার সংরক্ষিত লেখা এবং বইসমূহ ({{ totalCount }}টি)</p>
      </div>

      <!-- Filter Tabs -->
      <div class="inline-flex rounded-lg border border-stone-200 bg-white p-1 font-sans text-sm self-start sm:self-auto">
        <button
          type="button"
          @click="activeTab = 'all'"
          class="px-3 py-1.5 rounded-md transition-colors"
          :class="activeTab === 'all' ? 'bg-zinc-900 text-white' : 'text-gray-700 hover:bg-stone-100'"
        >
          সব ({{ totalCount }})
        </button>
        <button
          type="button"
          @click="activeTab = 'posts'"
          class="px-3 py-1.5 rounded-md transition-colors"
          :class="activeTab === 'posts' ? 'bg-zinc-900 text-white' : 'text-gray-700 hover:bg-stone-100'"
        >
          লেখালেখি ({{ savedPosts.length }})
        </button>
        <button
          type="button"
          @click="activeTab = 'books'"
          class="px-3 py-1.5 rounded-md transition-colors"
          :class="activeTab === 'books' ? 'bg-zinc-900 text-white' : 'text-gray-700 hover:bg-stone-100'"
        >
          বই ({{ savedBooks.length }})
        </button>
      </div>
    </header>

    <div
      v-if="errorMessage"
      role="alert"
      class="bg-red-50 border border-red-200 text-red-800 rounded-xl px-4 py-3 text-sm font-sans"
    >
      {{ errorMessage }}
    </div>

    <!-- Empty State -->
    <div
      v-if="totalCount === 0"
      class="bg-white border border-stone-200 rounded-2xl p-10 text-center space-y-4"
    >
      <div class="w-12 h-12 rounded-full bg-stone-100 text-zinc-700 mx-auto grid place-items-center">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
          <path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
        </svg>
      </div>
      <h2 class="text-xl font-semibold text-ink heading-bangla">আপনার সংরক্ষিত তালিকা খালি</h2>
      <p class="text-sm text-muted font-sans max-w-md mx-auto">
        যেকোনো লেখা বা বইয়ের পাতায় গিয়ে "সংরক্ষণ" বোতামে ক্লিক করলে তা এখানে জমা থাকবে।
      </p>
      <div class="flex justify-center gap-3 pt-2 font-sans">
        <Link href="/blog" class="px-4 py-2 rounded-lg bg-zinc-900 text-white text-sm font-medium hover:bg-black">
          লেখালেখি দেখুন
        </Link>
        <Link href="/books" class="px-4 py-2 rounded-lg border border-stone-300 text-ink text-sm font-medium hover:bg-stone-100">
          বইয়ের তালিকা
        </Link>
      </div>
    </div>

    <!-- Saved Posts -->
    <section v-if="showPosts && savedPosts.length > 0" class="space-y-4">
      <h2 class="text-xl font-bold text-ink heading-bangla">সংরক্ষিত লেখালেখি</h2>
      <div class="grid gap-4 sm:grid-cols-2">
        <article
          v-for="post in savedPosts"
          :key="`post-${post.id}`"
          class="bg-white border border-stone-200 rounded-xl p-5 flex flex-col justify-between gap-4 hover:border-zinc-400 transition-colors"
        >
          <div class="space-y-2">
            <div class="flex items-center justify-between gap-2 text-xs text-muted font-sans">
              <span>{{ post.published_at || '' }}</span>
              <span v-if="post.reading_time">{{ post.reading_time }} মিনিট পাঠ</span>
            </div>
            <Link :href="`/lekha/${post.slug}`" class="block group">
              <h3 class="text-lg font-bold text-ink heading-bangla group-hover:underline">
                {{ post.title }}
              </h3>
            </Link>
            <p v-if="post.excerpt" class="text-sm text-gray-600 line-clamp-2 font-sans">
              {{ post.excerpt }}
            </p>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-stone-100 text-xs font-sans">
            <span class="text-muted">সংরক্ষিত: {{ post.saved_at || 'সম্প্রতি' }}</span>
            <button
              type="button"
              @click="removeBookmark('post', post.id)"
              :disabled="removingKey === `post-${post.id}`"
              class="text-red-700 hover:text-red-900 font-medium disabled:opacity-50"
            >
              সরিয়ে ফেলুন
            </button>
          </div>
        </article>
      </div>
    </section>

    <!-- Saved Books -->
    <section v-if="showBooks && savedBooks.length > 0" class="space-y-4">
      <h2 class="text-xl font-bold text-ink heading-bangla">সংরক্ষিত বই</h2>
      <div class="grid gap-4 sm:grid-cols-2">
        <article
          v-for="book in savedBooks"
          :key="`book-${book.id}`"
          class="bg-white border border-stone-200 rounded-xl p-5 flex gap-4 hover:border-zinc-400 transition-colors"
        >
          <Link :href="`/books/${book.slug}`" class="shrink-0">
            <img
              v-if="book.cover_url"
              :src="book.cover_url"
              :alt="book.title"
              class="w-20 h-28 object-cover rounded-lg border border-stone-200"
            />
            <div v-else class="w-20 h-28 rounded-lg bg-stone-100 border border-stone-200 grid place-items-center text-xs text-muted font-sans">
              বই
            </div>
          </Link>

          <div class="flex-1 flex flex-col justify-between min-w-0">
            <div>
              <Link :href="`/books/${book.slug}`" class="block group">
                <h3 class="text-lg font-bold text-ink heading-bangla group-hover:underline truncate">
                  {{ book.title }}
                </h3>
              </Link>
              <p v-if="book.subtitle" class="text-sm text-gray-600 line-clamp-2 font-sans mt-1">
                {{ book.subtitle }}
              </p>
              <p v-if="book.author" class="text-xs text-muted font-sans mt-1">
                {{ book.author }}
              </p>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-stone-100 text-xs font-sans mt-3">
              <span class="text-muted">সংরক্ষিত: {{ book.saved_at || 'সম্প্রতি' }}</span>
              <button
                type="button"
                @click="removeBookmark('book', book.id)"
                :disabled="removingKey === `book-${book.id}`"
                class="text-red-700 hover:text-red-900 font-medium disabled:opacity-50"
              >
                সরিয়ে ফেলুন
              </button>
            </div>
          </div>
        </article>
      </div>
    </section>
  </div>
</template>
