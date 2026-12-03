<script setup lang="ts">
import { ArrowLeft, Crosshair, History, Loader2, MapPin, Plus, Save, Trash2, X } from "lucide-vue-next";
import type { Tour } from "~/types";
import { adminError } from "~/composables/useAdmin";


const route = useRoute();
const isNew = computed(() => route.params.id === "new");
const id = computed(() => String(route.params.id));

useSeoMeta({ title: () => (isNew.value ? "New tour — admin" : "Edit tour — admin") });

type MetaOptions = {
  images: string[];
  tour_categories: { id: number; name: string }[];
  destinations: { id: number; name: string; lat: number | string | null; lng: number | string | null }[];
};

const { data: meta } = await useAsyncData("admin-meta-options", () => adminFetch<MetaOptions>("/meta"));

type Day = {
  uid: string; // stable key for the editor only, never sent to the server
  span: number; // how many days this row covers (Days 3–6 at one place = 4)
  day_number: number;
  title: string;
  description: string;
  meals: string;
  accommodation: string;
  distance: string;
  map_label: string;
  lat: string | number | null;
  lng: string | number | null;
};
type Price = { min_people: number; max_people: number; price: number };
type Departure = { id?: number | null; start_date: string; end_date: string; price: number | null; seats_total: number; seats_left: number; status: string };
type GoodToKnow = { title: string; body: string };

let uidSeq = 0;
const newUid = () => `d${Date.now().toString(36)}${(uidSeq++).toString(36)}`;

const form = reactive({
  title: "",
  slug: "",
  excerpt: "",
  overview: "",
  type: "private",
  duration_days: 1,
  price_from: 0,
  rating: 5,
  reviews_count: 0,
  image: "/images/hero-steppe.svg",
  is_featured: false,
  is_best_seller: false,
  is_published: true,
  sort_order: 0,
  categories: [] as number[],
  destinations: [] as number[],
  highlightsText: "",
  includedText: "",
  excludedText: "",
  good_to_know: [] as GoodToKnow[],
  itinerary_days: [] as Day[],
  prices: [] as Price[],
  departures: [] as Departure[],
});

if (!isNew.value) {
  const tour = await adminFetch<Tour>(`/tours/${id.value}`);
  Object.assign(form, {
    title: tour.title,
    slug: tour.slug,
    excerpt: tour.excerpt,
    overview: tour.overview ?? "",
    type: tour.type,
    duration_days: tour.duration_days,
    price_from: Number(tour.price_from),
    rating: Number(tour.rating),
    reviews_count: tour.reviews_count,
    image: tour.image ?? "/images/hero-steppe.svg",
    is_featured: !!tour.is_featured,
    is_best_seller: !!tour.is_best_seller,
    is_published: !!(tour as any).is_published,
    sort_order: (tour as any).sort_order ?? 0,
    categories: (tour.categories ?? []).map((c) => c.id),
    destinations: (tour.destinations ?? []).map((d) => d.id),
    highlightsText: (tour.highlights ?? []).join("\n"),
    includedText: (tour.included ?? []).join("\n"),
    excludedText: (tour.excluded ?? []).join("\n"),
    good_to_know: tour.good_to_know ?? [],
    itinerary_days: (tour.itinerary_days ?? []).map((d, i, all) => ({
      uid: newUid(),
      // a jump in numbering (day 3, next row day 7) means this row covers 3–6
      span: Math.max(1, (all[i + 1]?.day_number ?? Math.max(tour.duration_days, d.day_number) + 1) - d.day_number),
      day_number: d.day_number,
      title: d.title,
      description: d.description,
      meals: d.meals ?? "",
      accommodation: d.accommodation ?? "",
      distance: d.distance ?? "",
      map_label: d.map_label ?? "",
      lat: d.lat ?? null,
      lng: d.lng ?? null,
    })),
    prices: (tour.prices ?? []).map((p) => ({
      min_people: p.min_people,
      max_people: p.max_people,
      price: Number(p.price),
    })),
    departures: (tour.departures ?? []).map((d) => ({
      id: (d as any).id ?? null,
      start_date: d.start_date.slice(0, 10),
      end_date: d.end_date.slice(0, 10),
      price: d.price === null ? null : Number(d.price),
      seats_total: d.seats_total,
      seats_left: d.seats_left,
      status: d.status,
    })),
  });
}

/* ── auto draft ────────────────────────────────────────────
 * Every change is kept in this browser (localStorage) a moment after you
 * type. If the page is closed, the session ends, the connection drops or
 * a save fails, the work is not lost: opening the tour again offers to
 * restore the draft. A successful save clears it. */
const DRAFT_KEY = computed(() => `mm-tour-draft:${isNew.value ? "new" : id.value}`);
// uids are regenerated on every load, so they are left out of comparisons
const stable = (value: unknown) => JSON.stringify(value, (k, v) => (k === "uid" ? undefined : v));
const snapshot = () => stable(form);
let savedSnapshot = snapshot();
const dirty = ref(false);
const draft = ref<{ at: number; form: typeof form } | null>(null);

function readDraft() {
  try {
    const raw = localStorage.getItem(DRAFT_KEY.value);
    if (!raw) return null;
    const parsed = JSON.parse(raw);
    return parsed?.form ? parsed : null;
  } catch {
    return null;
  }
}
function writeDraft() {
  try {
    localStorage.setItem(DRAFT_KEY.value, JSON.stringify({ at: Date.now(), form }));
  } catch {
    /* storage full or blocked: nothing else to do */
  }
}
function clearDraft() {
  try {
    localStorage.removeItem(DRAFT_KEY.value);
  } catch {
    /* ignore */
  }
}

onMounted(() => {
  const found = readDraft();
  // only offer it when it actually differs from what the server has
  if (found && stable(found.form) !== savedSnapshot) draft.value = found;
  else if (found) clearDraft();
});

function restoreDraft() {
  if (!draft.value) return;
  const f = draft.value.form as any;
  for (const d of f.itinerary_days ?? []) d.uid ||= newUid();
  Object.assign(form, f);
  draft.value = null;
  dirty.value = true;
}
function discardDraft() {
  draft.value = null;
  clearDraft();
}

let draftTimer: ReturnType<typeof setTimeout> | undefined;
watch(
  form,
  () => {
    dirty.value = snapshot() !== savedSnapshot;
    clearTimeout(draftTimer);
    // while a restore offer is open, don't overwrite the stored draft
    if (dirty.value && !draft.value) draftTimer = setTimeout(writeDraft, 600);
  },
  { deep: true },
);

const draftAge = computed(() => {
  if (!draft.value) return "";
  const min = Math.round((Date.now() - draft.value.at) / 60000);
  if (min < 1) return "just now";
  if (min < 60) return `${min} min ago`;
  const h = Math.round(min / 60);
  return h < 48 ? `${h} h ago` : new Date(draft.value.at).toLocaleString();
});

// warn before closing the tab / leaving with unsaved changes
function beforeUnload(e: BeforeUnloadEvent) {
  if (!dirty.value) return;
  writeDraft();
  e.preventDefault();
  e.returnValue = "";
}
onMounted(() => window.addEventListener("beforeunload", beforeUnload));
onBeforeUnmount(() => {
  window.removeEventListener("beforeunload", beforeUnload);
  clearTimeout(draftTimer);
  if (dirty.value) writeDraft();
});
onBeforeRouteLeave(() => {
  if (!dirty.value || saving.value) return true;
  writeDraft();
  return window.confirm("You have unsaved changes. Leave anyway? (A draft is kept and offered when you come back.)");
});

watch(
  () => form.title,
  (title) => {
    if (isNew.value && title) {
      form.slug = title
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, "-")
        .replace(/^-+|-+$/g, "");
    }
  },
);

const lines = (text: string) =>
  text.split("\n").map((l) => l.trim()).filter(Boolean);

const saving = ref(false);
const errorBox = ref<HTMLElement | null>(null);
const error = ref<string | null>(null);
const saved = ref(false);

async function save() {
  saving.value = true;
  error.value = null;
  saved.value = false;
  const payload = {
    title: form.title,
    slug: form.slug,
    excerpt: form.excerpt,
    overview: form.overview || null,
    type: form.type,
    duration_days: Number(form.duration_days),
    price_from: Number(form.price_from),
    rating: Number(form.rating),
    reviews_count: Number(form.reviews_count),
    image: form.image,
    is_featured: form.is_featured,
    is_best_seller: form.is_best_seller,
    is_published: form.is_published,
    sort_order: Number(form.sort_order),
    highlights: lines(form.highlightsText),
    included: lines(form.includedText),
    excluded: lines(form.excludedText),
    good_to_know: form.good_to_know,
    categories: form.categories,
    destinations: form.destinations,
    itinerary_days: form.itinerary_days.map(({ uid: _uid, span: _span, ...d }, i) => ({
      ...d,
      day_number: dayStart.value[i] ?? i + 1,
      map_label: d.map_label || null,
      lat: d.lat === "" || d.lat === null ? null : Number(d.lat),
      lng: d.lng === "" || d.lng === null ? null : Number(d.lng),
    })),
    prices: form.prices,
    departures: form.departures,
  };
  try {
    if (isNew.value) {
      const created = await adminFetch<Tour>("/tours", { method: "POST", body: payload });
      clearDraft();
      savedSnapshot = snapshot();
      dirty.value = false;
      await navigateTo(`/admin/tours/${created.id}`);
    } else {
      const fresh = await adminFetch<Tour>(`/tours/${id.value}`, { method: "PUT", body: payload });
      // new departures now have ids; keep them so the next save updates them
      (fresh.departures ?? []).forEach((d: any, i: number) => {
        if (form.departures[i]) form.departures[i]!.id = d.id;
      });
      clearDraft();
      savedSnapshot = snapshot();
      dirty.value = false;
      saved.value = true;
      setTimeout(() => (saved.value = false), 2500);
    }
  } catch (e) {
    writeDraft();
    const status = (e as { statusCode?: number })?.statusCode;
    error.value =
      status === 401
        ? "Your session ended. Your changes are kept as a draft — sign in again and open this tour to restore them."
        : status && status >= 500
          ? "The server could not save the tour. Nothing was changed, and your edits are kept as a draft here — try Save again."
          : !status
            ? "No connection to the server. Your edits are kept as a draft — try Save again in a moment."
            : adminError(e);
    await nextTick();
    errorBox.value?.scrollIntoView({ behavior: "smooth", block: "center" });
  } finally {
    saving.value = false;
  }
}

function addDay() {
  form.itinerary_days.push({
    uid: newUid(),
    span: 1,
    day_number: form.itinerary_days.length + 1,
    title: "",
    description: "",
    meals: "B+L+D",
    accommodation: "Ger camp / family ger",
    distance: "",
    map_label: "",
    lat: null,
    lng: null,
  });
}

// the day whose inline map picker is open (-1 = none)
const openPicker = ref(-1);
// days whose map label was filled in automatically from a map pick
const autoLabelled = new WeakSet<object>();

// first day number of every row, counting multi-day rows
const dayStart = computed(() => {
  let n = 1;
  return form.itinerary_days.map((d) => {
    const start = n;
    n += Math.max(1, Number(d.span) || 1);
    return start;
  });
});
const totalDays = computed(() =>
  form.itinerary_days.reduce((sum, d) => sum + Math.max(1, Number(d.span) || 1), 0),
);
function dayLabel(i: number) {
  const start = dayStart.value[i] ?? i + 1;
  const span = Math.max(1, Number(form.itinerary_days[i]?.span) || 1);
  return span > 1 ? `Days ${start}–${start + span - 1}` : `Day ${start}`;
}

function removeDay(index: number) {
  const day = form.itinerary_days[index];
  if (day && (day.title || day.description) && !window.confirm(`Delete ${dayLabel(index).toLowerCase()}${day.title ? ` “${day.title}”` : ""}?`)) return;
  form.itinerary_days.splice(index, 1);
  if (openPicker.value === index) openPicker.value = -1;
  else if (openPicker.value > index) openPicker.value--;
}

function togglePicker(index: number) {
  openPicker.value = openPicker.value === index ? -1 : index;
}

function onDayPick(day: Day, name: string | null, explicit: boolean) {
  if (!name) return;
  // a named place always renames the stop; a bare map click only fills
  // a label the editor has not typed themselves
  if (explicit || !day.map_label || autoLabelled.has(day)) {
    day.map_label = name;
    autoLabelled.add(day);
  }
}

function clearLocation(day: Day) {
  day.lat = null;
  day.lng = null;
  if (autoLabelled.has(day)) day.map_label = "";
}

// overview map: clicking a pin opens that day's picker
const overviewIndex = computed({
  get: () => Math.max(0, openPicker.value),
  set: (i: number) => {
    openPicker.value = i;
  },
});

function onMapSet({ index, lat, lng }: { index: number; lat: number; lng: number }) {
  const day = form.itinerary_days[index];
  if (!day) return;
  day.lat = lat;
  day.lng = lng;
}

const placedDays = computed(() => form.itinerary_days.filter((d) => d.lat && d.lng).length);

watch(
  () => form.itinerary_days.length,
  (len) => {
    if (openPicker.value >= len) openPicker.value = -1;
  },
);
</script>

<template>
  <form @submit.prevent="save">
    <div class="sticky top-0 z-20 -mx-1 mb-6 flex flex-wrap items-center justify-between gap-3 bg-slate-50/90 px-1 py-2 backdrop-blur">
      <div class="flex items-center gap-3">
        <NuxtLink to="/admin/tours" class="adm-btn-outline !px-2.5"><ArrowLeft :size="15" /></NuxtLink>
        <h1 class="adm-page-title">
          {{ isNew ? "New tour" : form.title || "Edit tour" }}
        </h1>
      </div>
      <div class="flex items-center gap-2">
        <span v-if="saved" class="text-sm font-bold text-emerald-600">Saved ✓</span>
        <span v-else-if="dirty" class="text-xs font-semibold text-amber-600" title="Kept as a draft in this browser until you save">
          Unsaved changes · draft kept
        </span>
        <button type="submit" :disabled="saving" class="adm-btn-primary">
          <Loader2 v-if="saving" :size="14" class="animate-spin" />
          <Save v-else :size="14" />
          Save tour
        </button>
      </div>
    </div>

    <div
      v-if="draft"
      class="mb-4 flex flex-wrap items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
    >
      <History :size="16" class="shrink-0" />
      <span class="flex-1 font-medium">You have unsaved changes to this tour from {{ draftAge }}.</span>
      <button type="button" class="adm-btn-primary !py-1.5 text-xs" @click="restoreDraft">Restore draft</button>
      <button type="button" class="adm-btn-outline !py-1.5 text-xs" @click="discardDraft">Discard</button>
    </div>

    <div v-if="error" ref="errorBox" class="mb-4 flex items-start gap-3 rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
      <span class="flex-1">{{ error }}</span>
      <button type="button" class="text-red-400 hover:text-red-700" aria-label="Dismiss" @click="error = null"><X :size="15" /></button>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1fr_320px]">
      <div class="space-y-6">
        <!-- basics -->
        <section class="adm-card">
          <h2 class="mb-4 font-bold text-slate-900">Basics</h2>
          <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="adm-label">Title *</label><input v-model="form.title" required class="adm-input" /></div>
            <div><label class="adm-label">Slug *</label><input v-model="form.slug" required class="adm-input" /></div>
            <div>
              <label class="adm-label">Type *</label>
              <select v-model="form.type" class="adm-input">
                <option value="join">Join a group</option>
                <option value="private">Private</option>
              </select>
            </div>
            <div>
              <label class="adm-label">Image</label>
              <div class="flex items-center gap-2.5">
                <select v-model="form.image" class="adm-input">
                  <option v-for="img in meta?.images ?? []" :key="img" :value="img">{{ img.replace("/images/", "").replace(".svg", "") }}</option>
                </select>
                <img v-if="form.image" :src="form.image" alt="" class="h-10 w-16 shrink-0 rounded-md border border-slate-200 object-cover" />
              </div>
            </div>
            <div><label class="adm-label">Duration (days) *</label><input v-model.number="form.duration_days" type="number" min="1" class="adm-input" /></div>
            <div><label class="adm-label">Price from (USD) *</label><input v-model.number="form.price_from" type="number" min="0" class="adm-input" /></div>
            <div><label class="adm-label">Rating</label><input v-model.number="form.rating" type="number" min="0" max="5" step="0.1" class="adm-input" /></div>
            <div><label class="adm-label">Review count</label><input v-model.number="form.reviews_count" type="number" min="0" class="adm-input" /></div>
          </div>
          <div class="mt-4">
            <label class="adm-label">Excerpt *</label>
            <textarea v-model="form.excerpt" rows="2" required class="adm-input" />
          </div>
          <div class="mt-4">
            <label class="adm-label">Overview</label>
            <AdminRichEditor v-model="form.overview" />
          </div>
        </section>

        <!-- lists -->
        <section class="adm-card">
          <h2 class="mb-4 font-bold text-slate-900">Highlights &amp; services <span class="text-xs font-semibold text-slate-400">(one per line)</span></h2>
          <div class="grid gap-4 lg:grid-cols-3">
            <div><label class="adm-label">Highlights</label><textarea v-model="form.highlightsText" rows="6" class="adm-input" /></div>
            <div><label class="adm-label">Included</label><textarea v-model="form.includedText" rows="6" class="adm-input" /></div>
            <div><label class="adm-label">Not included</label><textarea v-model="form.excludedText" rows="6" class="adm-input" /></div>
          </div>
          <div class="mt-5">
            <div class="mb-2 flex items-center justify-between">
              <label class="adm-label !mb-0">Good to know</label>
              <button type="button" class="adm-btn-outline" @click="form.good_to_know.push({ title: '', body: '' })">
                <Plus :size="13" /> Add
              </button>
            </div>
            <div v-for="(g, i) in form.good_to_know" :key="i" class="mb-3 rounded-lg border border-slate-200 p-3">
              <div class="flex gap-3">
                <div class="flex-1 space-y-2">
                  <input v-model="g.title" placeholder="Title" class="adm-input" />
                  <textarea v-model="g.body" placeholder="Body" rows="2" class="adm-input" />
                </div>
                <button type="button" class="adm-btn-danger h-fit !px-2.5" @click="form.good_to_know.splice(i, 1)">
                  <Trash2 :size="14" />
                </button>
              </div>
            </div>
          </div>
        </section>

        <!-- itinerary -->
        <section class="adm-card">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="font-bold text-slate-900">
              Itinerary ({{ totalDays }} days)
              <span
                v-if="form.itinerary_days.length && totalDays !== Number(form.duration_days)"
                class="ml-2 text-xs font-semibold text-amber-600"
              >duration is set to {{ form.duration_days }}</span>
            </h2>
            <button type="button" class="adm-btn-outline" @click="addDay"><Plus :size="13" /> Add day</button>
          </div>
          <div
            v-for="(day, i) in form.itinerary_days"
            :key="day.uid"
            class="mb-3 rounded-lg border p-3 transition-colors"
            :class="i === openPicker ? 'border-primary-400 bg-primary-50/40' : 'border-slate-200'"
          >
            <div class="mb-2 flex items-center justify-between">
              <div class="flex items-center gap-3">
                <span class="text-xs font-extrabold uppercase text-primary-700">{{ dayLabel(i) }}</span>
                <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-500" title="Several days at the same place (e.g. 4 days of horse riding) can be one row">
                  Number of days
                  <input v-model.number="day.span" type="number" min="1" max="30" class="adm-input !w-16 !py-1 text-xs" />
                </label>
              </div>
              <button type="button" class="adm-btn-danger !px-2.5" @click="removeDay(i)">
                <Trash2 :size="14" />
              </button>
            </div>
            <div class="space-y-2">
              <input v-model="day.title" placeholder="Day title" class="adm-input" />
              <AdminRichEditor v-model="day.description" placeholder="Description — use the list button for activities" />
              <div class="grid gap-2 sm:grid-cols-3">
                <input v-model="day.meals" placeholder="Meals (B+L+D)" class="adm-input" />
                <input v-model="day.accommodation" placeholder="Accommodation" class="adm-input" />
                <input v-model="day.distance" placeholder="Distance" class="adm-input" />
              </div>

              <!-- location: picked on the map, never typed -->
              <div class="flex flex-wrap items-center gap-2 rounded-lg bg-slate-50 p-2">
                <template v-if="day.lat && day.lng">
                  <span class="flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200">
                    <MapPin :size="13" /> On the map
                  </span>
                  <input
                    v-model="day.map_label"
                    placeholder="Name shown on the map"
                    class="adm-input !w-52 !py-1.5 text-xs"
                    title="Name shown next to this stop on the tour map"
                  />
                  <button type="button" class="adm-btn-outline !py-1.5 text-xs" @click="togglePicker(i)">
                    <Crosshair :size="13" /> {{ openPicker === i ? "Done" : "Change" }}
                  </button>
                  <button type="button" class="text-xs font-bold text-red-500 hover:underline" @click="clearLocation(day)">
                    Remove
                  </button>
                </template>
                <template v-else>
                  <span class="text-xs font-semibold text-slate-400">No location on the map yet.</span>
                  <button type="button" class="adm-btn-primary ml-auto !py-1.5 text-xs" @click="togglePicker(i)">
                    <Crosshair :size="13" /> {{ openPicker === i ? "Close map" : "Choose on map" }}
                  </button>
                </template>
              </div>

              <AdminMapPicker
                v-if="openPicker === i"
                v-model:lat="day.lat"
                v-model:lng="day.lng"
                :places="meta?.destinations ?? []"
                @pick="(name, explicit) => onDayPick(day, name, explicit)"
              />
            </div>
          </div>

          <div v-if="placedDays > 0" class="mt-5">
            <p class="adm-label">Route overview — drag a pin to adjust, click one to edit that day</p>
            <AdminRouteMapEditor
              v-model:active-index="overviewIndex"
              :click-to-place="false"
              :days="form.itinerary_days"
              @set="onMapSet"
            />
          </div>
          <p class="mt-2 text-xs text-slate-400">
            Two or more days with a location give the tour page its route map.
          </p>
        </section>

        <!-- prices & departures -->
        <section class="adm-card">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="font-bold text-slate-900">Pax based prices</h2>
            <button type="button" class="adm-btn-outline" @click="form.prices.push({ min_people: 1, max_people: 2, price: 0 })">
              <Plus :size="13" /> Add tier
            </button>
          </div>
          <div v-for="(p, i) in form.prices" :key="i" class="mb-2 flex items-center gap-2">
            <input v-model.number="p.min_people" type="number" min="1" class="adm-input !w-24" title="Min pax" />
            <span class="text-slate-400">–</span>
            <input v-model.number="p.max_people" type="number" min="1" class="adm-input !w-24" title="Max pax" />
            <input v-model.number="p.price" type="number" min="0" class="adm-input !w-32" title="Price USD" />
            <span class="text-xs font-bold text-slate-400">USD</span>
            <button type="button" class="adm-btn-danger !px-2.5" @click="form.prices.splice(i, 1)"><Trash2 :size="14" /></button>
          </div>

          <div class="mb-4 mt-6 flex items-center justify-between">
            <h2 class="font-bold text-slate-900">Departures</h2>
            <button
              type="button"
              class="adm-btn-outline"
              @click="form.departures.push({ start_date: '', end_date: '', price: form.price_from, seats_total: 16, seats_left: 16, status: 'open' })"
            >
              <Plus :size="13" /> Add departure
            </button>
          </div>
          <div v-for="(d, i) in form.departures" :key="i" class="mb-2 grid items-center gap-2 lg:grid-cols-[1fr_1fr_100px_80px_80px_110px_auto]">
            <input v-model="d.start_date" type="date" class="adm-input" title="Start" />
            <input v-model="d.end_date" type="date" class="adm-input" title="End" />
            <input v-model.number="d.price" type="number" min="0" class="adm-input" title="Price" />
            <input v-model.number="d.seats_total" type="number" min="1" class="adm-input" title="Seats" />
            <input v-model.number="d.seats_left" type="number" min="0" class="adm-input" title="Left" />
            <select v-model="d.status" class="adm-input">
              <option value="open">Open</option>
              <option value="guaranteed">Guaranteed</option>
              <option value="full">Full</option>
            </select>
            <button type="button" class="adm-btn-danger !px-2.5" @click="form.departures.splice(i, 1)"><Trash2 :size="14" /></button>
          </div>
        </section>
      </div>

      <!-- sidebar -->
      <aside class="space-y-6">
        <section class="adm-card">
          <h2 class="mb-3 font-bold text-slate-900">Visibility</h2>
          <label class="flex items-center gap-2 py-1 text-sm font-semibold text-slate-700">
            <input v-model="form.is_published" type="checkbox" class="h-4 w-4 accent-primary-700" /> Published
          </label>
          <label class="flex items-center gap-2 py-1 text-sm font-semibold text-slate-700">
            <input v-model="form.is_featured" type="checkbox" class="h-4 w-4 accent-primary-700" /> Featured on homepage
          </label>
          <label class="flex items-center gap-2 py-1 text-sm font-semibold text-slate-700">
            <input v-model="form.is_best_seller" type="checkbox" class="h-4 w-4 accent-primary-700" /> Best seller badge
          </label>
          <div class="mt-3">
            <label class="adm-label">Sort order</label>
            <input v-model.number="form.sort_order" type="number" class="adm-input" />
          </div>
        </section>

        <section class="adm-card">
          <h2 class="mb-3 font-bold text-slate-900">Categories</h2>
          <label
            v-for="cat in meta?.tour_categories ?? []"
            :key="cat.id"
            class="flex items-center gap-2 py-1 text-sm text-slate-700"
          >
            <input v-model="form.categories" type="checkbox" :value="cat.id" class="h-4 w-4 accent-primary-700" />
            {{ cat.name }}
          </label>
        </section>

        <section class="adm-card">
          <h2 class="mb-3 font-bold text-slate-900">Destinations</h2>
          <label
            v-for="dest in meta?.destinations ?? []"
            :key="dest.id"
            class="flex items-center gap-2 py-1 text-sm text-slate-700"
          >
            <input v-model="form.destinations" type="checkbox" :value="dest.id" class="h-4 w-4 accent-primary-700" />
            {{ dest.name }}
          </label>
        </section>
      </aside>
    </div>
  </form>
</template>
