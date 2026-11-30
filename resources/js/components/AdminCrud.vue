<script setup lang="ts">
import { Loader2, Pencil, Plus, Save, Search, Trash2, X } from "lucide-vue-next";
import { adminError } from "~/composables/useAdmin";

type FieldType =
  | "text"
  | "textarea"
  | "richtext"
  | "number"
  | "select"
  | "checkbox"
  | "date"
  | "image"
  | "map"
  | "hidden";

export type CrudField = {
  key: string;
  label: string;
  type: FieldType;
  required?: boolean;
  options?: { value: string | number; label: string }[];
  rows?: number;
  full?: boolean;
  default?: unknown;
  /** for type "map": the key that stores the longitude next to `key` (latitude) */
  lngKey?: string;
};

const props = defineProps<{
  title: string;
  endpoint: string;
  columns: { key: string; label: string }[];
  fields: CrudField[];
  /** Renders a cell; falls back to the raw value. */
  display?: (row: Record<string, unknown>, key: string) => string;
}>();

const editing = ref<Record<string, unknown> | null>(null);
const saving = ref(false);
const error = ref<string | null>(null);

// useAsyncData owns the rows so the server-fetched list survives hydration
const {
  data: rowsData,
  pending: loading,
  refresh: load,
} = await useAsyncData(`crud-${props.endpoint}`, () =>
  adminFetch<Record<string, unknown>[]>(props.endpoint),
);
const rows = computed(() => rowsData.value ?? []);

const q = ref("");
const filteredRows = computed(() => {
  const term = q.value.trim().toLowerCase();
  if (!term) return rows.value;
  return rows.value.filter((row) =>
    props.columns.some((col) => cell(row, col.key).toLowerCase().includes(term)),
  );
});

function blank(): Record<string, unknown> {
  const row: Record<string, unknown> = {};
  for (const field of props.fields) {
    row[field.key] =
      field.default ?? (field.type === "checkbox" ? true : field.type === "number" ? 0 : "");
  }
  return row;
}

function startCreate() {
  error.value = null;
  editing.value = blank();
}

function startEdit(row: Record<string, unknown>) {
  error.value = null;
  editing.value = { ...row };
}

async function save() {
  if (!editing.value) return;
  saving.value = true;
  error.value = null;
  const payload: Record<string, unknown> = {};
  for (const field of props.fields) {
    const value = editing.value[field.key];
    // empty inputs on optional fields go up as null (e.g. numeric lat/lng)
    payload[field.key] = value === "" && !field.required ? null : value;
  }
  try {
    if (editing.value.id) {
      await adminFetch(`${props.endpoint}/${editing.value.id}`, { method: "PUT", body: payload });
    } else {
      await adminFetch(props.endpoint, { method: "POST", body: payload });
    }
    editing.value = null;
    await load();
  } catch (e) {
    error.value = adminError(e);
  } finally {
    saving.value = false;
  }
}

async function remove(row: Record<string, unknown>) {
  if (!confirm("Delete this entry?")) return;
  try {
    await adminFetch(`${props.endpoint}/${row.id}`, { method: "DELETE" });
    await load();
  } catch (e) {
    alert(adminError(e));
  }
}

function cell(row: Record<string, unknown>, key: string): string {
  if (props.display) {
    const out = props.display(row, key);
    if (out !== "") return out;
  }
  const value = key.split(".").reduce<unknown>((acc, part) => (acc as any)?.[part], row);
  if (value === null || value === undefined || value === "") return "—";
  if (typeof value === "boolean") return value ? "Yes" : "No";
  return String(value);
}
</script>

<template>
  <div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="adm-page-title">{{ title }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ rows.length }} {{ rows.length === 1 ? "entry" : "entries" }}</p>
      </div>
      <div class="flex items-center gap-2">
        <div class="relative">
          <Search :size="15" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
          <input v-model="q" type="search" placeholder="Search…" class="adm-input !w-60 !pl-10" />
        </div>
        <button class="adm-btn-primary" @click="startCreate"><Plus :size="15" /> New</button>
      </div>
    </div>

    <!-- editor -->
    <Teleport to="body">
    <Transition name="adm-drawer">
    <div v-if="editing" class="fixed inset-0 z-[60] flex justify-end">
      <div class="absolute inset-0 bg-slate-900/30 backdrop-blur-[2px]" @click="editing = null" />
      <section class="adm-drawer-panel relative flex h-full w-full max-w-2xl flex-col bg-white shadow-[-24px_0_60px_-20px_rgba(15,23,42,0.35)]">
      <div class="flex h-16 shrink-0 items-center justify-between border-b border-slate-100 px-6">
        <div>
          <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-400">{{ title }}</p>
          <h2 class="font-bold text-slate-900">{{ editing.id ? "Edit entry" : "New entry" }}</h2>
        </div>
        <button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Close" @click="editing = null"><X :size="18" /></button>
      </div>
      <form class="grid flex-1 content-start gap-5 overflow-y-auto p-6 sm:grid-cols-2" @submit.prevent="save">
        <div
          v-for="field in fields.filter((f) => f.type !== 'hidden')"
          :key="field.key"
          :class="{ 'sm:col-span-2': field.full || ['textarea', 'richtext', 'map'].includes(field.type) }"
        >
          <label v-if="field.type !== 'checkbox'" class="adm-label">
            {{ field.label }}{{ field.required ? " *" : "" }}
          </label>
          <textarea
            v-if="field.type === 'textarea'"
            v-model="(editing as any)[field.key]"
            :rows="field.rows ?? 4"
            :required="field.required"
            class="adm-input"
          />
          <AdminRichEditor
            v-else-if="field.type === 'richtext'"
            v-model="(editing as any)[field.key]"
          />
          <AdminMapPicker
            v-else-if="field.type === 'map'"
            v-model:lat="(editing as any)[field.key]"
            v-model:lng="(editing as any)[field.lngKey ?? 'lng']"
          />
          <div v-else-if="field.type === 'image'" class="flex items-center gap-3">
            <select v-model="(editing as any)[field.key]" class="adm-input">
              <option v-for="opt in field.options ?? []" :key="String(opt.value)" :value="opt.value">
                {{ opt.label }}
              </option>
            </select>
            <img
              v-if="(editing as any)[field.key]"
              :src="String((editing as any)[field.key])"
              alt=""
              class="h-12 w-20 shrink-0 rounded-lg border border-slate-200 object-cover"
            />
          </div>
          <select v-else-if="field.type === 'select'" v-model="(editing as any)[field.key]" class="adm-input">
            <option v-for="opt in field.options ?? []" :key="String(opt.value)" :value="opt.value">
              {{ opt.label }}
            </option>
          </select>
          <label v-else-if="field.type === 'checkbox'" class="mt-6 flex items-center gap-2 text-sm font-semibold text-slate-700">
            <input v-model="(editing as any)[field.key]" type="checkbox" class="h-4 w-4 accent-primary-700" />
            {{ field.label }}
          </label>
          <input
            v-else
            v-model="(editing as any)[field.key]"
            :type="field.type"
            :required="field.required"
            class="adm-input"
          />
        </div>
        <p v-if="error" class="rounded-lg bg-red-50 px-3 py-2 text-sm font-medium text-red-700 sm:col-span-2">
          {{ error }}
        </p>
        <div class="sticky bottom-0 -mx-6 -mb-6 mt-2 flex justify-end gap-2 border-t border-slate-100 bg-white/95 px-6 py-4 backdrop-blur sm:col-span-2">
          <button type="button" class="adm-btn-outline" @click="editing = null">Cancel</button>
          <button type="submit" :disabled="saving" class="adm-btn-primary">
            <Loader2 v-if="saving" :size="14" class="animate-spin" />
            <Save v-else :size="14" />
            Save changes
          </button>
        </div>
      </form>
      </section>
    </div>
    </Transition>
    </Teleport>

    <!-- table -->
    <div class="adm-card overflow-x-auto !p-0">
      <table class="w-full min-w-[640px]">
        <thead class="border-b border-slate-100">
          <tr>
            <th v-for="col in columns" :key="col.key" class="adm-th">{{ col.label }}</th>
            <th class="adm-th" />
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="row in filteredRows" :key="String(row.id)" class="transition-colors hover:bg-slate-50/70">
            <td v-for="col in columns" :key="col.key" class="adm-td max-w-sm">
              <span class="line-clamp-2">{{ cell(row, col.key) }}</span>
            </td>
            <td class="adm-td whitespace-nowrap text-right">
              <button class="adm-btn-outline mr-1 !px-2.5" title="Edit" @click="startEdit(row)">
                <Pencil :size="14" />
              </button>
              <button class="adm-btn-danger !px-2.5" title="Delete" @click="remove(row)">
                <Trash2 :size="14" />
              </button>
            </td>
          </tr>
          <tr v-if="!loading && filteredRows.length === 0">
            <td class="adm-td text-slate-400" :colspan="columns.length + 1">{{ q ? "Nothing matches your search." : "No entries yet." }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style>
.adm-drawer-enter-active,
.adm-drawer-leave-active {
  transition: opacity 0.2s ease;
}
.adm-drawer-enter-active .adm-drawer-panel,
.adm-drawer-leave-active .adm-drawer-panel {
  transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);
}
.adm-drawer-enter-from,
.adm-drawer-leave-to {
  opacity: 0;
}
.adm-drawer-enter-from .adm-drawer-panel,
.adm-drawer-leave-to .adm-drawer-panel {
  transform: translateX(100%);
}
</style>
