<script setup lang="ts">
import { CheckCircle2, KeyRound, Loader2, Mail, Save, UserRound } from "lucide-vue-next";
import { adminError } from "~/composables/useAdmin";
import { avatarTint, initials } from "~/utils/admin-ui";

useSeoMeta({ title: "My profile" });

const user = useAdminUser();

const me = await adminFetch<{ user: { id: number; name: string; email: string } }>("/me");
user.value = me.user;

/* ── profile details ─────────────────────────────────────── */
const profile = reactive({ name: me.user.name, email: me.user.email, current_password: "" });
const emailChanged = computed(() => profile.email.trim().toLowerCase() !== (user.value?.email ?? "").toLowerCase());
const savingProfile = ref(false);
const profileError = ref<string | null>(null);
const profileSaved = ref(false);

async function saveProfile() {
  savingProfile.value = true;
  profileError.value = null;
  profileSaved.value = false;
  try {
    const res = await adminFetch<{ user: { id: number; name: string; email: string } }>("/profile", {
      method: "PUT",
      body: {
        name: profile.name,
        email: profile.email,
        ...(emailChanged.value ? { current_password: profile.current_password } : {}),
      },
    });
    user.value = res.user;
    profile.current_password = "";
    profileSaved.value = true;
    setTimeout(() => (profileSaved.value = false), 2500);
  } catch (e) {
    profileError.value = adminError(e);
  } finally {
    savingProfile.value = false;
  }
}

/* ── password ────────────────────────────────────────────── */
const pw = reactive({ current_password: "", password: "", password_confirmation: "" });
const savingPw = ref(false);
const pwError = ref<string | null>(null);
const pwSaved = ref(false);

const strength = computed(() => {
  const p = pw.password;
  let score = 0;
  if (p.length >= 8) score++;
  if (p.length >= 12) score++;
  if (/[A-Z]/.test(p) && /[a-z]/.test(p)) score++;
  if (/\d/.test(p)) score++;
  if (/[^A-Za-z0-9]/.test(p)) score++;
  return Math.min(score, 4);
});
const STRENGTH = [
  { label: "Too short", bar: "bg-rose-400" },
  { label: "Weak", bar: "bg-rose-400" },
  { label: "Fair", bar: "bg-amber-400" },
  { label: "Good", bar: "bg-emerald-400" },
  { label: "Strong", bar: "bg-emerald-500" },
];

async function savePassword() {
  savingPw.value = true;
  pwError.value = null;
  pwSaved.value = false;
  if (pw.password !== pw.password_confirmation) {
    pwError.value = "The new passwords do not match.";
    savingPw.value = false;
    return;
  }
  try {
    await adminFetch("/profile/password", { method: "PUT", body: { ...pw } });
    pw.current_password = "";
    pw.password = "";
    pw.password_confirmation = "";
    pwSaved.value = true;
    setTimeout(() => (pwSaved.value = false), 3000);
  } catch (e) {
    pwError.value = adminError(e);
  } finally {
    savingPw.value = false;
  }
}
</script>

<template>
  <div class="mx-auto max-w-4xl">
    <!-- header card -->
    <div class="adm-card relative mb-6 overflow-hidden !p-0">
      <div class="h-28 bg-gradient-to-r from-primary-700 via-primary-600 to-primary-400" />
      <div class="flex flex-wrap items-end gap-5 px-6 pb-6">
        <span
          class="-mt-10 flex h-20 w-20 items-center justify-center rounded-2xl text-2xl font-bold ring-4 ring-white"
          :class="avatarTint(user?.name)"
        >
          {{ initials(user?.name) }}
        </span>
        <div class="min-w-0 pb-1">
          <h1 class="text-xl font-bold tracking-tight text-slate-900">{{ user?.name }}</h1>
          <p class="text-sm text-slate-500">{{ user?.email }} · Administrator</p>
        </div>
      </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
      <!-- details -->
      <form class="adm-card space-y-5" @submit.prevent="saveProfile">
        <div>
          <h2 class="flex items-center gap-2 font-bold text-slate-900"><UserRound :size="17" class="text-primary-600" /> Profile details</h2>
          <p class="mt-1 text-sm text-slate-500">Your name and the email you sign in with.</p>
        </div>
        <div>
          <label class="adm-label">Full name</label>
          <input v-model="profile.name" required class="adm-input" />
        </div>
        <div>
          <label class="adm-label">Email</label>
          <div class="relative">
            <Mail :size="15" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
            <input v-model="profile.email" type="email" required class="adm-input !pl-10" />
          </div>
        </div>
        <div v-if="emailChanged" class="rounded-xl bg-amber-50 p-3.5 ring-1 ring-inset ring-amber-200">
          <label class="adm-label !text-amber-800">Confirm with your current password</label>
          <input v-model="profile.current_password" type="password" required autocomplete="current-password" class="adm-input" />
        </div>

        <p v-if="profileError" class="rounded-xl bg-rose-50 px-3.5 py-2.5 text-sm font-medium text-rose-700 ring-1 ring-inset ring-rose-200">
          {{ profileError }}
        </p>
        <div class="flex items-center justify-end gap-3">
          <span v-if="profileSaved" class="flex items-center gap-1.5 text-sm font-semibold text-emerald-600">
            <CheckCircle2 :size="16" /> Saved
          </span>
          <button type="submit" :disabled="savingProfile" class="adm-btn-primary">
            <Loader2 v-if="savingProfile" :size="14" class="animate-spin" />
            <Save v-else :size="14" />
            Save profile
          </button>
        </div>
      </form>

      <!-- password -->
      <form class="adm-card space-y-5" autocomplete="off" @submit.prevent="savePassword">
        <div>
          <h2 class="flex items-center gap-2 font-bold text-slate-900"><KeyRound :size="17" class="text-primary-600" /> Change password</h2>
          <p class="mt-1 text-sm text-slate-500">Use at least 8 characters; longer is better.</p>
        </div>
        <div>
          <label class="adm-label">Current password</label>
          <input v-model="pw.current_password" type="password" required autocomplete="current-password" class="adm-input" />
        </div>
        <div>
          <label class="adm-label">New password</label>
          <input v-model="pw.password" type="password" required minlength="8" autocomplete="new-password" class="adm-input" />
          <div v-if="pw.password" class="mt-2 flex items-center gap-3">
            <div class="grid flex-1 grid-cols-4 gap-1">
              <span
                v-for="n in 4"
                :key="n"
                class="h-1.5 rounded-full"
                :class="n <= strength ? STRENGTH[strength]!.bar : 'bg-slate-200'"
              />
            </div>
            <span class="w-16 text-right text-xs font-semibold text-slate-500">{{ STRENGTH[strength]!.label }}</span>
          </div>
        </div>
        <div>
          <label class="adm-label">Repeat new password</label>
          <input v-model="pw.password_confirmation" type="password" required autocomplete="new-password" class="adm-input" />
        </div>

        <p v-if="pwError" class="rounded-xl bg-rose-50 px-3.5 py-2.5 text-sm font-medium text-rose-700 ring-1 ring-inset ring-rose-200">
          {{ pwError }}
        </p>
        <div class="flex items-center justify-end gap-3">
          <span v-if="pwSaved" class="flex items-center gap-1.5 text-sm font-semibold text-emerald-600">
            <CheckCircle2 :size="16" /> Password updated
          </span>
          <button type="submit" :disabled="savingPw" class="adm-btn-primary">
            <Loader2 v-if="savingPw" :size="14" class="animate-spin" />
            <KeyRound v-else :size="14" />
            Update password
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
