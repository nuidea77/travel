<script setup lang="ts">
import "leaflet/dist/leaflet.css";
import type * as Leaflet from "leaflet";

type Day = {
  title: string;
  map_label: string;
  lat: string | number | null;
  lng: string | number | null;
};

const props = defineProps<{ days: Day[]; activeIndex: number; clickToPlace?: boolean }>();
const emit = defineEmits<{
  (e: "update:activeIndex", value: number): void;
  (e: "set", payload: { index: number; lat: number; lng: number }): void;
}>();

const el = ref<HTMLElement | null>(null);
let L: typeof Leaflet | null = null;
let map: Leaflet.Map | null = null;
let layer: Leaflet.LayerGroup | null = null;
let fitted = false;

const MN_CENTER: [number, number] = [46.86, 103.85];

function coords(day: Day): [number, number] | null {
  const lat = Number(day.lat);
  const lng = Number(day.lng);
  if (!day.lat || !day.lng || Number.isNaN(lat) || Number.isNaN(lng)) return null;
  return [lat, lng];
}

function setDay(index: number, lat: number, lng: number) {
  emit("set", { index, lat: Number(lat.toFixed(5)), lng: Number(lng.toFixed(5)) });
  // move the cursor on to the next day that still has no location
  for (let step = 1; step <= props.days.length; step++) {
    const next = (index + step) % props.days.length;
    if (!coords(props.days[next]!)) {
      emit("update:activeIndex", next);
      return;
    }
  }
}

function render() {
  if (!map || !L || !layer) return;
  layer.clearLayers();

  const line: [number, number][] = [];
  props.days.forEach((day, i) => {
    const pos = coords(day);
    if (!pos) return;
    line.push(pos);
    const isActive = i === props.activeIndex;
    const m = L!.marker(pos, {
      draggable: true,
      icon: L!.divIcon({
        className: "",
        html: `<div class="trm-marker${isActive ? " trm-marker--active" : ""}">${i + 1}</div>`,
        iconSize: [28, 28],
        iconAnchor: [14, 14],
      }),
    }).addTo(layer!);
    m.bindTooltip(day.map_label || day.title || `Day ${i + 1}`, { direction: "top", offset: [0, -12] });
    m.on("click", () => emit("update:activeIndex", i));
    m.on("dragend", () => {
      const p = m.getLatLng();
      emit("set", { index: i, lat: Number(p.lat.toFixed(5)), lng: Number(p.lng.toFixed(5)) });
    });
  });

  if (line.length > 1) {
    L.polyline(line, { color: "#14436b", weight: 2.5, opacity: 0.7, dashArray: "1 6" }).addTo(layer);
  }

  if (!fitted && line.length > 0) {
    fitted = true;
    if (line.length > 1) map.fitBounds(L.latLngBounds(line), { padding: [36, 36] });
    else map.setView(line[0]!, 8);
  }
}

onMounted(async () => {
  if (!el.value) return;
  L = await import("leaflet");
  map = L.map(el.value, { scrollWheelZoom: false }).setView(MN_CENTER, 5);
  L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
  }).addTo(map);
  layer = L.layerGroup().addTo(map);
  map.on("click", (e: Leaflet.LeafletMouseEvent) => {
    if (props.clickToPlace === false) return;
    if (props.activeIndex >= 0 && props.activeIndex < props.days.length) {
      setDay(props.activeIndex, e.latlng.lat, e.latlng.lng);
    }
  });
  render();
});

watch(
  () => [props.activeIndex, props.days.map((d) => `${d.lat}|${d.lng}|${d.map_label}`).join(";")],
  () => render(),
);

onBeforeUnmount(() => {
  map?.remove();
  map = null;
  layer = null;
});
</script>

<template>
  <div class="relative z-0 overflow-hidden rounded-lg border border-slate-200">
    <div ref="el" class="h-[380px] w-full bg-slate-100" />
  </div>
</template>

<style>
.trm-marker--active {
  background: #08a1ee !important;
  box-shadow:
    0 0 0 4px rgba(8, 161, 238, 0.3),
    0 2px 6px rgba(12, 42, 68, 0.45) !important;
}
</style>
