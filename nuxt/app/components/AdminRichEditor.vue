<script setup lang="ts">
import {
  Bold,
  Heading2,
  Heading3,
  Italic,
  List,
  ListOrdered,
  Minus,
  Quote,
  Redo2,
  Strikethrough,
  Undo2,
} from "lucide-vue-next";
import { Editor, EditorContent } from "@tiptap/vue-3";
import StarterKit from "@tiptap/starter-kit";

const props = defineProps<{ modelValue: string; placeholder?: string }>();
const emit = defineEmits<{ (e: "update:modelValue", value: string): void }>();

/** Seeded content may be plain text — lift it into paragraphs once. */
function toHtml(value: string): string {
  if (!value) return "";
  if (/<[a-z][^>]*>/i.test(value)) return value;
  return value
    .split(/\n{2,}/)
    .map((p) => `<p>${p.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/\n/g, "<br>")}</p>`)
    .join("");
}

const editor = shallowRef<Editor | null>(null);
const tick = ref(0);

onMounted(() => {
  editor.value = new Editor({
    content: toHtml(props.modelValue),
    extensions: [StarterKit],
    editorProps: {
      attributes: {
        class: "adm-prose focus:outline-none",
      },
    },
    onUpdate({ editor: e }) {
      emit("update:modelValue", e.isEmpty ? "" : e.getHTML());
    },
    onTransaction() {
      tick.value++;
    },
  });
});

watch(
  () => props.modelValue,
  (value) => {
    const e = editor.value;
    if (!e) return;
    const html = toHtml(value);
    if (html !== e.getHTML() && !(e.isEmpty && !value)) {
      e.commands.setContent(html);
    }
  },
);

onBeforeUnmount(() => editor.value?.destroy());

function active(name: string, attrs?: Record<string, unknown>) {
  void tick.value;
  return editor.value?.isActive(name, attrs) ?? false;
}

const BUTTONS = computed(() => {
  void tick.value;
  const e = editor.value;
  return [
    { icon: Bold, title: "Bold", on: active("bold"), run: () => e?.chain().focus().toggleBold().run() },
    { icon: Italic, title: "Italic", on: active("italic"), run: () => e?.chain().focus().toggleItalic().run() },
    { icon: Strikethrough, title: "Strike", on: active("strike"), run: () => e?.chain().focus().toggleStrike().run() },
    null,
    { icon: Heading2, title: "Heading", on: active("heading", { level: 2 }), run: () => e?.chain().focus().toggleHeading({ level: 2 }).run() },
    { icon: Heading3, title: "Subheading", on: active("heading", { level: 3 }), run: () => e?.chain().focus().toggleHeading({ level: 3 }).run() },
    null,
    { icon: List, title: "Bullet list", on: active("bulletList"), run: () => e?.chain().focus().toggleBulletList().run() },
    { icon: ListOrdered, title: "Numbered list", on: active("orderedList"), run: () => e?.chain().focus().toggleOrderedList().run() },
    { icon: Quote, title: "Quote", on: active("blockquote"), run: () => e?.chain().focus().toggleBlockquote().run() },
    { icon: Minus, title: "Divider", on: false, run: () => e?.chain().focus().setHorizontalRule().run() },
    null,
    { icon: Undo2, title: "Undo", on: false, run: () => e?.chain().focus().undo().run() },
    { icon: Redo2, title: "Redo", on: false, run: () => e?.chain().focus().redo().run() },
  ] as ({ icon: unknown; title: string; on: boolean; run: () => void } | null)[];
});
</script>

<template>
  <div class="overflow-hidden rounded-lg border border-slate-200 bg-white focus-within:border-primary-500 focus-within:ring-2 focus-within:ring-primary-100">
    <div class="flex flex-wrap items-center gap-0.5 border-b border-slate-100 bg-slate-50 px-2 py-1.5">
      <template v-for="(btn, i) in BUTTONS" :key="i">
        <span v-if="btn === null" class="mx-1 h-5 w-px bg-slate-200" />
        <button
          v-else
          type="button"
          :title="btn.title"
          class="rounded-md p-1.5 text-slate-600 transition-colors hover:bg-slate-200 hover:text-ink"
          :class="{ '!bg-ink !text-white': btn.on }"
          @mousedown.prevent
          @click="btn.run()"
        >
          <component :is="btn.icon" :size="15" />
        </button>
      </template>
    </div>
    <ClientOnly>
      <EditorContent :editor="editor" />
      <template #fallback>
        <div class="px-4 py-3 text-sm text-slate-400">Loading editor…</div>
      </template>
    </ClientOnly>
  </div>
</template>

<style>
/* editor body typography (admin only) */
.adm-prose {
  min-height: 180px;
  padding: 0.9rem 1rem;
  font-size: 0.875rem;
  line-height: 1.65;
  color: #334155;
}
.adm-prose p {
  margin: 0 0 0.75em;
}
.adm-prose h2 {
  margin: 1em 0 0.4em;
  font-size: 1.2rem;
  font-weight: 800;
  color: #0f172a;
}
.adm-prose h3 {
  margin: 0.9em 0 0.35em;
  font-size: 1.05rem;
  font-weight: 700;
  color: #0f172a;
}
.adm-prose ul {
  margin: 0 0 0.75em;
  padding-left: 1.25em;
  list-style: disc;
}
.adm-prose ol {
  margin: 0 0 0.75em;
  padding-left: 1.25em;
  list-style: decimal;
}
.adm-prose blockquote {
  margin: 0 0 0.75em;
  border-left: 3px solid #cbd5e1;
  padding-left: 0.9em;
  color: #64748b;
}
.adm-prose hr {
  margin: 1em 0;
  border: none;
  border-top: 1px solid #e2e8f0;
}
</style>
