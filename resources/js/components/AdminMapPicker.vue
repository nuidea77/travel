<script setup lang="ts">
import "leaflet/dist/leaflet.css";
import type * as Leaflet from "leaflet";

const props = defineProps<{
  lat: string | number | null | undefined;
  lng: string | number | null | undefined;
}>();
const emit = defineEmits<{ (e: "update:lat" | "update:lng", value: number | null): void }>();

const el = ref<HTMLElement | null>(null);
let L: typeof Leaflet | null = null;
let map: Leaflet.Map | null = null;
let marker: Leaflet.Marker | null = null;

const MN_CENTER: [number, number] = [46.86, 103.85];

function current(): [number, number] | null {
  const lat = Number(props.lat);
  const lng = Number(props.lng);
  if (!props.lat || !props.lng || Number.isNaN(lat) || Number.isNaN(lng)) return null;
  return [lat, lng];
}

function place(lat: number, lng: number) {
  emit("update:lat", Number(lat.toFixed(5)));
  emit("update:lng", Number(lng.toFixed(5)));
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
        html: '<div class="trm-marker">📍</div>',
        iconSize: [28, 28],
        iconAnchor: [14, 14],
      }),
    }).addTo(map);
    marker.on("dragend", () => {
      const p = marker!.getLatLng();
      place(p.lat, p.lng);
    });
  } else {
    marker.setLatLng(pos);
  }
}

onMounted(async () => {
  if (!el.value) return;
  L = await import("leaflet");
  const pos = current();
  map = L.map(el.value, { scrollWheelZoom: false }).setView(pos ?? MN_CENTER, pos ? 9 : 5);
  L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
  }).addTo(map);
  map.on("click", (e: Leaflet.LeafletMouseEvent) => place(e.latlng.lat, e.latlng.lng));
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
  <div class="relative z-0 overflow-hidden rounded-lg border border-slate-200">
    <div ref="el" class="h-64 w-full bg-slate-100" />
    <p class="border-t border-slate-100 bg-slate-50 px-3 py-1.5 text-[11px] font-semibold text-slate-500">
      Click the map to set the location, or drag the pin.
      <template v-if="current()"> Current: {{ Number(lat).toFixed(4) }}, {{ Number(lng).toFixed(4) }}</template>
    </p>
  </div>
</template>
