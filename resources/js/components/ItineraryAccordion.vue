<script setup lang="ts">
import { BedDouble, ChevronDown, Route } from "lucide-vue-next";
import type { ItineraryDay } from "~/types";
import { textToHtml } from "~/utils/rich-text";
import { safeHtml } from "~/utils/safe";

const props = defineProps<{ days: ItineraryDay[] }>();

// a row followed by a jump in numbering covers several days: "Days 3–6"
function dayLabel(index: number): string {
  const day = props.days[index]!;
  const next = props.days[index + 1];
  const end = next && next.day_number > day.day_number + 1 ? next.day_number - 1 : day.day_number;
  return end > day.day_number ? `Days ${day.day_number}–${end}` : `Day ${day.day_number}`;
}

const open = ref<number | null>(1);

function mealsLabel(meals: string | null): string {
  if (!meals) return "—";
  const map: Record<string, string> = { B: "Breakfast", L: "Lunch", D: "Dinner" };
  return meals
    .split("+")
    .map((m) => map[m.trim()] ?? m.trim())
    .join(" · ");
}
</script>

<template>
  <div class="overflow-hidden rounded-xl border border-slate-200">
    <div v-for="(day, index) in days" :key="day.id" class="border-b border-slate-100 last:border-b-0">
      <button
        class="flex w-full items-center gap-4 px-5 py-4 text-left transition-colors"
        :class="open === day.day_number ? 'bg-primary-50/50' : 'hover:bg-slate-50'"
        :aria-expanded="open === day.day_number"
        @click="open = open === day.day_number ? null : day.day_number"
      >
        <span class="w-[4.5rem] shrink-0 text-sm font-extrabold text-primary-700">
          {{ dayLabel(index) }}
        </span>
        <span class="flex-1 text-[15px] font-bold text-slate-900">
          {{ day.title }}
        </span>
        <span class="hidden shrink-0 text-xs font-semibold text-slate-400 md:block">
          {{ mealsLabel(day.meals) }}
        </span>
        <span
          class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border transition-all"
          :class="open === day.day_number ? 'border-primary-700 bg-primary-700 text-white' : 'border-slate-300 text-slate-400'"
        >
          <ChevronDown
            :size="14"
            class="transition-transform"
            :class="{ 'rotate-180': open === day.day_number }"
          />
        </span>
      </button>

      <div v-if="open === day.day_number" class="px-5 pb-5 md:pl-[92px]">
        <div class="day-text text-sm leading-relaxed text-slate-600" v-html="safeHtml(textToHtml(day.description))" />
        <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-xs font-semibold text-slate-500">
          <span class="md:hidden">Meals: {{ mealsLabel(day.meals) }}</span>
          <span v-if="day.accommodation" class="flex items-center gap-1.5">
            <BedDouble :size="13" class="text-primary-700" />
            {{ day.accommodation }}
          </span>
          <span v-if="day.distance" class="flex items-center gap-1.5">
            <Route :size="13" class="text-primary-700" />
            {{ day.distance }}
          </span>
        </div>
      </div>
    </div>
  </div>
</template>

<style>
.day-text p {
  margin-bottom: 0.6rem;
}
.day-text p:last-child {
  margin-bottom: 0;
}
.day-text h4 {
  margin: 0.9rem 0 0.35rem;
  font-weight: 700;
  color: #0f172a;
}
.day-text ul,
.day-text ol {
  margin: 0 0 0.75rem;
  padding-left: 1.25rem;
}
.day-text ul {
  list-style: disc;
}
.day-text ol {
  list-style: decimal;
}
.day-text li {
  margin: 0.2rem 0;
}
.day-text li::marker {
  color: #0b74ad;
}
.day-text strong {
  font-weight: 600;
  color: #1e293b;
}
</style>
