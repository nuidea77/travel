<script setup lang="ts">
import LayoutDefault from "~/layouts/default.vue";
import LayoutAdmin from "~/layouts/admin.vue";
import { DEFAULT_SETTINGS, getSettings, useSettings } from "~/composables/useApi";

const settings = useSettings();
if (!settings.value) settings.value = DEFAULT_SETTINGS;

// settings load without blocking first paint; header re-renders when they land
getSettings().then((s) => {
  settings.value = s;
});

useHead({
  titleTemplate: (chunk?: string) =>
    chunk
      ? `${chunk} | ${settings.value.site_name}`
      : `${settings.value.site_name} — Mongolia Tours & Travel`,
});
useSeoMeta({
  description: () => settings.value.tagline,
});

const route = useRoute();

// one canonical URL per page (query strings like filters are not separate pages)
const noindex = computed(() => route.path.startsWith("/admin") || !!route.meta.noindex);
useHead({
  link: () =>
    noindex.value
      ? []
      : [{ rel: "canonical", href: `${location.origin}${route.path === "/" ? "/" : route.path.replace(/\/$/, "")}` }],
  meta: () => (noindex.value ? [{ name: "robots", content: "noindex, nofollow" }] : []),
});
const layout = computed(() => (route.meta.layout as string | undefined) ?? "default");
</script>

<template>
  <LayoutAdmin v-if="layout === 'admin'">
    <PageView />
  </LayoutAdmin>
  <PageView v-else-if="layout === 'blank'" />
  <LayoutDefault v-else>
    <PageView />
  </LayoutDefault>
</template>
