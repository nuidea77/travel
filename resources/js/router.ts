import { createRouter, createWebHistory } from "vue-router";
import { peekCookie } from "~/composables/nuxt-compat";

const admin = { layout: "admin", auth: true };

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: "/", component: () => import("~/pages/index.vue") },
    { path: "/tours", component: () => import("~/pages/tours/index.vue") },
    { path: "/tours/:slug", component: () => import("~/pages/tours/[slug].vue") },
    { path: "/trip-calendar", component: () => import("~/pages/trip-calendar.vue") },
    { path: "/blogs", component: () => import("~/pages/blogs/index.vue") },
    { path: "/blogs/:slug", component: () => import("~/pages/blogs/[slug].vue") },
    { path: "/about-us", component: () => import("~/pages/about-us.vue") },
    { path: "/about-mongolia", component: () => import("~/pages/about-mongolia.vue") },
    { path: "/car-rental", component: () => import("~/pages/car-rental.vue") },
    { path: "/contact", component: () => import("~/pages/contact.vue") },

    { path: "/admin/login", component: () => import("~/pages/admin/login.vue"), meta: { layout: "blank" } },
    { path: "/admin", component: () => import("~/pages/admin/index.vue"), meta: admin },
    { path: "/admin/tours", component: () => import("~/pages/admin/tours/index.vue"), meta: admin },
    { path: "/admin/tours/:id", component: () => import("~/pages/admin/tours/[id].vue"), meta: admin },
    { path: "/admin/posts", component: () => import("~/pages/admin/posts/index.vue"), meta: admin },
    { path: "/admin/posts/:id", component: () => import("~/pages/admin/posts/[id].vue"), meta: admin },
    { path: "/admin/categories", component: () => import("~/pages/admin/categories.vue"), meta: admin },
    { path: "/admin/destinations", component: () => import("~/pages/admin/destinations.vue"), meta: admin },
    { path: "/admin/testimonials", component: () => import("~/pages/admin/testimonials.vue"), meta: admin },
    { path: "/admin/pages", component: () => import("~/pages/admin/pages.vue"), meta: admin },
    { path: "/admin/bookings", component: () => import("~/pages/admin/bookings.vue"), meta: admin },
    { path: "/admin/messages", component: () => import("~/pages/admin/messages.vue"), meta: admin },
    { path: "/admin/settings", component: () => import("~/pages/admin/settings.vue"), meta: admin },
    { path: "/admin/users", component: () => import("~/pages/admin/users.vue"), meta: admin },
    { path: "/admin/profile", component: () => import("~/pages/admin/profile.vue"), meta: admin },

    { path: "/:pathMatch(.*)*", component: () => import("~/pages/not-found.vue"), meta: { noindex: true } },
  ],
  scrollBehavior(to, _from, savedPosition) {
    if (savedPosition) return savedPosition;
    if (to.hash) return { el: to.hash, top: 86, behavior: "smooth" };
    return { top: 0 };
  },
});

router.beforeEach((to) => {
  if (to.meta.auth && !peekCookie("admin_token")) {
    return { path: "/admin/login" };
  }
});
