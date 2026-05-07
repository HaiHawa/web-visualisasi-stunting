<template>
  <aside :class="['sidebar', { collapse }]">
    <!-- HEADER -->
    <div class="brand">
      <h2 v-if="!collapse">Web Admin</h2>
      <button class="toggle" @click="toggleCollapse">☰</button>
    </div>

    <!-- MENU -->
    <div ref="menuWrapper" class="menu-wrapper" @scroll="saveSidebarScroll">
      <nav class="menu">
        <!-- DASHBOARD -->
        <router-link to="/admin/dashboard">
          <LayoutDashboard size="18" />
          <span v-if="!collapse">Dashboard</span>
        </router-link>

        <!-- GRAFIK -->
        <router-link to="/admin/grafik">
          <BarChart3 size="18" />
          <span v-if="!collapse">Grafik</span>
        </router-link>

        <!-- DATA MASTER -->
        <p v-if="!collapse" class="menu-title">Data Master</p>

        <router-link to="/admin/tahun">
          <Calendar size="18" />
          <span v-if="!collapse">Tahun</span>
        </router-link>

        <router-link to="/admin/kabupaten">
          <MapPin size="18" />
          <span v-if="!collapse">Kabupaten/Kota</span>
        </router-link>

        <!-- DATA KRITERIA -->
        <p v-if="!collapse" class="menu-title">Data Kriteria</p>

        <router-link to="/admin/pelayanan">
          <Hospital size="18" />
          <span v-if="!collapse">Pelayanan Balita</span>
        </router-link>

        <router-link to="/admin/asi">
          <Baby size="18" />
          <span v-if="!collapse">ASI Eksklusif</span>
        </router-link>

        <router-link to="/admin/stunting">
          <Users size="18" />
          <span v-if="!collapse">Kasus Stunting</span>
        </router-link>

        <router-link to="/admin/uci">
          <Syringe size="18" />
          <span v-if="!collapse">Desa UCI</span>
        </router-link>

        <router-link to="/admin/sanitasi">
          <Droplets size="18" />
          <span v-if="!collapse">Sanitasi Layak</span>
        </router-link>

        <!-- HASIL -->
        <p v-if="!collapse" class="menu-title">Hasil</p>

        <router-link to="/admin/hasil-risiko">
          <LineChart size="18" />
          <span v-if="!collapse">Hasil K-Means</span>
        </router-link>

        <!-- INFORMASI -->
        <p v-if="!collapse" class="menu-title">Informasi</p>

        <router-link to="/admin/informasi-stunting">
          <FileText size="18" />
          <span v-if="!collapse">Informasi Stunting</span>
        </router-link>

        <router-link to="/admin/informasi-faskes">
          <Hospital size="18" />
          <span v-if="!collapse">Informasi Faskes</span>
        </router-link>

        <!-- LOGOUT -->
        <div class="logout-wrapper">
          <a href="#" @click.prevent="logout">
            <LogOut size="18" />
            <span v-if="!collapse">Keluar</span>
          </a>
        </div>
      </nav>
    </div>
  </aside>
</template>

<script setup>
import { ref, onMounted, nextTick, watch } from "vue";
import { useRouter, useRoute } from "vue-router";
import useAlert from "@/composables/useAlert";

import {
  LayoutDashboard,
  BarChart3,
  Calendar,
  MapPin,
  Baby,
  Syringe,
  Droplets,
  LineChart,
  FileText,
  LogOut,
  Hospital,
  Users,
} from "lucide-vue-next";

const router = useRouter();
const route = useRoute();

const { confirm } = useAlert();

const collapse = ref(false);
const menuWrapper = ref(null);

const SIDEBAR_SCROLL_KEY = "admin-sidebar-scroll";
const SIDEBAR_COLLAPSE_KEY = "admin-sidebar-collapse";

const saveSidebarScroll = () => {
  if (!menuWrapper.value) return;

  sessionStorage.setItem(
    SIDEBAR_SCROLL_KEY,
    String(menuWrapper.value.scrollTop),
  );
};

const restoreSidebarScroll = async () => {
  await nextTick();

  const savedScroll = Number(sessionStorage.getItem(SIDEBAR_SCROLL_KEY) || 0);

  if (menuWrapper.value) {
    menuWrapper.value.scrollTop = savedScroll;
  }
};

const toggleCollapse = () => {
  collapse.value = !collapse.value;

  localStorage.setItem(SIDEBAR_COLLAPSE_KEY, collapse.value ? "true" : "false");

  restoreSidebarScroll();
};

const logout = () => {
  confirm("Yakin ingin keluar?", () => {
    localStorage.removeItem("token");
    localStorage.removeItem("user");
    sessionStorage.removeItem(SIDEBAR_SCROLL_KEY);

    router.push("/admin/login");
  });
};

onMounted(() => {
  collapse.value = localStorage.getItem(SIDEBAR_COLLAPSE_KEY) === "true";
  restoreSidebarScroll();
});

watch(
  () => route.fullPath,
  () => {
    restoreSidebarScroll();
  },
);
</script>

<style scoped>
/* SIDEBAR */
.sidebar {
  width: 250px;
  height: 100vh;
  background: #ffffff;
  border-right: 1px solid #e5e7eb;

  display: flex;
  flex-direction: column;
  transition: 0.3s;
}

/* COLLAPSE */
.sidebar.collapse {
  width: 80px;
}

/* HEADER / NAMA ADMIN BIASA */
.brand {
  display: flex;
  align-items: center;
  justify-content: space-between;

  padding: 16px 18px;
  border-bottom: 1px solid #e5e7eb;

  background: #ffffff;
  position: sticky;
  top: 0;
  z-index: 10;
}

.brand h2 {
  color: #374151;
  font-size: 15px;
  font-weight: 400;
  margin: 0;
}

/* BUTTON TOGGLE */
.toggle {
  border: none;
  background: transparent;
  cursor: pointer;

  font-size: 18px;
  color: #374151;

  padding: 0;
  line-height: 1;
}

/* MENU WRAPPER */
.menu-wrapper {
  flex: 1;
  overflow-y: auto;
  padding: 15px;
  scroll-behavior: auto;
}

/* MENU */
.menu {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-height: 100%;
}

/* MENU ITEM */
.menu a {
  display: flex;
  align-items: center;
  gap: 12px;

  padding: 10px 12px;
  border-radius: 8px;
  text-decoration: none;
  color: #374151;

  transition: 0.2s;
}

/* HOVER */
.menu a:hover {
  background: #f3f4f6;
}

/* ACTIVE */
.menu a.router-link-active {
  background: #2563eb;
  color: white;
}

/* ICON ACTIVE */
.menu a.router-link-active svg {
  color: white;
}

/* TITLE */
.menu-title {
  margin: 15px 0 5px;
  font-size: 12px;
  font-weight: bold;
  color: #9ca3af;
}

/* SCROLLBAR */
.menu-wrapper::-webkit-scrollbar {
  width: 6px;
}

.menu-wrapper::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 10px;
}

/* COLLAPSE MODE */
.sidebar.collapse .menu span {
  display: none;
}

.sidebar.collapse .menu-title {
  display: none;
}

.sidebar.collapse .brand {
  justify-content: center;
}

.sidebar.collapse .brand h2 {
  display: none;
}

/* LOGOUT WRAPPER */
.logout-wrapper {
  margin-top: auto;
  padding: 1px;
  border-top: 1px solid #e5e7eb;
}

/* LOGOUT ITEM */
.logout-wrapper a {
  display: flex;
  align-items: center;
  gap: 12px;

  padding: 10px;
  border-radius: 8px;

  text-decoration: none;
  color: #ef4444;

  transition: 0.2s;
}

/* HOVER */
.logout-wrapper a:hover {
  background: #fee2e2;
}

/* ICON ikut warna */
.logout-wrapper a svg {
  color: #ef4444;
}

/* COLLAPSE */
.sidebar.collapse .logout-wrapper span {
  display: none;
}
</style>