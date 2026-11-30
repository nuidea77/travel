<script setup lang="ts">
import {
  CalendarDays,
  ChevronDown,
  ExternalLink,
  FileText,
  FolderTree,
  Inbox,
  LayoutDashboard,
  LogOut,
  Map,
  MapPin,
  Menu,
  Newspaper,
  Settings,
  Star,
  UserRound,
  Users,
  X,
} from "lucide-vue-next";
import { avatarTint, initials } from "~/utils/admin-ui";

const token = useAdminToken();
const user = useAdminUser();
const route = useRoute();

type Item = { label: string; href: string; icon: unknown; badge?: "bookings" | "messages" };

const GROUPS: { title: string; items: Item[] }[] = [
  {
    title: "Overview",
    items: [{ label: "Dashboard", href: "/admin", icon: LayoutDashboard }],
  },
  {
    title: "Catalog",
    items: [
      { label: "Tours", href: "/admin/tours", icon: Map },
      { label: "Destinations", href: "/admin/destinations", icon: MapPin },
      { label: "Categories", href: "/admin/categories", icon: FolderTree },
    ],
  },
  {
    title: "Content",
    items: [
      { label: "Blog posts", href: "/admin/posts", icon: Newspaper },
      { label: "Pages", href: "/admin/pages", icon: FileText },
      { label: "Testimonials", href: "/admin/testimonials", icon: Star },
    ],
  },
  {
    title: "Inbox",
    items: [
      { label: "Bookings", href: "/admin/bookings", icon: CalendarDays, badge: "bookings" },
      { label: "Messages", href: "/admin/messages", icon: Inbox, badge: "messages" },
    ],
  },
  {
    title: "System",
    items: [
      { label: "Admin users", href: "/admin/users", icon: Users },
      { label: "Settings", href: "/admin/settings", icon: Settings },
    ],
  },
];

const ALL = GROUPS.flatMap((g) => g.items);

const isActive = (href: string) =>
  href === "/admin" ? route.path === "/admin" : route.path.startsWith(href);

const pageTitle = computed(() => {
  const hit = [...ALL].reverse().find((i) => isActive(i.href));
  if (/\/admin\/tours\/new$/.test(route.path)) return "New tour";
  if (/\/admin\/tours\/\d+$/.test(route.path)) return "Edit tour";
  if (/\/admin\/posts\/new$/.test(route.path)) return "New post";
  if (/\/admin\/posts\/\d+$/.test(route.path)) return "Edit post";
  if (route.path === "/admin/profile") return "My profile";
  return hit?.label ?? "Admin";
});

const section = computed(() => GROUPS.find((g) => g.items.some((i) => isActive(i.href)))?.title ?? "");

// unread / new counters for the sidebar badges
const counts = ref<{ bookings: number; messages: number }>({ bookings: 0, messages: 0 });
async function loadCounts() {
  try {
    const m = await adminFetch<{ counts: Record<string, number> }>("/meta");
    counts.value = { bookings: m.counts.bookings_new ?? 0, messages: m.counts.messages_unread ?? 0 };
  } catch {
    /* badges are a nicety */
  }
}
onMounted(loadCounts);
watch(() => route.path, loadCounts);

const drawer = ref(false);
const menu = ref(false);
watch(
  () => route.fullPath,
  () => {
    drawer.value = false;
    menu.value = false;
  },
);

async function logout() {
  try {
    await adminFetch("/logout", { method: "POST" });
  } catch {
    // token may already be invalid — still clear it locally
  }
  token.value = null;
  user.value = null;
  await navigateTo("/admin/login");
}

onMounted(async () => {
  if (!user.value) {
    try {
      user.value = (await adminFetch<{ user: { id: number; name: string; email: string } }>("/me")).user;
    } catch {
      /* handled by adminFetch */
    }
  }
});
</script>

<template>
  <div class="min-h-screen bg-[#f6f7fb] text-slate-800">
    <!-- sidebar -->
    <aside
      class="fixed inset-y-0 left-0 z-50 flex w-[260px] flex-col border-r border-slate-200/70 bg-white transition-transform duration-200 lg:translate-x-0"
      :class="drawer ? 'translate-x-0 shadow-2xl' : '-translate-x-full'"
    >
      <div class="flex h-16 items-center justify-between px-5">
        <NuxtLink to="/admin" class="flex items-center gap-2.5">
          <img src="/images/logo.png" alt="" class="h-9 w-auto" />
          <span class="leading-tight">
            <span class="block text-[13px] font-extrabold uppercase tracking-tight text-primary-900">Magnificent</span>
            <span class="block text-[11px] font-semibold text-slate-400">Admin console</span>
          </span>
        </NuxtLink>
        <button class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Close menu" @click="drawer = false">
          <X :size="18" />
        </button>
      </div>

      <nav class="flex-1 overflow-y-auto px-3 pb-6 pt-2" aria-label="Admin">
        <div v-for="group in GROUPS" :key="group.title" class="mt-4 first:mt-1">
          <p class="mb-1.5 px-3 text-[10.5px] font-semibold uppercase tracking-[0.14em] text-slate-400">{{ group.title }}</p>
          <NuxtLink
            v-for="item in group.items"
            :key="item.href"
            :to="item.href"
            class="group relative mb-0.5 flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13.5px] font-medium transition-colors"
            :class="isActive(item.href) ? 'bg-primary-50 text-primary-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'"
          >
            <span
              v-if="isActive(item.href)"
              class="absolute -left-3 top-2 h-[calc(100%-16px)] w-1 rounded-r-full bg-primary-600"
              aria-hidden="true"
            />
            <component
              :is="item.icon"
              :size="17"
              :class="isActive(item.href) ? 'text-primary-600' : 'text-slate-400 group-hover:text-slate-600'"
            />
            {{ item.label }}
            <span
              v-if="item.badge && counts[item.badge] > 0"
              class="ml-auto min-w-[22px] rounded-full bg-primary-600 px-1.5 py-0.5 text-center text-[10.5px] font-bold text-white"
            >
              {{ counts[item.badge] }}
            </span>
          </NuxtLink>
        </div>
      </nav>

      <div class="border-t border-slate-100 p-3">
        <NuxtLink
          to="/"
          target="_blank"
          class="flex items-center justify-between rounded-xl bg-slate-50 px-3.5 py-3 text-[13px] font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900"
        >
          View live site <ExternalLink :size="14" />
        </NuxtLink>
      </div>
    </aside>

    <div v-if="drawer" class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden" @click="drawer = false" />

    <!-- main -->
    <div class="lg:pl-[260px]">
      <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200/70 bg-white/80 px-4 backdrop-blur-xl sm:px-6 lg:px-8">
        <button class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Open menu" @click="drawer = true">
          <Menu :size="20" />
        </button>
        <div class="min-w-0">
          <p v-if="section" class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-400">{{ section }}</p>
          <p class="truncate text-[15px] font-bold leading-tight text-slate-900">{{ pageTitle }}</p>
        </div>

        <div class="relative ml-auto">
          <button
            class="flex items-center gap-2.5 rounded-full border border-slate-200 bg-white py-1 pl-1 pr-3 transition-colors hover:bg-slate-50"
            @click="menu = !menu"
          >
            <span class="flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold" :class="avatarTint(user?.name)">
              {{ initials(user?.name ?? "Admin") }}
            </span>
            <span class="hidden text-left sm:block">
              <span class="block text-[13px] font-semibold leading-tight text-slate-800">{{ user?.name ?? "Admin" }}</span>
              <span class="block text-[11px] leading-tight text-slate-400">{{ user?.email ?? "" }}</span>
            </span>
            <ChevronDown :size="15" class="text-slate-400" />
          </button>
          <div
            v-if="menu"
            class="absolute right-0 top-full mt-2 w-56 overflow-hidden rounded-2xl border border-slate-200/70 bg-white py-1.5 shadow-[0_16px_40px_-12px_rgba(15,23,42,0.25)]"
          >
            <NuxtLink to="/admin/profile" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
              <UserRound :size="15" /> My profile
            </NuxtLink>
            <NuxtLink to="/admin/users" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
              <Users :size="15" /> Admin users
            </NuxtLink>
            <NuxtLink to="/admin/settings" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
              <Settings :size="15" /> Site settings
            </NuxtLink>
            <NuxtLink to="/" target="_blank" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
              <ExternalLink :size="15" /> View site
            </NuxtLink>
            <div class="my-1 border-t border-slate-100" />
            <button class="flex w-full items-center gap-2.5 px-4 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-50" @click="logout">
              <LogOut :size="15" /> Sign out
            </button>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-[1400px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <slot />
      </main>
    </div>
  </div>
</template>
