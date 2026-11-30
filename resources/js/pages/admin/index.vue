<script setup lang="ts">
import {
  ArrowRight,
  ArrowUpRight,
  CalendarDays,
  ExternalLink,
  Inbox,
  Map,
  Newspaper,
  Plus,
  RefreshCw,
  Settings,
  Star,
  UserCheck,
} from "lucide-vue-next";
import { formatDate } from "~/composables/useApi";
import { avatarTint, initials, statusPill } from "~/utils/admin-ui";

useSeoMeta({ title: "Admin dashboard" });

type Meta = {
  counts: Record<string, number>;
  recent_bookings: {
    id: number;
    name: string;
    email: string;
    travelers: number;
    status: string;
    created_at: string;
    tour?: { title: string } | null;
  }[];
  recent_messages: { id: number; name: string; subject: string | null; is_read: boolean; created_at: string }[];
};

const user = useAdminUser();
const { data: meta, refresh, pending } = await useAsyncData("admin-meta", () => adminFetch<Meta>("/meta"));

const greeting = computed(() => {
  const h = new Date().getHours();
  return h < 12 ? "Good morning" : h < 18 ? "Good afternoon" : "Good evening";
});

const today = new Date().toLocaleDateString("en-US", { weekday: "long", month: "long", day: "numeric" });

const cards = computed(() => [
  { label: "New bookings", value: meta.value?.counts.bookings_new ?? 0, icon: CalendarDays, href: "/admin/bookings", tint: "bg-sky-50 text-sky-600" },
  { label: "Unread messages", value: meta.value?.counts.messages_unread ?? 0, icon: Inbox, href: "/admin/messages", tint: "bg-violet-50 text-violet-600" },
  { label: "Total bookings", value: meta.value?.counts.bookings_total ?? 0, icon: UserCheck, href: "/admin/bookings", tint: "bg-emerald-50 text-emerald-600" },
  { label: "Tours", value: meta.value?.counts.tours ?? 0, icon: Map, href: "/admin/tours", tint: "bg-amber-50 text-amber-600" },
  { label: "Blog posts", value: meta.value?.counts.posts ?? 0, icon: Newspaper, href: "/admin/posts", tint: "bg-rose-50 text-rose-600" },
  { label: "Testimonials", value: meta.value?.counts.testimonials ?? 0, icon: Star, href: "/admin/testimonials", tint: "bg-indigo-50 text-indigo-600" },
]);

const ACTIONS = [
  { label: "New tour", href: "/admin/tours/new", icon: Plus },
  { label: "Write a post", href: "/admin/posts/new", icon: Newspaper },
  { label: "Site settings", href: "/admin/settings", icon: Settings },
];
</script>

<template>
  <div>
    <!-- greeting -->
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-sm font-medium text-slate-400">{{ today }}</p>
        <h1 class="adm-page-title mt-1">{{ greeting }}, {{ user?.name ?? "there" }} 👋</h1>
        <p class="mt-1 text-sm text-slate-500">Here's what's happening with Magnificent Mongolia today.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <button class="adm-btn-outline" :disabled="pending" @click="refresh()">
          <RefreshCw :size="15" :class="{ 'animate-spin': pending }" /> Refresh
        </button>
        <NuxtLink to="/admin/tours/new" class="adm-btn-primary"><Plus :size="15" /> New tour</NuxtLink>
      </div>
    </div>

    <!-- KPI cards -->
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
      <NuxtLink
        v-for="card in cards"
        :key="card.label"
        :to="card.href"
        class="adm-card group !p-5 transition-all hover:-translate-y-0.5 hover:shadow-[0_12px_32px_-12px_rgba(15,23,42,0.18)]"
      >
        <div class="flex items-start justify-between">
          <span class="flex h-10 w-10 items-center justify-center rounded-xl" :class="card.tint">
            <component :is="card.icon" :size="19" />
          </span>
          <ArrowUpRight :size="16" class="text-slate-300 transition-colors group-hover:text-slate-500" />
        </div>
        <p class="mt-4 text-[28px] font-bold leading-none tracking-tight text-slate-900">{{ card.value }}</p>
        <p class="mt-1.5 text-[13px] font-medium text-slate-500">{{ card.label }}</p>
      </NuxtLink>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_1fr_320px]">
      <!-- recent bookings -->
      <section class="adm-card !p-0">
        <div class="flex items-center justify-between px-6 py-4">
          <h2 class="font-bold text-slate-900">Recent bookings</h2>
          <NuxtLink to="/admin/bookings" class="flex items-center gap-1 text-[13px] font-semibold text-primary-600 hover:text-primary-700">
            View all <ArrowRight :size="14" />
          </NuxtLink>
        </div>
        <ul class="divide-y divide-slate-100 border-t border-slate-100">
          <li v-for="b in meta?.recent_bookings ?? []" :key="b.id" class="flex items-center gap-3.5 px-6 py-3.5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold" :class="avatarTint(b.name)">
              {{ initials(b.name) }}
            </span>
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-semibold text-slate-900">{{ b.name }}</p>
              <p class="truncate text-xs text-slate-500">{{ b.tour?.title ?? "General inquiry" }} · {{ b.travelers }} pax</p>
            </div>
            <div class="shrink-0 text-right">
              <span class="adm-pill" :class="statusPill(b.status)">{{ b.status }}</span>
              <p class="mt-1 text-[11px] text-slate-400">{{ formatDate(b.created_at) }}</p>
            </div>
          </li>
          <li v-if="(meta?.recent_bookings ?? []).length === 0" class="px-6 py-10 text-center text-sm text-slate-400">
            No bookings yet — they'll appear here as soon as visitors book.
          </li>
        </ul>
      </section>

      <!-- recent messages -->
      <section class="adm-card !p-0">
        <div class="flex items-center justify-between px-6 py-4">
          <h2 class="font-bold text-slate-900">Recent messages</h2>
          <NuxtLink to="/admin/messages" class="flex items-center gap-1 text-[13px] font-semibold text-primary-600 hover:text-primary-700">
            View all <ArrowRight :size="14" />
          </NuxtLink>
        </div>
        <ul class="divide-y divide-slate-100 border-t border-slate-100">
          <li v-for="m in meta?.recent_messages ?? []" :key="m.id" class="flex items-center gap-3.5 px-6 py-3.5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold" :class="avatarTint(m.name)">
              {{ initials(m.name) }}
            </span>
            <div class="min-w-0 flex-1">
              <p class="flex items-center gap-2 truncate text-sm font-semibold text-slate-900">
                {{ m.name }}
                <span v-if="!m.is_read" class="h-2 w-2 shrink-0 rounded-full bg-primary-500" title="Unread" />
              </p>
              <p class="truncate text-xs text-slate-500">{{ m.subject ?? "No subject" }}</p>
            </div>
            <p class="shrink-0 text-[11px] text-slate-400">{{ formatDate(m.created_at) }}</p>
          </li>
          <li v-if="(meta?.recent_messages ?? []).length === 0" class="px-6 py-10 text-center text-sm text-slate-400">
            Inbox zero. Nice.
          </li>
        </ul>
      </section>

      <!-- quick actions -->
      <aside class="space-y-6">
        <section class="adm-card">
          <h2 class="font-bold text-slate-900">Quick actions</h2>
          <div class="mt-4 space-y-2">
            <NuxtLink
              v-for="a in ACTIONS"
              :key="a.label"
              :to="a.href"
              class="flex items-center gap-3 rounded-xl border border-slate-200/70 px-4 py-3 text-sm font-semibold text-slate-700 transition-colors hover:border-primary-200 hover:bg-primary-50/50 hover:text-primary-800"
            >
              <component :is="a.icon" :size="16" class="text-slate-400" />
              {{ a.label }}
              <ArrowRight :size="14" class="ml-auto text-slate-300" />
            </NuxtLink>
          </div>
        </section>

        <section class="relative overflow-hidden rounded-2xl bg-ink p-6 text-white">
          <img src="/images/hero.jpg" alt="" class="absolute inset-0 h-full w-full object-cover opacity-35" aria-hidden="true" />
          <div class="relative">
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/60">Live site</p>
            <p class="mt-1 text-lg font-bold leading-snug">See your changes the way travellers do.</p>
            <NuxtLink to="/" target="_blank" class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-ink hover:bg-slate-100">
              Open site <ExternalLink :size="14" />
            </NuxtLink>
          </div>
        </section>
      </aside>
    </div>
  </div>
</template>
