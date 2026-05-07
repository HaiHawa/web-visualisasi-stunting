<template>
  <div class="container">
    <!-- HEADER -->
    <div class="header">
      <h2>Hasil Clustering K-Means</h2>

      <div class="header-actions">
        <select v-model="tahun" @change="loadData">
          <option v-for="t in listTahun" :key="t" :value="t">
            {{ t }}
          </option>
        </select>

        <button class="btn-export" @click="exportExcel">Export Excel</button>
      </div>
    </div>

    <!-- TABLE -->
    <div class="table-container">
      <table class="admin-table">
        <thead>
          <tr>
            <th class="text-center">No</th>
            <th class="text-center">Tahun</th>
            <th>Kabupaten/Kota</th>
            <th class="text-center">Hasil K-Means</th>
            <th class="text-center">Tingkat Risiko</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="(item, i) in paginatedData" :key="i">
            <td class="text-center">
              {{ (currentPage - 1) * 10 + i + 1 }}
            </td>

            <td class="text-center">
              {{ item.tahun }}
            </td>

            <td>
              {{ item.nama_kabkota }}
            </td>

            <td class="text-center" :title="getDistanceTitle(item)">
              {{ formatNumber(item.hasil_kmeans) }}
            </td>

            <td class="text-center">
              <span :class="'badge ' + getRiskClass(item.tingkat_risiko)">
                {{ item.tingkat_risiko }}
              </span>
            </td>
          </tr>

          <tr v-if="paginatedData.length === 0">
            <td colspan="5" class="empty">Tidak ada data</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- PAGINATION -->
    <div class="admin-pagination">
      <button @click="prev" :disabled="currentPage === 1">Prev</button>

      <span>{{ currentPage }} / {{ totalPage }}</span>

      <button @click="next" :disabled="currentPage === totalPage">Next</button>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from "vue";
import usePagination from "@/composables/usePagination";
import { exportToExcel } from "@/utils/exportExcel";

const tahun = ref(2024);
const listTahun = [2019, 2020, 2021, 2022, 2023, 2024];

const data = ref([]);
const searchKeyword = ref("");

const formatNumber = (value) => {
  if (value === null || value === undefined || value === "") {
    return "-";
  }

  const number = Number(value);

  if (Number.isNaN(number)) {
    return value;
  }

  return number.toFixed(4);
};

const getDistanceTitle = (item) => {
  return (
    `Cluster: ${item.cluster ?? "-"} | ` +
    `Jarak C1: ${formatNumber(item.jarak_c1)} | ` +
    `Jarak C2: ${formatNumber(item.jarak_c2)} | ` +
    `Jarak C3: ${formatNumber(item.jarak_c3)}`
  );
};

const getRiskClass = (risiko) => {
  return String(risiko || "").toLowerCase();
};

/* FILTER SEARCH GLOBAL */
const filteredData = computed(() => {
  const keyword = searchKeyword.value.toLowerCase();

  if (!keyword) {
    return data.value;
  }

  return data.value.filter((item) => {
    const tahun = String(item.tahun || "").toLowerCase();
    const kabupaten = String(item.nama_kabkota || "").toLowerCase();
    const hasilKmeans = String(item.hasil_kmeans || "").toLowerCase();
    const risiko = String(item.tingkat_risiko || "").toLowerCase();

    return (
      tahun.includes(keyword) ||
      kabupaten.includes(keyword) ||
      hasilKmeans.includes(keyword) ||
      risiko.includes(keyword)
    );
  });
});

/* PAGINATION MENGGUNAKAN HASIL SEARCH */
const { currentPage, paginatedData, totalPage, next, prev } = usePagination(filteredData, 10);

/* MENERIMA KEYWORD DARI NAVBAR */
const handleGlobalSearch = (event) => {
  searchKeyword.value = event.detail;
};

/* BALIK KE PAGE 1 SAAT SEARCH BERUBAH */
watch(searchKeyword, () => {
  currentPage.value = 1;
});

const loadData = async () => {
  try {
    currentPage.value = 1;

    const res = await fetch(`http://127.0.0.1:8000/api/hasil/${tahun.value}`);
    const json = await res.json();

    data.value = json.data || json;
  } catch (err) {
    console.error("Gagal load data:", err);
    data.value = [];
  }
};

const exportExcel = async () => {
  const exportData = filteredData.value.map((item, index) => ({
    No: index + 1,
    Tahun: item.tahun || "",
    "Kabupaten/Kota": item.nama_kabkota || "",
    "Hasil K-Means": formatNumber(item.hasil_kmeans),
    "Jarak C1": formatNumber(item.jarak_c1),
    "Jarak C2": formatNumber(item.jarak_c2),
    "Jarak C3": formatNumber(item.jarak_c3),
    Cluster: item.cluster || "",
    "Tingkat Risiko": item.tingkat_risiko || "",
  }));

  await exportToExcel(exportData, `hasil_kmeans_${tahun.value}.xlsx`, `Hasil ${tahun.value}`);
};

onMounted(() => {
  loadData();
  window.addEventListener("global-search", handleGlobalSearch);
});

onUnmounted(() => {
  window.removeEventListener("global-search", handleGlobalSearch);
});
</script>

<style scoped>
.container {
  background: white;
  padding: 20px;
  border-radius: 12px;
}

/* HEADER */
.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15px;
  color: black;
}

.header-actions {
  display: flex;
  gap: 10px;
  align-items: center;
}

h2 {
  margin: 0;
  font-size: 22px;
}

/* SELECT */
select {
  padding: 8px 10px;
  border-radius: 6px;
  border: 1px solid #ccc;
}

/* BUTTON */
.btn-export {
  padding: 8px 12px;
  border: none;
  border-radius: 6px;
  background: #16a34a;
  color: white;
  cursor: pointer;
  font-weight: 600;
}

.btn-export:hover {
  background: #15803d;
}

/* TABLE WRAPPER */
.table-container {
  background: white;
  padding: 10px 0;
  border-radius: 12px;
  overflow-x: auto;
  color: black;
}

/* BADGE */
.badge {
  padding: 5px 10px;
  border-radius: 6px;
  font-weight: bold;
}

.badge.tinggi {
  background: #ef4444;
  color: white;
}

.badge.sedang {
  background: #facc15;
  color: black;
}

.badge.rendah {
  background: #22c55e;
  color: white;
}

.empty {
  text-align: center;
  padding: 20px;
  color: #666;
}
</style>
