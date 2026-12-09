<script setup>
import { watch } from 'vue'

const props = defineProps({
  show: { type: Boolean, default: false },
  title: { type: String, default: 'Confirm Action' },
  message: { type: String, default: 'Are you sure you want to continue?' },
  confirmText: { type: String, default: 'Delete' },
  cancelText: { type: String, default: 'Cancel' },
  processing: { type: Boolean, default: false },
})

const emit = defineEmits(['confirm', 'cancel'])

watch(
  () => props.show,
  (open) => {
    if (typeof document !== 'undefined') {
      document.body.style.overflow = open ? 'hidden' : ''
    }
  }
)
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition ease-out duration-150"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition ease-in duration-100"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="show"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-modal-title"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
        @click.self="!processing && emit('cancel')"
        @keydown.escape="!processing && emit('cancel')"
      >
        <div class="bg-white rounded-2xl shadow-xl border border-stone-200 max-w-md w-full overflow-hidden animate-scale-in">
          <div class="p-6">
            <div class="flex items-start gap-4">
              <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
              </div>
              <div>
                <h3 id="confirm-modal-title" class="text-lg font-semibold text-gray-900">{{ title }}</h3>
                <p class="mt-1.5 text-sm text-gray-600">{{ message }}</p>
              </div>
            </div>
          </div>
          <div class="px-6 py-4 bg-stone-50 border-t border-stone-200 flex justify-end gap-3">
            <button
              type="button"
              :disabled="processing"
              @click="emit('cancel')"
              class="btn-bangla btn-bangla-secondary btn-bangla-sm"
            >
              {{ cancelText }}
            </button>
            <button
              type="button"
              :disabled="processing"
              @click="emit('confirm')"
              class="btn-bangla btn-bangla-danger btn-bangla-sm"
            >
              <svg v-if="processing" class="animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0a12 12 0 00-8 20.784L6 18.137A7.96 7.96 0 014 12z" />
              </svg>
              <span>{{ processing ? 'Processing...' : confirmText }}</span>
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
