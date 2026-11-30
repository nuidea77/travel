<script setup lang="ts">
import { Loader2, Lock } from "lucide-vue-next";
import { adminError } from "~/composables/useAdmin";


const token = useAdminToken();
const user = useAdminUser();
const config = useRuntimeConfig();

const form = reactive({ email: "", password: "" });
const submitting = ref(false);
const error = ref<string | null>(null);

async function submit() {
  submitting.value = true;
  error.value = null;
  try {
    const res = await $fetch<{ token: string; user: { id: number; name: string; email: string } }>(
      `${config.public.apiBase}/admin/login`,
      { method: "POST", body: { ...form }, headers: { Accept: "application/json" } },
    );
    token.value = res.token;
    user.value = res.user;
    await navigateTo("/admin");
  } catch (e: unknown) {
    error.value = adminError(e);
  } finally {
    submitting.value = false;
  }
}

useSeoMeta({ title: "Admin login" });
</script>

<template>
  <div class="grid min-h-screen bg-white lg:grid-cols-[1.1fr_1fr]">
    <!-- photo panel -->
    <div class="relative hidden overflow-hidden bg-ink lg:block">
      <img src="/images/hero.jpg" alt="" class="absolute inset-0 h-full w-full object-cover" aria-hidden="true" />
      <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-black/30" />
      <div class="relative flex h-full flex-col justify-between p-12 text-white">
        <SiteLogo light />
        <div>
          <p class="max-w-md text-3xl font-bold leading-tight tracking-tight">
            Manage every tour, story and booking in one place.
          </p>
          <p class="mt-3 max-w-md text-sm text-white/70">Magnificent Mongolia admin console</p>
        </div>
      </div>
    </div>

    <!-- form -->
    <div class="flex items-center justify-center px-6 py-12">
      <div class="w-full max-w-sm">
        <div class="mb-8 lg:hidden"><SiteLogo /></div>
        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
          <Lock :size="19" />
        </span>
        <h1 class="mt-5 text-2xl font-bold tracking-tight text-slate-900">Welcome back</h1>
        <p class="mt-1 text-sm text-slate-500">Sign in to the admin console.</p>

        <form class="mt-8 space-y-4" @submit.prevent="submit">
          <div>
            <label for="al-email" class="adm-label">Email</label>
            <input id="al-email" v-model="form.email" type="email" required autocomplete="username" class="adm-input" placeholder="you@company.com" />
          </div>
          <div>
            <label for="al-password" class="adm-label">Password</label>
            <input id="al-password" v-model="form.password" type="password" required autocomplete="current-password" class="adm-input" placeholder="••••••••" />
          </div>
          <p v-if="error" class="rounded-xl bg-rose-50 px-3.5 py-2.5 text-sm font-medium text-rose-700 ring-1 ring-inset ring-rose-200">
            {{ error }}
          </p>
          <button type="submit" :disabled="submitting" class="adm-btn-primary w-full !py-3">
            <Loader2 v-if="submitting" :size="15" class="animate-spin" />
            Sign in
          </button>
        </form>

        <p class="mt-8 text-center text-xs text-slate-400">
          <NuxtLink to="/" class="font-semibold hover:text-slate-700">← Back to site</NuxtLink>
        </p>
      </div>
    </div>
  </div>
</template>
