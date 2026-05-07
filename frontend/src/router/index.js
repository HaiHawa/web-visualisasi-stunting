import { createRouter, createWebHistory } from "vue-router";

// Layout
import PublicLayout from "@/layouts/PublicLayout.vue";
import AdminLayout from "@/layouts/AdminLayout.vue";

// Public Views
import LandingPage from "@/views/public/LandingPage.vue";
import Faskes from "@/views/public/Faskes.vue";
import Pemetaan from "@/views/public/Pemetaan.vue";
import GrafikPerbandingan from "@/views/public/GrafikPerbandingan.vue";
import GrafikPersentase from "@/views/public/GrafikPersentase.vue";
import GrafikTrenKabKota from "@/views/public/GrafikTrenKabKota.vue";

// Admin Views
import Login from "@/views/admin/Login.vue";
import Dashboard from "@/views/admin/Dashboard.vue";
import DataTahun from "@/views/admin/DataTahun.vue";
import DataKabupaten from "@/views/admin/DataKabupaten.vue";
import DataStunting from "@/views/admin/DataStunting.vue";
import DataPelayanan from "@/views/admin/DataPelayanan.vue";
import DataUci from "@/views/admin/DataUci.vue";
import DataAsi from "@/views/admin/DataAsi.vue";
import DataSanitasi from "@/views/admin/DataSanitasi.vue";
import HasilRisiko from "@/views/admin/HasilRisiko.vue";
import GrafikAdmin from "@/views/admin/Grafik.vue";
import InformasiStunting from "@/views/admin/InformasiStunting.vue";

const routes = [
  // ================= PUBLIC =================
  {
    path: "/",
    component: PublicLayout,
    children: [
      {
        path: "",
        name: "landing-page",
        component: LandingPage,
      },
      {
        path: "faskes",
        name: "faskes",
        component: Faskes,
      },
      {
        path: "pemetaan",
        name: "pemetaan",
        component: Pemetaan,
      },
      {
        path: "data/:type",
        name: "data-page",
        component: () => import("@/views/public/DataPage.vue"),
      },
      {
        path: "grafik/perbandingan",
        name: "grafik-perbandingan",
        component: GrafikPerbandingan,
      },
      {
        path: "grafik/tren-kabkota",
        name: "grafik-tren-kabkota",
        component: GrafikTrenKabKota,
      },
      {
        path: "grafik/stunting",
        component: GrafikPersentase,
        props: {
          endpoint: "stunting",
          title: "Grafik Persentase Stunting",
        },
      },
      {
        path: "grafik/pelayanan",
        component: GrafikPersentase,
        props: {
          endpoint: "pelayanan",
          title: "Grafik Pelayanan Kesehatan",
        },
      },
      {
        path: "grafik/sanitasi",
        component: GrafikPersentase,
        props: {
          endpoint: "sanitasi",
          title: "Grafik Sanitasi Layak",
        },
      },
      {
        path: "grafik/uci",
        component: GrafikPersentase,
        props: {
          endpoint: "uci",
          title: "Grafik Desa UCI",
        },
      },
      {
        path: "grafik/asi",
        component: GrafikPersentase,
        props: {
          endpoint: "asi",
          title: "Grafik Cakupan ASI",
        },
      },
      {
        path: "grafik/konsisten-tinggi",
        component: GrafikPersentase,
        props: {
          endpoint: "konsisten-tinggi",
        },
      },
    ],
  },

  // ================= LOGIN =================
  {
    path: "/admin/register",
    component: () => import("@/views/admin/Register.vue"),
  },
  {
    path: "/admin/login",
    name: "admin-login",
    component: Login,
  },

  // ================= ADMIN =================
  {
    path: "/admin",
    component: AdminLayout,
    children: [
      {
        path: "dashboard",
        name: "dashboard",
        component: () => import("@/views/admin/Dashboard.vue"),
      },
      { path: "tahun", name: "tahun", component: () => import("@/views/admin/DataTahun.vue") },
      {
        path: "kabupaten",
        name: "kabupaten",
        component: () => import("@/views/admin/DataKabupaten.vue"),
      },
      {
        path: "pelayanan",
        name: "pelayanan",
        component: () => import("@/views/admin/DataPelayanan.vue"),
      },
      { path: "asi", name: "asi", component: () => import("@/views/admin/DataAsi.vue") },
      {
        path: "stunting",
        name: "stunting",
        component: () => import("@/views/admin/DataStunting.vue"),
      },
      { path: "uci", name: "uci", component: () => import("@/views/admin/DataUci.vue") },
      {
        path: "sanitasi",
        name: "sanitasi",
        component: () => import("@/views/admin/DataSanitasi.vue"),
      },
      { path: "grafik", name: "grafik", component: () => import("@/views/admin/Grafik.vue") },
      {
        path: "hasil-risiko",
        name: "hasil-risiko",
        component: () => import("@/views/admin/HasilRisiko.vue"),
      },
      {
        path: "informasi-stunting",
        name: "informasi-stunting",
        component: () => import("@/views/admin/InformasiStunting.vue"),
      },
      {
        path: "informasi-faskes",
        name: "informasi-faskes",
        component: () => import("@/views/admin/InformasiFaskes.vue"),
      },
    ],
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,

  async scrollBehavior(to) {
    if (to.hash) {
      // tunggu DOM + render Vue selesai
      await new Promise((resolve) => setTimeout(resolve, 300));

      const el = document.querySelector(to.hash);

      if (el) {
        const navbar = document.querySelector("header"); // atau .navbar kamu
        const offset = navbar ? navbar.offsetHeight : 90;

        const y = el.getBoundingClientRect().top + window.scrollY - offset - 20; // kasih jarak dikit biar ga mepet

        return {
          top: y,
          behavior: "smooth",
        };
      }
    }

    return { top: 0 };
  },
});

router.beforeEach((to) => {
  const token = localStorage.getItem("token");

  const publicPages = ["/admin/login", "/admin/register"];
  const isAdminRoute = to.path.startsWith("/admin");

  if (isAdminRoute && !publicPages.includes(to.path)) {
    if (!token) {
      return "/admin/login";
    }
  }

  return true;
});

export default router;
