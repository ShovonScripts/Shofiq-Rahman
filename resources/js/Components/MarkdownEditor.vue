<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import MarkdownIt from 'markdown-it'
import DOMPurify from 'dompurify'

const props = defineProps({
  modelValue: { type: String, default: '' },
  id: { type: String, default: 'markdown-editor' },
  placeholder: { type: String, default: 'আপনার লেখা শুরু করুন... (Markdown সমর্থিত)' },
  disabled: { type: Boolean, default: false },
  hasError: { type: Boolean, default: false },
  minHeight: { type: String, default: '420px' },
  autofocus: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])

const md = new MarkdownIt({ html: false, linkify: true, breaks: true })

const textareaRef = ref(null)
const mode = ref('write') // 'write' | 'split' | 'preview'
const isFullscreen = ref(false)

// Inline insert popover ('link' | 'image' | null)
const insertModal = ref(null)
const insertText = ref('')
const insertUrl = ref('')
const savedSelection = ref({ start: 0, end: 0 })

// Lightweight undo/redo stack
const history = ref([props.modelValue || ''])
const historyIndex = ref(0)
let ignoreNextHistory = false
let historyTimer = null

watch(
  () => props.modelValue,
  (val) => {
    if (ignoreNextHistory) {
      ignoreNextHistory = false
      return
    }
    const next = val ?? ''
    if (history.value[historyIndex.value] === next) return
    clearTimeout(historyTimer)
    historyTimer = setTimeout(() => {
      if (history.value[historyIndex.value] === next) return
      history.value = history.value.slice(0, historyIndex.value + 1)
      history.value.push(next)
      if (history.value.length > 80) history.value.shift()
      else historyIndex.value++
    }, 350)
  }
)

const canUndo = computed(() => historyIndex.value > 0)
const canRedo = computed(() => historyIndex.value < history.value.length - 1)

const value = computed({
  get: () => props.modelValue ?? '',
  set: (v) => emit('update:modelValue', v),
})

const previewHtml = computed(() => {
  if (!value.value.trim()) {
    return '<p class="text-gray-400 italic">এখানে আপনার লেখার লাইভ প্রিভিউ দেখা যাবে…</p>'
  }
  return DOMPurify.sanitize(md.render(value.value))
})

const wordCount = computed(() => {
  const cleaned = value.value
    .replace(/```[\s\S]*?```/g, ' ')
    .replace(/[#>*_`~[\]()\-!]/g, ' ')
    .trim()
  if (!cleaned) return 0
  return cleaned.split(/\s+/).filter(Boolean).length
})

const charCount = computed(() => value.value.length)

const readingTime = computed(() => {
  if (!wordCount.value) return 0
  return Math.max(1, Math.ceil(wordCount.value / 200))
})

const commitImmediate = (nextText, selStart, selEnd) => {
  history.value = history.value.slice(0, historyIndex.value + 1)
  history.value.push(nextText)
  if (history.value.length > 80) history.value.shift()
  else historyIndex.value++
  ignoreNextHistory = true
  emit('update:modelValue', nextText)
  nextTick(() => {
    const el = textareaRef.value
    if (!el) return
    el.focus()
    if (typeof selStart === 'number' && typeof selEnd === 'number') {
      el.setSelectionRange(selStart, selEnd)
    }
  })
}

const undo = () => {
  if (!canUndo.value || props.disabled) return
  historyIndex.value--
  ignoreNextHistory = true
  emit('update:modelValue', history.value[historyIndex.value])
  nextTick(() => textareaRef.value?.focus())
}

const redo = () => {
  if (!canRedo.value || props.disabled) return
  historyIndex.value++
  ignoreNextHistory = true
  emit('update:modelValue', history.value[historyIndex.value])
  nextTick(() => textareaRef.value?.focus())
}

const wrapSelection = (before, after = before, fallback = 'টেক্সট') => {
  const el = textareaRef.value
  if (!el || props.disabled) return
  if (mode.value === 'preview') mode.value = 'write'

  const start = el.selectionStart ?? value.value.length
  const end = el.selectionEnd ?? value.value.length
  const selected = value.value.slice(start, end)
  const content = selected || fallback
  const next = value.value.slice(0, start) + before + content + after + value.value.slice(end)
  commitImmediate(next, start + before.length, start + before.length + content.length)
}

const prefixLines = (prefix) => {
  const el = textareaRef.value
  if (!el || props.disabled) return
  if (mode.value === 'preview') mode.value = 'write'

  const start = el.selectionStart ?? value.value.length
  const end = el.selectionEnd ?? value.value.length
  const lineStart = value.value.lastIndexOf('\n', start - 1) + 1
  const lineEndRaw = value.value.indexOf('\n', end)
  const lineEnd = lineEndRaw === -1 ? value.value.length : lineEndRaw
  const block = value.value.slice(lineStart, lineEnd)
  const lines = block.split('\n')

  let updated
  if (prefix === '1. ') {
    updated = lines.map((line, idx) => `${idx + 1}. ${line.replace(/^\d+\.\s+/, '')}`).join('\n')
  } else {
    const allHave = lines.every((l) => l.startsWith(prefix))
    updated = lines
      .map((line) => (allHave ? line.slice(prefix.length) : `${prefix}${line.replace(/^#{1,6}\s+/, '')}`))
      .join('\n')
  }

  const next = value.value.slice(0, lineStart) + updated + value.value.slice(lineEnd)
  commitImmediate(next, lineStart, lineStart + updated.length)
}

const insertBlock = (snippet, cursorOffset = null) => {
  const el = textareaRef.value
  if (!el || props.disabled) return
  if (mode.value === 'preview') mode.value = 'write'

  const start = el.selectionStart ?? value.value.length
  const end = el.selectionEnd ?? value.value.length
  const needsLeadingBreak = start > 0 && value.value[start - 1] !== '\n'
  const prefix = needsLeadingBreak ? '\n\n' : ''
  const next = value.value.slice(0, start) + prefix + snippet + value.value.slice(end)
  const pos = cursorOffset !== null ? start + prefix.length + cursorOffset : start + prefix.length + snippet.length
  commitImmediate(next, pos, pos)
}

const openInsert = (type) => {
  if (props.disabled) return
  const el = textareaRef.value
  const start = el?.selectionStart ?? value.value.length
  const end = el?.selectionEnd ?? value.value.length
  savedSelection.value = { start, end }
  insertText.value = value.value.slice(start, end)
  insertUrl.value = ''
  insertModal.value = type
}

const closeInsert = () => {
  insertModal.value = null
  insertText.value = ''
  insertUrl.value = ''
  nextTick(() => textareaRef.value?.focus())
}

const applyInsert = () => {
  const url = insertUrl.value.trim()
  if (!url) return
  const { start, end } = savedSelection.value
  const label = insertText.value.trim() || (insertModal.value === 'image' ? 'ছবি' : 'লিংক')
  const snippet = insertModal.value === 'image' ? `![${label}](${url})` : `[${label}](${url})`
  const next = value.value.slice(0, start) + snippet + value.value.slice(end)
  insertModal.value = null
  commitImmediate(next, start + snippet.length, start + snippet.length)
}

const toggleFullscreen = () => {
  isFullscreen.value = !isFullscreen.value
  if (isFullscreen.value && mode.value === 'write') {
    mode.value = 'split'
  }
  nextTick(() => textareaRef.value?.focus())
}

const onKeydown = (e) => {
  const mod = e.ctrlKey || e.metaKey

  if (e.key === 'Tab') {
    e.preventDefault()
    const el = textareaRef.value
    if (!el) return
    const start = el.selectionStart
    const end = el.selectionEnd
    const next = value.value.slice(0, start) + '  ' + value.value.slice(end)
    commitImmediate(next, start + 2, start + 2)
    return
  }

  if (!mod) return

  const key = e.key.toLowerCase()
  if (key === 'b') {
    e.preventDefault()
    wrapSelection('**', '**', 'বোল্ড লেখা')
  } else if (key === 'i') {
    e.preventDefault()
    wrapSelection('*', '*', 'ইটালিক লেখা')
  } else if (key === 'k') {
    e.preventDefault()
    openInsert('link')
  } else if (key === 'z' && !e.shiftKey) {
    if (canUndo.value) {
      e.preventDefault()
      undo()
    }
  } else if ((key === 'z' && e.shiftKey) || key === 'y') {
    if (canRedo.value) {
      e.preventDefault()
      redo()
    }
  }
}

const onGlobalKeydown = (e) => {
  if (e.key === 'Escape') {
    if (insertModal.value) {
      closeInsert()
    } else if (isFullscreen.value) {
      isFullscreen.value = false
    }
  }
}

onMounted(() => {
  window.addEventListener('keydown', onGlobalKeydown)
  if (props.autofocus) {
    nextTick(() => textareaRef.value?.focus())
  }
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onGlobalKeydown)
  clearTimeout(historyTimer)
})
</script>

<template>
  <div
    :class="[
      'flex flex-col rounded-xl border bg-white shadow-sm overflow-hidden transition-all duration-200',
      hasError ? 'border-red-400 ring-1 ring-red-400' : 'border-gray-200 focus-within:border-zinc-900 focus-within:ring-1 focus-within:ring-zinc-900',
      isFullscreen ? 'fixed inset-0 z-[100] rounded-none border-0 shadow-2xl' : '',
    ]"
  >
    <!-- Top Toolbar -->
    <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-stone-50 border-b border-gray-200">
      <!-- Formatting buttons -->
      <div class="flex flex-wrap items-center gap-0.5">
        <button
          type="button"
          class="editor-btn"
          title="শিরোনাম ২ (H2)"
          :disabled="disabled"
          @click="prefixLines('## ')"
        >
          H2
        </button>
        <button
          type="button"
          class="editor-btn"
          title="শিরোনাম ৩ (H3)"
          :disabled="disabled"
          @click="prefixLines('### ')"
        >
          H3
        </button>
        <button
          type="button"
          class="editor-btn"
          title="শিরোনাম ৪ (H4)"
          :disabled="disabled"
          @click="prefixLines('#### ')"
        >
          H4
        </button>

        <span class="mx-1 h-4 w-px bg-gray-300" aria-hidden="true" />

        <button
          type="button"
          class="editor-btn font-bold"
          title="বোল্ড (Ctrl+B)"
          :disabled="disabled"
          @click="wrapSelection('**', '**', 'বোল্ড লেখা')"
        >
          B
        </button>
        <button
          type="button"
          class="editor-btn italic font-serif"
          title="ইটালিক (Ctrl+I)"
          :disabled="disabled"
          @click="wrapSelection('*', '*', 'ইটালিক লেখা')"
        >
          I
        </button>
        <button
          type="button"
          class="editor-btn line-through"
          title="স্ট্রাইকথ্রু"
          :disabled="disabled"
          @click="wrapSelection('~~', '~~', 'কাটা লেখা')"
        >
          S
        </button>
        <button
          type="button"
          class="editor-btn font-mono text-xs"
          title="ইনলাইন কোড"
          :disabled="disabled"
          @click="wrapSelection('`', '`', 'code')"
        >
          &lt;/&gt;
        </button>

        <span class="mx-1 h-4 w-px bg-gray-300" aria-hidden="true" />

        <button
          type="button"
          class="editor-btn"
          title="উদ্ধৃতি (Blockquote)"
          :disabled="disabled"
          @click="prefixLines('> ')"
        >
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M7.17 6A5 5 0 002 11v7h7v-7H5.2A3 3 0 018 8.17V6h-.83zm10 0A5 5 0 0012 11v7h7v-7h-3.8A3 3 0 0118 8.17V6h-.83z" />
          </svg>
        </button>
        <button
          type="button"
          class="editor-btn"
          title="বুলেট তালিকা"
          :disabled="disabled"
          @click="prefixLines('- ')"
        >
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" d="M8 6h13M8 12h13M8 18h13" />
            <circle cx="4" cy="6" r="1" fill="currentColor" />
            <circle cx="4" cy="12" r="1" fill="currentColor" />
            <circle cx="4" cy="18" r="1" fill="currentColor" />
          </svg>
        </button>
        <button
          type="button"
          class="editor-btn"
          title="নম্বর তালিকা"
          :disabled="disabled"
          @click="prefixLines('1. ')"
        >
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" d="M10 6h11M10 12h11M10 18h11M4 6h1v4M4 10h2M4 14h2v2H4v2h2" />
          </svg>
        </button>
        <button
          type="button"
          class="editor-btn"
          title="বিভাজক রেখা"
          :disabled="disabled"
          @click="insertBlock('---\n\n')"
        >
          ―
        </button>
        <button
          type="button"
          class="editor-btn"
          title="কোড ব্লক"
          :disabled="disabled"
          @click="insertBlock('```\n\n```\n', 4)"
        >
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16 18l6-6-6-6M8 6l-6 6 6 6" />
          </svg>
        </button>

        <span class="mx-1 h-4 w-px bg-gray-300" aria-hidden="true" />

        <button
          type="button"
          class="editor-btn"
          title="লিংক যুক্ত করুন (Ctrl+K)"
          :disabled="disabled"
          @click="openInsert('link')"
        >
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
          </svg>
        </button>
        <button
          type="button"
          class="editor-btn"
          title="ছবির লিংক যুক্ত করুন"
          :disabled="disabled"
          @click="openInsert('image')"
        >
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <rect x="3" y="3" width="18" height="18" rx="2" />
            <circle cx="8.5" cy="8.5" r="1.5" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 15l-5-5L5 21" />
          </svg>
        </button>

        <span class="mx-1 h-4 w-px bg-gray-300 hidden sm:inline-block" aria-hidden="true" />

        <button
          type="button"
          class="editor-btn hidden sm:inline-flex"
          title="আনডু (Ctrl+Z)"
          :disabled="disabled || !canUndo"
          @click="undo"
        >
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 010 10H9M3 10l4-4M3 10l4 4" />
          </svg>
        </button>
        <button
          type="button"
          class="editor-btn hidden sm:inline-flex"
          title="রিডু (Ctrl+Y)"
          :disabled="disabled || !canRedo"
          @click="redo"
        >
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 10H11a5 5 0 000 10h4M21 10l-4-4M21 10l-4 4" />
          </svg>
        </button>
      </div>

      <!-- Mode Switcher & Fullscreen -->
      <div class="flex items-center gap-2">
        <div class="inline-flex rounded-lg bg-gray-200/80 p-0.5 text-xs font-medium">
          <button
            type="button"
            class="px-2.5 py-1 rounded-md transition-colors"
            :class="mode === 'write' ? 'bg-white text-zinc-900 shadow-sm' : 'text-gray-600 hover:text-zinc-900'"
            @click="mode = 'write'"
          >
            Write
          </button>
          <button
            type="button"
            class="hidden md:inline-block px-2.5 py-1 rounded-md transition-colors"
            :class="mode === 'split' ? 'bg-white text-zinc-900 shadow-sm' : 'text-gray-600 hover:text-zinc-900'"
            @click="mode = 'split'"
          >
            Split
          </button>
          <button
            type="button"
            class="px-2.5 py-1 rounded-md transition-colors"
            :class="mode === 'preview' ? 'bg-white text-zinc-900 shadow-sm' : 'text-gray-600 hover:text-zinc-900'"
            @click="mode = 'preview'"
          >
            Preview
          </button>
        </div>

        <button
          type="button"
          class="editor-btn"
          :title="isFullscreen ? 'ফুলস্ক্রিন বন্ধ করুন (Esc)' : 'ফোকাস / ফুলস্ক্রিন মোড'"
          @click="toggleFullscreen"
        >
          <svg v-if="!isFullscreen" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3" />
          </svg>
          <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 9L4 4m0 0v4m0-4h4m7 5l5-5m0 0v4m0-4h-4M9 15l-5 5m0 0v-4m0 4h4m7-5l5 5m0 0v-4m0 4h-4" />
          </svg>
        </button>
      </div>
    </div>

    <!-- Inline Link / Image Insert Bar -->
    <div
      v-if="insertModal"
      class="flex flex-wrap items-center gap-2 px-3 py-2.5 bg-amber-50/70 border-b border-amber-200 text-sm"
    >
      <span class="font-medium text-amber-900">
        {{ insertModal === 'image' ? 'ছবি যুক্ত করুন:' : 'লিংক যুক্ত করুন:' }}
      </span>
      <input
        v-model="insertText"
        type="text"
        :placeholder="insertModal === 'image' ? 'বর্ণনা (alt text)' : 'প্রদর্শিত লেখা'"
        class="flex-1 min-w-[140px] rounded-md border border-gray-300 px-2.5 py-1 text-sm focus:border-zinc-900 focus:ring-zinc-900"
        @keydown.enter.prevent="applyInsert"
      />
      <input
        v-model="insertUrl"
        type="url"
        placeholder="https://..."
        class="flex-1 min-w-[200px] rounded-md border border-gray-300 px-2.5 py-1 text-sm focus:border-zinc-900 focus:ring-zinc-900"
        @keydown.enter.prevent="applyInsert"
      />
      <button
        type="button"
        class="px-3 py-1 rounded-md bg-zinc-900 text-white text-xs font-medium hover:bg-black"
        @click="applyInsert"
      >
        যুক্ত করুন
      </button>
      <button
        type="button"
        class="px-2.5 py-1 rounded-md text-gray-600 hover:bg-gray-200 text-xs"
        @click="closeInsert"
      >
        বাতিল
      </button>
    </div>

    <!-- Editor / Preview Workspace -->
    <div
      class="flex-1 grid min-h-0"
      :class="mode === 'split' ? 'md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-gray-200' : 'grid-cols-1'"
      :style="isFullscreen ? {} : { minHeight }"
    >
      <!-- Write pane -->
      <textarea
        v-show="mode === 'write' || mode === 'split'"
        :id="id"
        ref="textareaRef"
        v-model="value"
        :disabled="disabled"
        :placeholder="placeholder"
        class="w-full h-full resize-y border-0 bg-white px-5 py-4 text-[15px] leading-8 text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-0 font-sans"
        :class="isFullscreen ? 'min-h-0 resize-none px-8 py-6 max-w-4xl mx-auto w-full' : ''"
        :style="isFullscreen ? {} : { minHeight }"
        @keydown="onKeydown"
      />

      <!-- Live Preview pane -->
      <div
        v-show="mode === 'preview' || mode === 'split'"
        class="overflow-y-auto bg-[#fcfbf8] px-6 py-5"
        :style="isFullscreen ? {} : { minHeight, maxHeight: '72vh' }"
      >
        <div
          class="prose prose-zinc max-w-none leading-relaxed font-serif prose-headings:font-serif prose-headings:text-zinc-900 prose-a:text-zinc-900 prose-a:underline prose-blockquote:border-zinc-900 prose-blockquote:bg-stone-100/70 prose-blockquote:py-1 prose-blockquote:px-4 prose-blockquote:rounded-r-lg"
          v-html="previewHtml"
        />
      </div>
    </div>

    <!-- Status Bar Footer -->
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 bg-stone-50 border-t border-gray-200 text-xs text-gray-500">
      <div class="flex items-center gap-3 flex-wrap">
        <span><strong>{{ wordCount }}</strong> শব্দ</span>
        <span><strong>{{ charCount }}</strong> অক্ষর</span>
        <span v-if="readingTime">~<strong>{{ readingTime }}</strong> মিনিট পাঠ</span>
      </div>
      <div class="hidden sm:flex items-center gap-2 text-[11px] text-gray-400">
        <span>Ctrl+B বোল্ড</span>
        <span>•</span>
        <span>Ctrl+I ইটালিক</span>
        <span>•</span>
        <span>Ctrl+K লিংক</span>
        <span>•</span>
        <span>Markdown</span>
      </div>
    </div>
  </div>
</template>

<style scoped>
.editor-btn {
  @apply inline-flex items-center justify-center min-w-[28px] h-7 px-1.5 rounded-md text-xs font-medium text-gray-700 hover:bg-gray-200/80 hover:text-zinc-900 disabled:opacity-40 disabled:cursor-not-allowed transition-colors;
}
</style>
