<script setup lang="ts">
const route = useRoute();
</script>

<template>
  <RouterView v-slot="{ Component }">
    <Suspense>
      <component :is="Component" :key="route.path" />
      <template #fallback>
        <div class="flex min-h-[46vh] items-center justify-center">
          <span class="h-9 w-9 animate-spin rounded-full border-[3px] border-slate-200 border-t-ink" aria-label="Loading" />
        </div>
      </template>
    </Suspense>
  </RouterView>
</template>
