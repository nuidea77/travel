<script setup lang="ts">
import "leaflet/dist/leaflet.css";
import type * as Leaflet from "leaflet";
import { formatDays } from "~/utils/day-ranges";

type Day = {
  day_number?: number;
  span?: number;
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

// every day a row covers, counting multi-day rows ("Number of days")
const dayNumbers = computed(() => {
  let n = 1;
  return props.days.map((d) => {
    const span = Math.max(1, Number(d.span) || 1);
    const out = Array.from({ length: span }, (_, k) => n + k);
    n += span;
    return out;
  });
});

function render() {
  if (!map || !L || !layer) return;
  layer.clearLayers();

  const line: [number, number][] = [];
  // days at the same spot share one pin ("3–4"), so no number hides
  // under another; dragging it moves all of those days together
  const pins: { pos: [number, number]; indexes: number[] }[] = [];
  props.days.forEach((day, i) => {
    const pos = coords(day);
    if (!pos) return;
    line.push(pos);
    const same = pins.find((p) => Math.abs(p.pos[0] - pos[0]) < 0.01 && Math.abs(p.pos[1] - pos[1]) < 0.01);
    if (same) same.indexes.push(i);
    else pins.push({ pos, indexes: [i] });
  });

  for (const pin of pins) {
    const isActive = pin.indexes.includes(props.activeIndex);
    const text = formatDays(pin.indexes.flatMap((i) => dayNumbers.value[i] ?? [i + 1]));
    const width = text.length > 2 ? Math.max(28, text.length * 7 + 12) : 28;
    const first = props.days[pin.indexes[0]!]!;
    const m = L!.marker(pin.pos, {
      draggable: true,
      icon: L!.divIcon({
        className: "",
        html: `<div class="trm-marker${text.length > 2 ? " trm-marker--wide" : ""}${isActive ? " trm-marker--active" : ""}">${text}</div>`,
        iconSize: [width, 28],
        iconAnchor: [width / 2, 14],
      }),
    }).addTo(layer!);
    m.bindTooltip(first.map_label || first.title || `Day ${pin.indexes[0]! + 1}`, { direction: "top", offset: [0, -12] });
    m.on("click", () => emit("update:activeIndex", pin.indexes[0]!));
    m.on("dragend", () => {
      const p = m.getLatLng();
      for (const index of pin.indexes) {
        emit("set", { index, lat: Number(p.lat.toFixed(5)), lng: Number(p.lng.toFixed(5)) });
      }
    });
  }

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
  () => [props.activeIndex, props.days.map((d) => `${d.lat}|${d.lng}|${d.map_label}|${d.span ?? 1}`).join(";")],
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
