<template>
  <header class="navbar">
    <!-- TOP -->
    <div class="top-bar">
      <!-- LEFT (SEARCH) -->
      <div class="search-box">
        <input v-model="keyword" type="text" placeholder="Search..." />
      </div>

      <!-- RIGHT (USER) -->
      <div class="user-card">
        <div class="avatar-wrapper">
          <div class="avatar">
            {{ userInitial }}
          </div>
          <span class="status-dot"></span>
        </div>

        <div class="user-info">
          <span class="username">{{ user }}</span>
        </div>
      </div>
    </div>

    <!-- BOTTOM (BREADCRUMB) -->
    <div class="bottom-bar">
      Halaman / <span>{{ pageName }}</span>
    </div>
  </header>
</template>

<script setup>
import { ref, computed, onMounted, watch } from "vue";
import { useRoute } from "vue-router";

const route = useRoute();

const user = ref("Admin");
const keyword = ref("");

onMounted(() => {
  try {
    const data = JSON.parse(localStorage.getItem("user"));

    if (data?.name) {
      user.value = data.name;
    }
  } catch (error) {
    console.error("Gagal membaca data user:", error);
  }
});

const userInitial = computed(() => {
  return user.value.charAt(0).toUpperCase();
});

const pageName = computed(() => {
  const path = route.path;

  if (path.includes("/admin/dashboard")) return "Dashboard";
  if (path.includes("/admin/grafik")) return "Grafik";
  if (path.includes("/admin/tahun")) return "Tahun";
  if (path.includes("/admin/kabupaten")) return "Kabupaten/Kota";
  if (path.includes("/admin/pelayanan")) return "Pelayanan Balita";
  if (path.includes("/admin/asi")) return "ASI Eksklusif";
  if (path.includes("/admin/stunting")) return "Stunting";
  if (path.includes("/admin/uci")) return "Desa UCI";
  if (path.includes("/admin/sanitasi")) return "Sanitasi";
  if (path.includes("/admin/hasil-risiko")) return "Hasil K-Means";
  if (path.includes("/admin/informasi-stunting")) return "Informasi Stunting";
  if (path.includes("/admin/informasi-faskes")) return "Informasi Faskes";

  return route.name || "Dashboard";
});

watch(keyword, (val) => {
  window.dispatchEvent(
    new CustomEvent("global-search", {
      detail: val,
    }),
  );
});
</script>

<style scoped>
.navbar {
  background: white;
  border-bottom: 1px solid #e5e7eb;
}

/* TOP */
.top-bar {
  height: 70px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 30px;
}

/* SEARCH */
.search-box {
  width: 300px;
}

.search-box input {
  width: 100%;
  padding: 10px 15px;
  border-radius: 999px;
  border: 1px solid #e5e7eb;
  background: #f9fafb;
  outline: none;
  transition: 0.2s;
  font-size: 14px;
  color: #111827;
}

.search-box input:focus {
  border-color: #2563eb;
  background: white;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

/* USER PROFILE */
.user-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 7px 12px 7px 8px;
  border-radius: 90px;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
  transition: 0.2s ease;
}


.avatar-wrapper {
  position: relative;
}

.avatar {
  width: 42px;
  height: 42px;
  background: linear-gradient(135deg, #2563eb, #1e40af);
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 16px;
  letter-spacing: 0.3px;
  box-shadow:
    0 8px 18px rgba(37, 99, 235, 0.28),
    inset 0 1px 0 rgba(255, 255, 255, 0.25);
}

.status-dot {
  position: absolute;
  right: 0;
  bottom: 1px;
  width: 11px;
  height: 11px;
  background: #22c55e;
  border: 2px solid white;
  border-radius: 50%;
  box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.15);
}

.user-info {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.username {
  color: #111827;
  font-weight: 700;
  font-size: 14px;
}

.user-info small {
  color: #6b7280;
  font-size: 11px;
  font-weight: 500;
}

/* BREADCRUMB */
.bottom-bar {
  padding: 10px 30px;
  font-size: 14px;
  color: #6b7280;
  background: #f9fafb;
}

.bottom-bar span {
  color: #111827;
  font-weight: 600;
}

/* RESPONSIVE */
@media (max-width: 768px) {
  .top-bar {
    padding: 0 18px;
    gap: 12px;
  }

  .search-box {
    width: 100%;
    max-width: 260px;
  }

  .user-info {
    display: none;
  }

  .user-card {
    padding: 6px;
  }
}
</style>
