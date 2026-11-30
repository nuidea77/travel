/**
 * Small Nuxt-compatibility layer so the app code (written Nuxt-style)
 * runs as a plain Vite + Vue SPA served by Laravel.
 */
import { ref, watch, type Ref, type WatchSource } from "vue";
import { router } from "~/router";

export function useRuntimeConfig() {
  return {
    public: {
      apiBase: (import.meta.env.VITE_API_BASE as string | undefined) ?? "/api",
    },
  };
}

/* ── shared state ────────────────────────────────────────── */
const states = new Map<string, Ref<unknown>>();

export function useState<T>(key: string, init?: () => T): Ref<T> {
  if (!states.has(key)) {
    states.set(key, ref(init ? init() : null) as Ref<unknown>);
  }
  return states.get(key) as Ref<T>;
}

/* ── cookies ─────────────────────────────────────────────── */
function readCookie(name: string): string | null {
  const hit = document.cookie.split("; ").find((c) => c.startsWith(name + "="));
  return hit ? decodeURIComponent(hit.slice(name.length + 1)) : null;
}

const cookieRefs = new Map<string, Ref<unknown>>();

export function useCookie<T = string | null>(
  name: string,
  opts: { maxAge?: number; sameSite?: string; default?: () => T } = {},
): Ref<T> {
  if (!cookieRefs.has(name)) {
    const raw = readCookie(name);
    const state = ref<unknown>(raw !== null ? raw : (opts.default?.() ?? null));
    watch(state, (value) => {
      if (value === null || value === undefined || value === "") {
        document.cookie = `${name}=; Max-Age=0; path=/`;
      } else {
        const maxAge = opts.maxAge ?? 60 * 60 * 24 * 14;
        const secure = location.protocol === "https:" ? "; Secure" : "";
        document.cookie = `${name}=${encodeURIComponent(String(value))}; Max-Age=${maxAge}; path=/; SameSite=${opts.sameSite ?? "Strict"}${secure}`;
      }
    });
    cookieRefs.set(name, state);
  }
  return cookieRefs.get(name) as Ref<T>;
}

/** Non-reactive cookie read for router guards. */
export function peekCookie(name: string): string | null {
  return readCookie(name);
}

/* ── navigation ──────────────────────────────────────────── */
export function navigateTo(to: string | Record<string, unknown>, opts: { replace?: boolean } = {}) {
  return opts.replace ? router.replace(to as string) : router.push(to as string);
}

/* ── data fetching ───────────────────────────────────────── */
export async function useAsyncData<T>(
  _key: string,
  handler: () => Promise<T>,
  opts: { default?: () => T; watch?: WatchSource[] } = {},
): Promise<{ data: Ref<T | null>; pending: Ref<boolean>; refresh: () => Promise<void> }> {
  const data = ref(opts.default ? opts.default() : null) as Ref<T | null>;
  const pending = ref(true);

  const refresh = async () => {
    pending.value = true;
    try {
      data.value = await handler();
    } finally {
      pending.value = false;
    }
  };

  if (opts.watch && opts.watch.length > 0) {
    watch(opts.watch, () => {
      void refresh();
    });
  }

  try {
    await refresh();
  } catch {
    /* pages render their fallbacks */
  }

  return { data, pending, refresh };
}

/* ── leftovers that may appear in ported files ───────────── */
export function definePageMeta(_meta: Record<string, unknown>): void {}

export function createError(input: { statusCode?: number; statusMessage?: string }) {
  return new Error(input.statusMessage ?? `Error ${input.statusCode ?? 500}`);
}
