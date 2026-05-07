<template>
  <nav class="navbar">
    <div class="logo">
      <img :src="logo" alt="Logo Stunting" />
      <span>Stunting</span>
    </div>

    <div class="nav-links">
      <RouterLink to="/" custom v-slot="{ navigate, href }">
        <a :href="href" @click="navigate" :class="{ active: isBerandaActive }"> Beranda </a>
      </RouterLink>

      <RouterLink to="/#tentang" custom v-slot="{ navigate, href }">
        <a :href="href" @click="navigate" :class="{ active: isTentangActive }"> Tentang </a>
      </RouterLink>

      <RouterLink to="/pemetaan" custom v-slot="{ navigate, href, isActive }">
        <a :href="href" @click="navigate" :class="{ active: isActive }"> Pemetaan </a>
      </RouterLink>

      <RouterLink to="/faskes" custom v-slot="{ navigate, href, isActive }">
        <a :href="href" @click="navigate" :class="{ active: isActive }"> Faskes </a>
      </RouterLink>

      <!-- DROPDOWN GRAFIK -->
      <div class="dropdown dropdown-grafik" :class="{ open: isOpen }">
        <div class="dropdown-label" :class="{ active: isGrafikActive }" @click="toggleDropdown">
          <span>Grafik</span>
          <span class="chevron"></span>
        </div>

        <div class="dropdown-menu">
          <RouterLink
            v-for="item in grafikMenus"
            :key="item.to"
            :to="item.to"
            class="dropdown-item"
            :class="{ active: isActive(item.to) }"
          >
            {{ item.label }}
          </RouterLink>
        </div>
      </div>

      <!-- DROPDOWN INFORMASI DATA -->
      <div class="dropdown dropdown-data" :class="{ open: isDataOpen }">
        <div class="dropdown-label" :class="{ active: isDataActive }" @click="toggleDataDropdown">
          <span>Informasi Data</span>
          <span class="chevron"></span>
        </div>

        <div class="dropdown-menu">
          <RouterLink
            v-for="item in dataMenus"
            :key="item.to"
            :to="item.to"
            class="dropdown-item"
            :class="{ active: isActive(item.to) }"
          >
            {{ item.label }}
          </RouterLink>
        </div>
      </div>
    </div>
  </nav>
</template>

<script>
import logo from "@/assets/logo.png";

export default {
  name: "PublicNavbar",

  data() {
    return {
      logo,
      isOpen: false,
      isDataOpen: false,

      grafikMenus: [
        { label: "Perbandingan Stunting", to: "/grafik/perbandingan" },
        { label: "Tren Kab/Kota", to: "/grafik/tren-kabkota" },
        { label: "Pelayanan Balita", to: "/grafik/pelayanan" },
        { label: "Sanitasi Layak", to: "/grafik/sanitasi" },
        { label: "Desa UCI", to: "/grafik/uci" },
        { label: "ASI Eksklusif", to: "/grafik/asi" },
        { label: "Kasus Stunting", to: "/grafik/stunting" },
        { label: "Wilayah Risiko Tinggi", to: "/grafik/konsisten-tinggi" },
      ],        

      dataMenus: [
        { label: "Kabupaten / Kota", to: "/data/kabupaten" },
        { label: "Kasus Stunting", to: "/data/stunting" },
        { label: "Pelayanan Balita", to: "/data/pelayanan" },
        { label: "Desa UCI", to: "/data/uci" },
        { label: "ASI Eksklusif", to: "/data/asi" },
        { label: "Sanitasi Layak", to: "/data/sanitasi" },
        { label: "Hasil K-Means", to: "/data/kmeans" },
      ],
    };
  },

  methods: {
    toggleDropdown() {
      this.isOpen = !this.isOpen;

      if (this.isOpen) {
        this.isDataOpen = false;
      }
    },

    toggleDataDropdown() {
      this.isDataOpen = !this.isDataOpen;

      if (this.isDataOpen) {
        this.isOpen = false;
      }
    },

    isActive(path) {
      return this.$route.path === path;
    },
  },

  watch: {
    $route() {
      this.isOpen = false;
      this.isDataOpen = false;
    },
  },

  computed: {
    isBerandaActive() {
      return this.$route.path === "/" && !this.$route.hash;
    },

    isTentangActive() {
      return this.$route.path === "/" && this.$route.hash === "#tentang";
    },

    isGrafikActive() {
      return this.$route.path.startsWith("/grafik");
    },

    isDataActive() {
      return this.$route.path.startsWith("/data");
    },
  },
};
</script>

<style scoped>
.navbar {
  background: #043873;
  color: white;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 40px;
  min-height: 70px;
  position: sticky;
  top: 0;
  z-index: 1000;
}

.logo {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 22px;
  font-weight: bold;
}

.logo img {
  width: 42px;
  height: 42px;
  object-fit: contain;
}

.nav-links {
  display: flex;
  gap: 25px;
  flex-wrap: wrap;
  align-items: center;
}

/* ===== NAVBAR LINK ===== */
.nav-links > a {
  color: white;
  text-decoration: none;
  font-size: 16px;
  padding-bottom: 5px;
  border-bottom: 3px solid transparent;
}

.nav-links > a.active {
  font-weight: bold;
  border-bottom: 3px solid white;
}

.nav-links > a:hover {
  opacity: 0.9;
}

/* ===== DROPDOWN WRAPPER ===== */
.dropdown {
  position: relative;
  display: inline-flex;
}

/* ===== DROPDOWN LABEL ===== */
.dropdown-label {
  display: flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
  font-size: 16px;
  color: white;
  padding-bottom: 5px;
  border-bottom: 3px solid transparent;
}

.dropdown-label.active {
  font-weight: bold;
  border-bottom: 3px solid white;
}

.dropdown-label:hover {
  opacity: 0.9;
}

/* ===== CHEVRON ===== */
.chevron {
  position: relative;
  width: 10px;
  height: 10px;
}

.chevron::before,
.chevron::after {
  content: "";
  position: absolute;
  width: 6px;
  height: 2px;
  background: white;
}

.chevron::before {
  transform: rotate(45deg);
  left: 0;
  top: 4px;
}

.chevron::after {
  transform: rotate(-45deg);
  right: 0;
  top: 4px;
}

.dropdown.open .chevron::before {
  transform: rotate(-45deg);
  top: 2px;
}

.dropdown.open .chevron::after {
  transform: rotate(45deg);
  top: 2px;
}

/* ===== DROPDOWN MENU ===== */
.dropdown-menu {
  position: absolute;
  top: calc(100% + 10px);
  transform: translateY(-5px);
  width: 260px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 10px 0;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transition: all 0.2s ease;
  z-index: 9999;
}

/* Dropdown Grafik */
.dropdown-grafik .dropdown-menu {
  right: -80px;
}

/* Dropdown Informasi Data */
.dropdown-data .dropdown-menu {
  right: 0;
}

/* SHOW */
.dropdown.open .dropdown-menu {
  opacity: 1;
  transform: translateY(0);
  visibility: visible;
  pointer-events: auto;
}

/* ===== DROPDOWN ITEM ===== */
:deep(.dropdown-item) {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 18px;
  font-size: 15px;
  color: #111827 !important;
  text-decoration: none !important;
  transition: all 0.2s ease;
}

/* HOVER */
:deep(.dropdown-item:hover) {
  background: #f9fafb;
  color: #074082 !important;
}

/* ACTIVE ITEM */
:deep(.dropdown-item.active) {
  color: #043873 !important;
  font-weight: 700;
  background: #eff6ff;
}

/* ACTIVE ITEM HOVER */
:deep(.dropdown-item.active:hover) {
  background: #dbeafe;
  color: #043873 !important;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 900px) {
  .navbar {
    flex-direction: column;
    gap: 14px;
    align-items: flex-start;
  }

  .nav-links {
    justify-content: flex-start;
  }

  .dropdown-menu {
    right: auto;
    left: 0;
  }

  .dropdown-grafik .dropdown-menu,
  .dropdown-data .dropdown-menu {
    right: auto;
    left: 0;
  }
}
</style>
