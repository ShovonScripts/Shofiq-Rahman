<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import AdminLayout from '../../../Layouts/AdminLayout.vue'
import ConfirmModal from '../../../Components/ConfirmModal.vue'

defineOptions({ layout: AdminLayout })

defineProps({
  seriesList: { type: Object, required: true },
})

const deleteTarget = ref(null)

const confirmDelete = () => {
  if (!deleteTarget.value) return
  router.delete(`/dashboard/series/${deleteTarget.value.id}`, {
    preserveScroll: true,
    onFinish: () => {
      deleteTarget.value = null
    },
  })
}
</script>

<template>
  <Head title="Series" />

  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Series</h1>
        <p class="text-sm text-gray-500 mt-1">Group posts into multi-part serialized works.</p>
      </div>
      <Link
        href="/dashboard/series/create"
        class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-zinc-900 text-white text-sm font-medium hover:bg-black transition-colors"
      >
        + New Series
      </Link>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
      <div v-if="!seriesList.data?.length" class="p-10 text-center text-sm text-gray-500">
        No series yet. Create one to group multi-part posts.
      </div>

      <table v-else class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-3 text-left font-medium text-gray-600">Title</th>
            <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
            <th class="px-4 py-3 text-left font-medium text-gray-600">Posts</th>
            <th class="px-4 py-3 text-left font-medium text-gray-600">Author</th>
            <th class="px-4 py-3 text-right font-medium text-gray-600">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="item in seriesList.data" :key="item.id" class="hover:bg-gray-50">
            <td class="px-4 py-3 font-medium text-gray-900">
              <Link :href="`/dashboard/series/${item.id}/edit`" class="hover:underline">
                {{ item.title }}
              </Link>
              <p class="text-xs text-gray-500 font-normal">/series/{{ item.slug }}</p>
            </td>
            <td class="px-4 py-3">
              <span
                class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium"
                :class="item.status === 'published'
                  ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                  : 'bg-gray-100 text-gray-700 border border-gray-200'"
              >
                {{ item.status }}
              </span>
            </td>
            <td class="px-4 py-3 text-gray-700">{{ item.posts_count }}</td>
            <td class="px-4 py-3 text-gray-600">{{ item.author || '—' }}</td>
            <td class="px-4 py-3 text-right space-x-3">
              <Link :href="`/dashboard/series/${item.id}/edit`" class="text-zinc-900 hover:underline font-medium">
                Edit
              </Link>
              <button
                type="button"
                @click="deleteTarget = item"
                class="text-red-600 hover:underline font-medium"
              >
                Delete
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <ConfirmModal
    :show="Boolean(deleteTarget)"
    title="Delete Series"
    :message="`Delete '${deleteTarget?.title}'? Posts inside will remain intact but unlinked.`"
    confirm-label="Delete"
    @close="deleteTarget = null"
    @confirm="confirmDelete"
  />
</template>
