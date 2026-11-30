<script setup lang="ts">
import { Loader2, Pencil, Plus, Save, ShieldCheck, Trash2, X } from "lucide-vue-next";
import { adminError } from "~/composables/useAdmin";
import { formatDate } from "~/composables/useApi";
import { avatarTint, initials } from "~/utils/admin-ui";

useSeoMeta({ title: "Admin users" });

type AdminUser = {
  id: number;
  name: string;
  email: string;
  created_at: string;
  signed_in: boolean;
  is_you: boolean;
};

const { data: users, refresh } = await useAsyncData("admin-users", () => adminFetch<AdminUser[]>("/users"));

const editing = ref<{ id?: number; name: string; email: string; password: string; password_confirmation: string } | null>(null);
const saving = ref(false);
const error = ref<string | null>(null);

function startCreate() {
  error.value = null;
  editing.value = { name: "", email: "", password: "", password_confirmation: "" };
}

function startEdit(u: AdminUser) {
  error.value = null;
  editing.value = { id: u.id, name: u.name, email: u.email, password: "", password_confirmation: "" };
}

async function save() {
  if (!editing.value) return;
  saving.value = true;
  error.value = null;
  const { id, ...body } = editing.value;
  const payload: Record<string, string> = { name: body.name, email: body.email };
  if (body.password) {
    payload.password = body.password;
    payload.password_confirmation = body.password_confirmation;
  }
  try {
    if (id) await adminFetch(`/users/${id}`, { method: "PUT", body: payload });
    else await adminFetch("/users", { method: "POST", body: payload });
    editing.value = null;
    await refresh();
  } catch (e) {
    error.value = adminError(e);
  } finally {
    saving.value = false;
  }
}

async function remove(u: AdminUser) {
  if (!confirm(`Remove admin access for ${u.name}?`)) return;
  try {
    await adminFetch(`/users/${u.id}`, { method: "DELETE" });
    await refresh();
  } catch (e) {
    alert(adminError(e));
  }
}
</script>

<template>
  <div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="adm-page-title">Admin users</h1>
        <p class="mt-1 text-sm text-slate-500">Everyone listed here can sign in to this console.</p>
      </div>
      <button class="adm-btn-primary" @click="startCreate"><Plus :size="15" /> Add admin</button>
    </div>

    <div class="adm-card overflow-x-auto !p-0">
      <table class="w-full min-w-[640px]">
        <thead class="border-b border-slate-100">
          <tr>
            <th class="adm-th">User</th>
            <th class="adm-th">Status</th>
            <th class="adm-th">Added</th>
            <th class="adm-th" />
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="u in users ?? []" :key="u.id" class="transition-colors hover:bg-slate-50/70">
            <td class="adm-td">
              <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-bold" :class="avatarTint(u.name)">
                  {{ initials(u.name) }}
                </span>
                <div class="min-w-0">
                  <p class="flex items-center gap-2 font-semibold text-slate-900">
                    {{ u.name }}
                    <span v-if="u.is_you" class="adm-pill bg-primary-50 !py-0.5 text-primary-700 ring-primary-200">You</span>
                  </p>
                  <p class="truncate text-xs text-slate-500">{{ u.email }}</p>
                </div>
              </div>
            </td>
            <td class="adm-td">
              <span
                class="adm-pill"
                :class="u.signed_in ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-500 ring-slate-200'"
              >
                <span class="h-1.5 w-1.5 rounded-full" :class="u.signed_in ? 'bg-emerald-500' : 'bg-slate-400'" />
                {{ u.signed_in ? "Signed in" : "Signed out" }}
              </span>
            </td>
            <td class="adm-td text-xs text-slate-500">{{ formatDate(u.created_at) }}</td>
            <td class="adm-td whitespace-nowrap text-right">
              <NuxtLink v-if="u.is_you" to="/admin/profile" class="adm-btn-outline mr-1 !px-3 !py-2 text-xs">
                My profile
              </NuxtLink>
              <button v-else class="adm-btn-outline mr-1 !px-2.5" title="Edit" @click="startEdit(u)">
                <Pencil :size="14" />
              </button>
              <button v-if="!u.is_you" class="adm-btn-danger !px-2.5" title="Remove" @click="remove(u)">
                <Trash2 :size="14" />
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- create / edit drawer -->
    <Teleport to="body">
      <div v-if="editing" class="fixed inset-0 z-[60] flex justify-end">
        <div class="absolute inset-0 bg-slate-900/30 backdrop-blur-[2px]" @click="editing = null" />
        <section class="relative flex h-full w-full max-w-md flex-col bg-white shadow-[-24px_0_60px_-20px_rgba(15,23,42,0.35)]">
          <div class="flex h-16 shrink-0 items-center justify-between border-b border-slate-100 px-6">
            <div>
              <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-400">Admin users</p>
              <h2 class="font-bold text-slate-900">{{ editing.id ? "Edit admin" : "Add admin" }}</h2>
            </div>
            <button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Close" @click="editing = null"><X :size="18" /></button>
          </div>

          <form class="flex flex-1 flex-col gap-5 overflow-y-auto p-6" autocomplete="off" @submit.prevent="save">
            <div>
              <label class="adm-label">Full name *</label>
              <input v-model="editing.name" required class="adm-input" placeholder="e.g. Bat-Erdene D." />
            </div>
            <div>
              <label class="adm-label">Email *</label>
              <input v-model="editing.email" type="email" required class="adm-input" placeholder="name@mmongolia.com" />
            </div>

            <div class="rounded-2xl bg-slate-50 p-4">
              <p class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                <ShieldCheck :size="16" class="text-primary-600" />
                {{ editing.id ? "Reset password" : "Password" }}
              </p>
              <p v-if="editing.id" class="mt-1 text-xs text-slate-500">
                Leave empty to keep the current password. Setting a new one signs this admin out.
              </p>
              <div class="mt-3 space-y-3">
                <input
                  v-model="editing.password"
                  type="password"
                  :required="!editing.id"
                  minlength="8"
                  autocomplete="new-password"
                  class="adm-input"
                  placeholder="At least 8 characters"
                />
                <input
                  v-model="editing.password_confirmation"
                  type="password"
                  :required="!editing.id || !!editing.password"
                  autocomplete="new-password"
                  class="adm-input"
                  placeholder="Repeat the password"
                />
              </div>
            </div>

            <p v-if="error" class="rounded-xl bg-rose-50 px-3.5 py-2.5 text-sm font-medium text-rose-700 ring-1 ring-inset ring-rose-200">
              {{ error }}
            </p>

            <div class="mt-auto flex justify-end gap-2 border-t border-slate-100 pt-4">
              <button type="button" class="adm-btn-outline" @click="editing = null">Cancel</button>
              <button type="submit" :disabled="saving" class="adm-btn-primary">
                <Loader2 v-if="saving" :size="14" class="animate-spin" />
                <Save v-else :size="14" />
                {{ editing.id ? "Save changes" : "Create admin" }}
              </button>
            </div>
          </form>
        </section>
      </div>
    </Teleport>
  </div>
</template>
