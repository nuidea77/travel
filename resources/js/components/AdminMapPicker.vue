<script setup lang="ts">
import "leaflet/dist/leaflet.css";
import type * as Leaflet from "leaflet";
import { Loader2, MapPin, Search } from "lucide-vue-next";

type Place = { name: string; lat: number | string | null; lng: number | string | null };

const props = defineProps<{
  lat: string | number | null | undefined;
  lng: string | number | null | undefined;
  /** known places offered as one-click picks (e.g. the destination catalog) */
  places?: Place[];
  height?: string;
}>();
const emit = defineEmits<{
  (e: "update:lat" | "update:lng", value: number | null): void;
  /**
   * A human name for the picked spot. `explicit` is true when the user chose
   * a named place (search hit / destination), false for a looked-up map click.
   */
  (e: "pick", name: string | null, explicit: boolean): void;
}>();

const el = ref<HTMLElement | null>(null);
let L: typeof Leaflet | null = null;
let map: Leaflet.Map | null = null;
let marker: Leaflet.Marker | null = null;

const MN_CENTER: [number, number] = [46.86, 103.85];
const NOMINATIM = "https://nominatim.openstreetmap.org";

const query = ref("");
const results = ref<{ name: string; lat: number; lng: number }[]>([]);
const searching = ref(false);
const naming = ref(false);

const knownPlaces = computed(() =>
  (props.places ?? []).filter((p) => p.lat !== null && p.lng !== null && p.lat !== "" && p.lng !== ""),
);

function current(): [number, number] | null {
  const lat = Number(props.lat);
  const lng = Number(props.lng);
  if (!props.lat || !props.lng || Number.isNaN(lat) || Number.isNaN(lng)) return null;
  return [lat, lng];
}

function setPoint(lat: number, lng: number, name: string | null, fly = false) {
  emit("update:lat", Number(lat.toFixed(5)));
  emit("update:lng", Number(lng.toFixed(5)));
  if (name) emit("pick", name, true);
  if (fly && map) map.flyTo([lat, lng], Math.max(map.getZoom(), 8), { duration: 0.6 });
}

/** Clicked somewhere: look up what is there so the stop gets a readable name. */
async function nameFromMap(lat: number, lng: number) {
  setPoint(lat, lng, null);
  naming.value = true;
  try {
    const res = await $fetch<{ name?: string; address?: Record<string, string> }>(
      `${NOMINATIM}/reverse`,
      { query: { lat, lon: lng, format: "jsonv2", zoom: 10, "accept-language": "en" } },
    );
    const a = res.address ?? {};
    const name = res.name || a.village || a.town || a.city || a.county || a.state || null;
    if (name) emit("pick", name, false);
  } catch {
    /* offline or rate-limited: the pin is still placed */
  } finally {
    naming.value = false;
  }
}

async function search() {
  const q = query.value.trim();
  if (!q) return;
  searching.value = true;
  results.value = [];
  try {
    const hits = await $fetch<{ display_name: string; name?: string; lat: string; lon: string }[]>(
      `${NOMINATIM}/search`,
      { query: { q, countrycodes: "mn", format: "jsonv2", limit: 6, "accept-language": "en" } },
    );
    results.value = hits.map((h) => ({
      name: h.name || h.display_name.split(",")[0]!,
      lat: Number(h.lat),
      lng: Number(h.lon),
    }));
    // known catalog places that match the text come first
    const local = knownPlaces.value
      .filter((p) => p.name.toLowerCase().includes(q.toLowerCase()))
      .map((p) => ({ name: p.name, lat: Number(p.lat), lng: Number(p.lng) }));
    results.value = [...local, ...results.value].slice(0, 8);
  } catch {
    results.value = knownPlaces.value
      .filter((p) => p.name.toLowerCase().includes(q.toLowerCase()))
      .map((p) => ({ name: p.name, lat: Number(p.lat), lng: Number(p.lng) }));
  } finally {
    searching.value = false;
  }
}

function choose(r: { name: string; lat: number; lng: number }) {
  setPoint(r.lat, r.lng, r.name, true);
  results.value = [];
  query.value = "";
}

function chooseKnown(e: Event) {
  const name = (e.target as HTMLSelectElement).value;
  const p = knownPlaces.value.find((x) => x.name === name);
  if (p) setPoint(Number(p.lat), Number(p.lng), p.name, true);
  (e.target as HTMLSelectElement).value = "";
}

function syncMarker() {
  if (!map || !L) return;
  const pos = current();
  if (!pos) {
    marker?.remove();
    marker = null;
    return;
  }
  if (!marker) {
    marker = L.marker(pos, {
      draggable: true,
      icon: L.divIcon({
        className: "",
        html: '<div class="amp-pin"></div>',
        iconSize: [26, 26],
        iconAnchor: [13, 26],
      }),
    }).addTo(map);
    marker.on("dragend", () => {
      const p = marker!.getLatLng();
      nameFromMap(p.lat, p.lng);
    });
  } else {
    marker.setLatLng(pos);
  }
}

onMounted(async () => {
  if (!el.value) return;
  L = await import("leaflet");
  const pos = current();
  map = L.map(el.value, { scrollWheelZoom: false }).setView(pos ?? MN_CENTER, pos ? 8 : 5);
  L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
  }).addTo(map);
  map.on("click", (e: Leaflet.LeafletMouseEvent) => nameFromMap(e.latlng.lat, e.latlng.lng));
  syncMarker();
});

watch(() => [props.lat, props.lng], () => syncMarker());

onBeforeUnmount(() => {
  map?.remove();
  map = null;
  marker = null;
});
</script>

<template>
  <div class="relative z-0 overflow-hidden rounded-lg border border-slate-200 bg-white">
    <!-- search + quick picks -->
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50 p-2">
      <form class="relative flex min-w-[220px] flex-1 items-center" @submit.prevent="search">
        <Search :size="14" class="pointer-events-none absolute left-3 text-slate-400" />
        <input
          v-model="query"
          type="search"
          placeholder="Search a place in Mongolia… (e.g. Khongor, Murun)"
          class="adm-input !py-1.5 !pl-8 text-xs"
          @keydown.enter.prevent="search"
        />
        <Loader2 v-if="searching" :size="14" class="absolute right-3 animate-spin text-slate-400" />
      </form>
      <select v-if="knownPlaces.length" class="adm-input !w-56 !py-1.5 text-xs" @change="chooseKnown">
        <option value="">Pick a destination…</option>
        <option v-for="p in knownPlaces" :key="p.name" :value="p.name">{{ p.name }}</option>
      </select>
    </div>

    <ul v-if="results.length" class="max-h-48 divide-y divide-slate-100 overflow-y-auto border-b border-slate-100">
      <li v-for="(r, i) in results" :key="i">
        <button
          type="button"
          class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-semibold text-slate-700 hover:bg-primary-50"
          @click="choose(r)"
        >
          <MapPin :size="13" class="shrink-0 text-primary-700" /> {{ r.name }}
        </button>
      </li>
    </ul>

    <div ref="el" class="w-full bg-slate-100" :style="{ height: height ?? '16rem' }" />

    <p class="border-t border-slate-100 bg-slate-50 px-3 py-1.5 text-[11px] font-semibold text-slate-500">
      Search, pick a destination, or click the map — drag the pin to fine-tune.
      <span v-if="naming" class="ml-1 text-slate-400">Finding place name…</span>
    </p>
  </div>
</template>

<style>
.amp-pin {
  width: 26px;
  height: 26px;
  border-radius: 50% 50% 50% 0;
  background: #14436b;
  border: 3px solid #fff;
  transform: rotate(-45deg);
  box-shadow: 0 3px 8px rgba(12, 42, 68, 0.45);
}
</style>
