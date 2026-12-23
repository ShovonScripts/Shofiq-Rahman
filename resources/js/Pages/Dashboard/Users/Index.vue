<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import ConfirmModal from '@/Components/ConfirmModal.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
  filters: { type: Object, default: () => ({}) },
  users: {
    type: Object,
    default: () => ({
      data: [], total: 0, from: 0, to: 0, current_page: 1, last_page: 1,
      prev_page_url: null, next_page_url: null,
    }),
  },
})

const q = ref(props.filters?.q ?? '')
const resetTarget = ref(null)
const showResetModal = ref(false)
const deleting = ref(null)
const deletingBusy = ref(false)

const createForm = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role: 'reader',
})

const resetForm = useForm({
  password: '',
  password_confirmation: '',
})

const search = () => {
  router.get('/dashboard/users', { q: q.value }, { preserveState: true, preserveScroll: true })
}

const createUser = () => {
  if (createForm.password !== createForm.password_confirmation) {
    createForm.setError('password_confirmation', 'Passwords do not match')
    return
  }
  createForm.post('/dashboard/users', {
    preserveScroll: true,
    onSuccess: () => createForm.reset('name', 'email', 'password', 'password_confirmation', 'role'),
  })
}

const changeRole = (id, role) => {
  useForm({ role }).patch(`/dashboard/users/${id}/role`, { preserveScroll: true })
}

const toggleActive = (id) => {
  router.patch(`/dashboard/users/${id}/toggle-active`, {}, { preserveScroll: true })
}

const openReset = (user) => {
  resetTarget.value = user
  resetForm.reset('password', 'password_confirmation')
  resetForm.clearErrors()
  showResetModal.value = true
}

const doReset = () => {
  if (!resetTarget.value) return
  resetForm.post(`/dashboard/users/${resetTarget.value.id}/reset-password`, {
    preserveScroll: true,
    onSuccess: () => {
      showResetModal.value = false
      resetTarget.value = null
    },
  })
}

const executeDelete = () => {
  if (!deleting.value) return
  deletingBusy.value = true
  router.delete(`/dashboard/users/${deleting.value.id}`, {
    preserveScroll: true,
    onFinish: () => {
      deletingBusy.value = false
      deleting.value = null
    },
  })
}

const activeCount = computed(() => props.users.data.filter(u => u.is_active).length)
const verifiedCount = computed(() => props.users.data.filter(u => u.email_verified_at).length)
const adminCount = computed(() => props.users.data.filter(u => u.role === 'admin').length)

const formatDate = (date) => {
  if (!date) return '—'
  const d = new Date(date)
  if (isNaN(d.getTime())) return '—'
  return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
}
</script>

<template>
  <Head title="Users" />

  <div class="py-4 sm:py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <nav class="text-xs font-medium text-gray-500 mb-1 flex items-center gap-1.5">
          <Link :href="route('dashboard')" class="hover:text-gray-900 transition-colors">Dashboard</Link>
          <span>/</span>
          <span class="text-gray-900">Users</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Users</h1>
        <p class="text-sm text-gray-500 mt-0.5">Manage accounts, roles, active status, and password resets.</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <div class="relative">
          <input
            v-model="q"
            @keyup.enter="search"
            type="text"
            placeholder="Search name or email..."
            class="pl-9 pr-3.5 py-2 rounded-lg border border-gray-300 text-sm text-gray-900 w-56 sm:w-64 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900 transition-colors"
          />
          <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </div>
        <button
          type="button"
          @click="search"
          class="px-3.5 py-2 rounded-lg bg-white border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
        >
          Search
        </button>
      </div>
    </div>

    <!-- Flash -->
    <div v-if="$page.props.flash?.success" class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3 text-sm text-emerald-800 font-medium flex items-center gap-2.5">
      <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      <span>{{ $page.props.flash.success }}</span>
    </div>
    <div v-if="$page.props.flash?.error" class="bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-800 font-medium">
      {{ $page.props.flash.error }}
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-zinc-100 text-zinc-900 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Total Users</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ users.total }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Active (Page)</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ activeCount }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Verified (Page)</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ verifiedCount }}</p>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-5 py-4 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        </div>
        <div>
          <p class="text-xs font-medium text-gray-500">Admins (Page)</p>
          <p class="text-2xl font-bold text-gray-900 tracking-tight">{{ adminCount }}</p>
        </div>
      </div>
    </div>

    <!-- Create User Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="px-5 py-3.5 border-b border-gray-100 bg-gray-50/60">
        <h2 class="text-sm font-semibold text-gray-900">Create New User</h2>
      </div>
      <form @submit.prevent="createUser" class="p-5 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
          <div>
            <label for="new-user-name" class="block text-xs font-medium text-gray-700 mb-1">Name *</label>
            <input
              id="new-user-name"
              v-model="createForm.name"
              type="text"
              placeholder="Full name"
              class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
            />
            <p v-if="createForm.errors.name" class="text-xs text-red-600 mt-1">{{ createForm.errors.name }}</p>
          </div>
          <div>
            <label for="new-user-email" class="block text-xs font-medium text-gray-700 mb-1">Email *</label>
            <input
              id="new-user-email"
              v-model="createForm.email"
              type="email"
              placeholder="email@example.com"
              class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
            />
            <p v-if="createForm.errors.email" class="text-xs text-red-600 mt-1">{{ createForm.errors.email }}</p>
          </div>
          <div>
            <label for="new-user-password" class="block text-xs font-medium text-gray-700 mb-1">Password *</label>
            <input
              id="new-user-password"
              v-model="createForm.password"
              type="password"
              placeholder="Password"
              class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
            />
            <p v-if="createForm.errors.password" class="text-xs text-red-600 mt-1">{{ createForm.errors.password }}</p>
          </div>
          <div>
            <label for="new-user-confirm" class="block text-xs font-medium text-gray-700 mb-1">Confirm *</label>
            <input
              id="new-user-confirm"
              v-model="createForm.password_confirmation"
              type="password"
              placeholder="Confirm"
              class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
            />
            <p v-if="createForm.errors.password_confirmation" class="text-xs text-red-600 mt-1">{{ createForm.errors.password_confirmation }}</p>
          </div>
          <div>
            <label for="new-user-role" class="block text-xs font-medium text-gray-700 mb-1">Role</label>
            <select
              id="new-user-role"
              v-model="createForm.role"
              class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
            >
              <option value="reader">Reader</option>
              <option value="author">Author</option>
              <option value="admin">Admin</option>
            </select>
          </div>
        </div>
        <div class="flex justify-end">
          <button
            type="submit"
            :disabled="createForm.processing"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium disabled:opacity-50 transition-colors"
          >
            {{ createForm.processing ? 'Creating...' : 'Create User' }}
          </button>
        </div>
      </form>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50/80">
            <tr>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">User</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Role</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Status</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Verified</th>
              <th class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Joined</th>
              <th class="px-5 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-gray-500">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 bg-white">
            <tr v-if="!users.data.length">
              <td colspan="6" class="px-6 py-14 text-center text-sm text-gray-500">
                No users found.
              </td>
            </tr>

            <tr v-for="user in users.data" :key="user.id" class="hover:bg-gray-50/60 transition-colors">
              <td class="px-5 py-4 whitespace-nowrap">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-full bg-zinc-100 text-zinc-800 text-xs font-semibold flex items-center justify-center shrink-0">
                    {{ (user.name || '?').charAt(0).toUpperCase() }}
                  </div>
                  <div>
                    <p class="text-sm font-semibold text-gray-900">{{ user.name }}</p>
                    <p class="text-xs text-gray-500">{{ user.email }}</p>
                  </div>
                </div>
              </td>
              <td class="px-5 py-4 whitespace-nowrap">
                <select
                  :value="user.role"
                  @change="e => changeRole(user.id, e.target.value)"
                  class="rounded-lg border border-gray-300 px-2.5 py-1 text-xs font-medium bg-white focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
                >
                  <option value="reader">Reader</option>
                  <option value="author">Author</option>
                  <option value="admin">Admin</option>
                </select>
              </td>
              <td class="px-5 py-4 whitespace-nowrap">
                <span
                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border"
                  :class="user.is_active
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : 'bg-gray-100 text-gray-700 border-gray-200'"
                >
                  {{ user.is_active ? 'Active' : 'Inactive' }}
                </span>
              </td>
              <td class="px-5 py-4 whitespace-nowrap">
                <span
                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border"
                  :class="user.email_verified_at
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : 'bg-amber-50 text-amber-700 border-amber-200'"
                >
                  {{ user.email_verified_at ? 'Verified' : 'Unverified' }}
                </span>
              </td>
              <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                {{ formatDate(user.created_at) }}
              </td>
              <td class="px-5 py-4 whitespace-nowrap">
                <div class="flex items-center justify-end gap-1.5">
                  <button
                    type="button"
                    @click="toggleActive(user.id)"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium border transition-colors"
                    :class="user.is_active
                      ? 'text-amber-700 bg-amber-50 border-amber-200 hover:bg-amber-100'
                      : 'text-emerald-700 bg-emerald-50 border-emerald-200 hover:bg-emerald-100'"
                  >
                    {{ user.is_active ? 'Deactivate' : 'Activate' }}
                  </button>
                  <button
                    type="button"
                    @click="openReset(user)"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 transition-colors"
                  >
                    Reset Password
                  </button>
                  <button
                    type="button"
                    @click="deleting = user"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-red-700 bg-red-50 border border-red-200 hover:bg-red-100 transition-colors"
                  >
                    Delete
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div
        v-if="users.prev_page_url || users.next_page_url"
        class="px-5 py-3.5 bg-gray-50/60 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <p class="text-xs text-gray-600">
          Showing <span class="font-medium text-gray-900">{{ users.from }}</span> to <span class="font-medium text-gray-900">{{ users.to }}</span> of <span class="font-medium text-gray-900">{{ users.total }}</span>
        </p>
        <div class="flex items-center gap-2">
          <Link v-if="users.prev_page_url" :href="users.prev_page_url" preserve-scroll class="px-3 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50">
            ← Previous
          </Link>
          <Link v-if="users.next_page_url" :href="users.next_page_url" preserve-scroll class="px-3 py-1.5 rounded-lg text-xs font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50">
            Next →
          </Link>
        </div>
      </div>
    </div>
  </div>

  <!-- Reset Password Modal -->
  <Teleport to="body">
    <div
      v-if="showResetModal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="reset-password-modal-title"
      @click.self="showResetModal = false"
      @keydown.escape="showResetModal = false"
      class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 p-4"
    >
      <div class="bg-white rounded-2xl shadow-xl border border-gray-200 max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/60">
          <h3 id="reset-password-modal-title" class="text-base font-semibold text-gray-900">
            Reset Password · {{ resetTarget?.name }}
          </h3>
        </div>
        <form @submit.prevent="doReset" class="p-6 space-y-4">
          <div>
            <label for="reset-pw" class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
            <input
              id="reset-pw"
              v-model="resetForm.password"
              type="password"
              required
              class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
              placeholder="Enter new password"
            />
            <p v-if="resetForm.errors.password" class="text-xs text-red-600 mt-1">{{ resetForm.errors.password }}</p>
          </div>
          <div>
            <label for="reset-pw-confirm" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
            <input
              id="reset-pw-confirm"
              v-model="resetForm.password_confirmation"
              type="password"
              required
              class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-900/20 focus:border-zinc-900"
              placeholder="Confirm new password"
            />
            <p v-if="resetForm.errors.password_confirmation" class="text-xs text-red-600 mt-1">{{ resetForm.errors.password_confirmation }}</p>
          </div>
          <div class="flex justify-end gap-2.5 pt-2">
            <button
              type="button"
              @click="showResetModal = false"
              class="px-4 py-2 rounded-lg bg-white border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="resetForm.processing"
              class="px-4 py-2 rounded-lg bg-zinc-900 hover:bg-black text-white text-sm font-medium disabled:opacity-50"
            >
              {{ resetForm.processing ? 'Resetting...' : 'Reset Password' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>

  <ConfirmModal
    :show="Boolean(deleting)"
    title="Delete User"
    :message="`Are you sure you want to delete &quot;${deleting?.name || ''}&quot;?`"
    confirm-text="Delete"
    :processing="deletingBusy"
    @cancel="deleting = null"
    @confirm="executeDelete"
  />
</template>
