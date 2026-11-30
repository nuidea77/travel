import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";
import AutoImport from "unplugin-auto-import/vite";
import Components from "unplugin-vue-components/vite";
import path from "node:path";

export default defineConfig({
  plugins: [
    laravel({
      input: ["resources/css/app.css", "resources/js/app.ts"],
      refresh: ["resources/views/**"],
    }),
    vue({
      template: {
        transformAssetUrls: {
          // /images/... live in Laravel's public dir; leave them alone
          base: null,
          includeAbsolute: false,
        },
      },
    }),
    // Nuxt-style DX: vue/vue-router/unhead APIs and our composables
    // are available without imports
    AutoImport({
      imports: [
        "vue",
        "vue-router",
        { "@unhead/vue": ["useHead", "useSeoMeta"] },
        { ofetch: ["$fetch"] },
      ],
      dirs: ["resources/js/composables"],
      dts: "resources/js/auto-imports.d.ts",
      vueTemplate: true,
    }),
    Components({
      dirs: ["resources/js/components", "resources/js/layouts"],
      dts: "resources/js/components.d.ts",
    }),
  ],
  resolve: {
    alias: {
      "~": path.resolve(__dirname, "resources/js"),
    },
  },
});
