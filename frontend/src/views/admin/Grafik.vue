<template>
  <div class="grafik-wrapper">
    <h2>Dashboard Grafik</h2>

    <!-- TAB -->
    <div class="grafik-tabs">
      <button
        v-for="item in menus"
        :key="item.value"
        :class="{ active: selected === item.value }"
        @click="selected = item.value"
      >
        {{ item.label }}
      </button>
    </div>

    <!-- CONTENT -->
    <div class="grafik-content">
      <GrafikPerbandingan v-if="selected === 'perbandingan'" />

      <GrafikTrenKabKota v-else-if="selected === 'tren-kabkota'" mode="admin" />

      <GrafikPersentase v-else :endpoint="selected" mode="admin" />
    </div>
  </div>
</template>

<script setup>
import { ref } from "vue";
import GrafikPerbandingan from "@/views/public/GrafikPerbandingan.vue";
import GrafikPersentase from "@/views/public/GrafikPersentase.vue";
import GrafikTrenKabKota from "@/views/public/GrafikTrenKabKota.vue";

const selected = ref("perbandingan");

const menus = [
  { label: "Perbandingan", value: "perbandingan" },
  { label: "Tren Kab/Kota", value: "tren-kabkota" },
  { label: "Pelayanan", value: "pelayanan" },
  { label: "Sanitasi", value: "sanitasi" },
  { label: "Desa UCI", value: "uci" },
  { label: "ASI", value: "asi" },
  { label: "Stunting", value: "stunting" },
  { label: "Konsisten Tinggi", value: "konsisten-tinggi" },
];
</script>

<style scoped>
h2 {
  font-size: 22px;
  font-weight: bold;
  margin-bottom: 20px;
}

.grafik-wrapper {
  padding: 0;
  color: black;
}

.grafik-tabs {
  display: flex;
  gap: 10px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}

.grafik-tabs button {
  padding: 8px 20px;
  border: none;
  background: #e5e7eb;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  transition: 0.2s;
}

.grafik-tabs button:hover {
  background: #d1d5db;
}

.grafik-tabs button.active {
  background: #2563eb;
  color: white;
}

.grafik-content {
  width: 100%;
}
</style>
