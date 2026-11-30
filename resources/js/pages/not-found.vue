<script setup lang="ts">
useSeoMeta({ title: "Page not found" });
</script>

<template>
  <section class="relative isolate overflow-hidden bg-ink">
    <img src="/images/hero.jpg" alt="" class="absolute inset-0 h-full w-full object-cover opacity-80" aria-hidden="true" />
    <div class="absolute inset-0 bg-black/60" />
    <div class="container-site relative flex min-h-[70vh] flex-col items-center justify-center pb-24 pt-36 text-center text-white">
      <p class="text-7xl font-extrabold text-accent-400">404</p>
      <h1 class="mt-3 text-2xl font-extrabold lg:text-3xl">You've wandered off the trail</h1>
      <p class="mt-2 max-w-md text-white/85">
        Even our best guides can't find this page. The steppe is vast — let's get you back to camp.
      </p>
      <div class="mt-7 flex gap-4">
        <NuxtLink to="/" class="btn-light btn-md">Back to home</NuxtLink>
        <NuxtLink to="/tours" class="btn btn-md border-2 border-white/70 text-white hover:bg-white/10">
          Browse tours
        </NuxtLink>
      </div>
    </div>
  </section>
</template>
