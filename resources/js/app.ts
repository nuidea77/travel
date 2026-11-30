import { createApp, defineComponent } from "vue";
import { RouterLink } from "vue-router";
import { createHead } from "@unhead/vue/client";
import App from "~/App.vue";
import { router } from "~/router";

const app = createApp(App);

app.use(router);
app.use(createHead());

// Nuxt-isms kept so the ported components work unchanged
app.component("NuxtLink", RouterLink);
app.component(
  "ClientOnly",
  defineComponent({
    setup(_, { slots }) {
      return () => slots.default?.();
    },
  }),
);

// Vue manages description/canonical from here on; drop the server copies
// so the live DOM never carries duplicates.
document.querySelectorAll("[data-ssr]").forEach((el) => el.remove());

router.isReady().then(() => app.mount("#app"));
