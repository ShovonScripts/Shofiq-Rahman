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

  <div class="py-4 sm:py-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
          <Link href="/dashboard" class="hover:text-zinc-900">Dashboard</Link>
          <span>/</span>
          <span class="text-zinc-900 font-medium">Series</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Series Management</h1>
        <p class="text-sm text-gray-500 mt-0.5">Group posts into multi-part serialized works.</p>
      </div>
      <Link
        href="/dashboard/series/create"
        class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-zinc-900 text-white text-sm font-medium hover:bg-black transition-colors shadow-sm self-start sm:self-auto"
      >
        + New Series
      </Link>
    </div>

    <div
      v-if="$page.props.flash?.success"
      class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium"
    >
      {{ $page.props.flash.success }}
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
      <div v-if="!seriesList.data?.length" class="p-12 text-center text-sm text-gray-500">
        No series yet. Create one to group multi-part posts.
      </div>

      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-100 text-sm">
          <thead class="bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
            <tr>
              <th class="px-5 py-3 text-left">Title</th>
              <th class="px-4 py-3 text-left">Status</th>
              <th class="px-4 py-3 text-left">Posts</th>
              <th class="px-4 py-3 text-left">Author</th>
              <th class="px-5 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 bg-white">
            <tr v-for="item in seriesList.data" :key="item.id" class="hover:bg-gray-50/60 transition-colors">
              <td class="px-5 py-3.5">
                <Link :href="`/dashboard/series/${item.id}/edit`" class="font-semibold text-gray-900 hover:underline">
                  {{ item.title }}
                </Link>
                <p class="text-xs text-gray-500 mt-0.5">/series/{{ item.slug }}</p>
              </td>
              <td class="px-4 py-3.5">
                <span
                  class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium capitalize"
                  :class="item.status === 'published'
                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                    : 'bg-amber-50 text-amber-700 border border-amber-200'"
                >
                  {{ item.status }}
                </span>
              </td>
              <td class="px-4 py-3.5 text-gray-700 font-medium">{{ item.posts_count }}</td>
              <td class="px-4 py-3.5 text-gray-600">{{ item.author || '—' }}</td>
              <td class="px-5 py-3.5 whitespace-nowrap">
                <div class="flex justify-end gap-1.5">
                  <Link
                    :href="`/dashboard/series/${item.id}/edit`"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-zinc-900 text-white hover:bg-black"
                  >
                    Edit
                  </Link>
                  <button
                    type="button"
                    @click="deleteTarget = item"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium border border-red-200 text-red-600 hover:bg-red-50"
                  >
                    Delete
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <ConfirmModal
    :show="Boolean(deleteTarget)"
    title="Delete Series"
    :message="`Delete '${deleteTarget?.title}'? Posts inside will remain intact but unlinked.`"
    confirm-label="Delete"
    @cancel="deleteTarget = null"
    @confirm="confirmDelete"
  />
</template>
