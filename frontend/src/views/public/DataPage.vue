<template>
  <div class="page" v-if="config">
    <div class="table-card">
      <!-- HEADER -->
      <div class="header">
        <h1>{{ config.title }}</h1>

        <div class="header-actions">
          <!-- DROPDOWN TAHUN -->
          <select v-if="showYearFilter" v-model="tahun" @change="handleYearChange">
            <option v-for="t in tahunList" :key="t" :value="t">
              {{ t }}
            </option>
          </select>

          <button class="btn-export" @click="exportExcel">Export Excel</button>
        </div>
      </div>

      <!-- TABLE -->
      <table class="admin-table">
        <thead>
          <tr>
            <th>No</th>
            <th v-for="col in config.columns" :key="col.label">
              {{ col.label }}
            </th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="(item, i) in paginatedData" :key="i">
            <td class="text-center">
              {{ (currentPage - 1) * 10 + i + 1 }}
            </td>

            <td
              v-for="col in config.columns"
              :key="col.label"
              :class="col.align === 'center' ? 'text-center' : ''"
              :title="getColumnTitle(col, item)"
            >
              {{ safeValue(col, item) }}
            </td>
          </tr>

          <tr v-if="paginatedData.length === 0">
            <td :colspan="config.columns.length + 1" class="empty">
              Tidak ada data
            </td>
          </tr>
        </tbody>
      </table>

      <!-- PAGINATION -->
      <div class="admin-pagination">
        <button @click="prev" :disabled="currentPage === 1">Prev</button>
        <span>{{ currentPage }} / {{ totalPage }}</span>
        <button @click="next" :disabled="currentPage === totalPage">Next</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted, computed } from "vue";
import { useRoute } from "vue-router";
import usePagination from "@/composables/usePagination";
import { exportToExcel } from "@/utils/exportExcel";

const route = useRoute();

const allData = ref([]);
const data = ref([]);
const config = ref(null);

const tahun = ref(2024);
const tahunList = [2019, 2020, 2021, 2022, 2023, 2024];

const { currentPage, paginatedData, totalPage, next, prev } = usePagination(data, 10);

/* ================= FORMATTER ================= */
const formatNumber = (value) => {
  if (value === null || value === undefined || value === "" || Number(value) === 0) {
    return "";
  }

  return Number(value).toLocaleString("en-US");
};

const percent = (value) => {
  if (value === null || value === undefined || value === "" || Number(value) === 0) {
    return "";
  }

  return Number(value).toFixed(1);
};

const formatKmeans = (value) => {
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
    `Jarak C1: ${formatKmeans(item.jarak_c1)} | ` +
    `Jarak C2: ${formatKmeans(item.jarak_c2)} | ` +
    `Jarak C3: ${formatKmeans(item.jarak_c3)}`
  );
};

/* ================= CONFIG GLOBAL ================= */
const configs = {
  kabupaten: {
    title: "Data Kabupaten/Kota",
    endpoint: "/kabupaten",
    filename: "data-kabupaten-kota.xlsx",
    sheetName: "Kabupaten Kota",
    useYearFilter: false,
    columns: [
      { label: "Nama", field: "nama_kabkota" },
      { label: "Jumlah Desa", format: (i) => formatNumber(i.jml_desa), align: "center" },
    ],
  },

  stunting: {
    title: "Kasus Stunting Balita Provinsi Jawa Timur",
    endpoint: "/stunting",
    filename: () => `data-stunting-${tahun.value}.xlsx`,
    sheetName: () => `Stunting ${tahun.value}`,
    useYearFilter: true,
    columns: [
      { label: "Tahun", format: (i) => i.tahun?.tahun, align: "center" },
      { label: "Kabupaten/Kota", format: (i) => i.kabupaten?.nama_kabkota },
      { label: "Jumlah Balita Diukur TB", format: (i) => formatNumber(i.jml_balita_diukur), align: "center" },
      { label: "Jumlah Balita Stunting", format: (i) => formatNumber(i.jml_balita_stunting), align: "center" },
      { label: "Persentase (%)", format: (i) => percent(i.persentase), align: "center" },
    ],
  },

  pelayanan: {
    title: "Cakupan Pelayanan Kesehatan Balita",
    endpoint: "/pelayanan",
    filename: () => `data-pelayanan-balita-${tahun.value}.xlsx`,
    sheetName: () => `Pelayanan ${tahun.value}`,
    useYearFilter: true,
    columns: [
      { label: "Tahun", format: (i) => i.tahun?.tahun, align: "center" },
      { label: "Kabupaten/Kota", format: (i) => i.kabupaten?.nama_kabkota },
      { label: "Jumlah Balita", format: (i) => formatNumber(i.jml_balita), align: "center" },
      {
        label: "Jumlah Balita Mendapat Pelayanan",
        format: (i) => formatNumber(i.jml_balita_sehat),
        align: "center",
      },
      { label: "Persentase (%)", format: (i) => percent(i.persentase), align: "center" },
    ],
  },

  asi: {
    title: "Cakupan Pemberian ASI Eksklusif Pada Bayi < 6 Bulan",
    endpoint: "/asi",
    filename: () => `data-asi-eksklusif-${tahun.value}.xlsx`,
    sheetName: () => `ASI Eksklusif ${tahun.value}`,
    useYearFilter: true,
    columns: [
      { label: "Tahun", format: (i) => i.tahun?.tahun, align: "center" },
      { label: "Kabupaten/Kota", format: (i) => i.kabupaten?.nama_kabkota },
      { label: "Jumlah Bayi", format: (i) => formatNumber(i.jml_bayi), align: "center" },
      { label: "Jumlah Bayi Diberi ASI Eksklusif", format: (i) => formatNumber(i.jml_diberi_asi), align: "center" },
      { label: "Persentase (%)", format: (i) => percent(i.persentase), align: "center" },
    ],
  },

  uci: {
    title: "Desa UCI (Universal Child Immunization)",
    endpoint: "/uci",
    filename: () => `data-desa-uci-${tahun.value}.xlsx`,
    sheetName: () => `Desa UCI ${tahun.value}`,
    useYearFilter: true,
    columns: [
      { label: "Tahun", format: (i) => i.tahun?.tahun, align: "center" },
      { label: "Kabupaten/Kota", format: (i) => i.kabupaten?.nama_kabkota },
      { label: "Jumlah Desa", format: (i) => formatNumber(i.kabupaten?.jml_desa || i.jml_desa), align: "center" },
      { label: "Jumlah Desa UCI", format: (i) => formatNumber(i.jml_desa_uci), align: "center" },
      { label: "Persentase (%)", format: (i) => percent(i.persentase), align: "center" },
    ],
  },

  sanitasi: {
    title: "Cakupan Jumlah KK Mendapat Akses Fasilitas Sanitasi Layak",
    endpoint: "/sanitasi",
    filename: () => `data-sanitasi-${tahun.value}.xlsx`,
    sheetName: () => `Sanitasi ${tahun.value}`,
    useYearFilter: true,
    columns: [
      { label: "Tahun", format: (i) => i.tahun?.tahun, align: "center" },
      { label: "Kabupaten/Kota", format: (i) => i.kabupaten?.nama_kabkota },
      { label: "Jumlah KK", format: (i) => formatNumber(i.jml_kk), align: "center" },
      { label: "Jumlah KK Akses Sanitasi Layak", format: (i) => formatNumber(i.jml_akses_jamban), align: "center" },
      { label: "Persentase (%)", format: (i) => percent(i.persentase), align: "center" },
    ],
  },

  kmeans: {
    title: "Hasil Clustering K-Means",
    endpoint: (tahun) => `/hasil/${tahun}`,
    filename: () => `hasil-kmeans-${tahun.value}.xlsx`,
    sheetName: () => `KMeans ${tahun.value}`,
    useYearFilter: true,
    columns: [
      { label: "Tahun", field: "tahun", align: "center" },
      { label: "Kabupaten/Kota", field: "nama_kabkota" },

      /*
        INI YANG DIPERBAIKI:
        sebelumnya:
        { label: "Cluster", field: "cluster" }

        sekarang:
        tampilkan hasil_kmeans, bukan cluster.
      */
      {
        label: "Hasil K-Means",
        format: (i) => formatKmeans(i.hasil_kmeans),
        title: (i) => getDistanceTitle(i),
        align: "center",
      },

      { label: "Tingkat Risiko", field: "tingkat_risiko", align: "center" },
    ],
  },
};

/* ================= COMPUTED ================= */
const showYearFilter = computed(() => {
  return config.value?.useYearFilter === true;
});

/* ================= SAFE VALUE TABLE ================= */
const safeValue = (col, item) => {
  try {
    if (col.format) return col.format(item) ?? "";
    return item[col.field] ?? "";
  } catch {
    return "";
  }
};

const getColumnTitle = (col, item) => {
  try {
    if (col.title) return col.title(item) ?? "";
    return "";
  } catch {
    return "";
  }
};

/* ================= FILTER DATA BERDASARKAN TAHUN ================= */
const getItemYear = (item) => {
  return Number(item.tahun?.tahun || item.tahun || 0);
};

const applyYearFilter = () => {
  currentPage.value = 1;

  if (!showYearFilter.value) {
    data.value = allData.value;
    return;
  }

  data.value = allData.value.filter((item) => getItemYear(item) === Number(tahun.value));
};

const handleYearChange = async () => {
  if (route.params.type === "kmeans") {
    await loadData();
    return;
  }

  applyYearFilter();
};

/* ================= LOAD DATA ================= */
const loadData = async () => {
  const type = route.params.type;
  config.value = configs[type];

  currentPage.value = 1;
  allData.value = [];
  data.value = [];

  if (!config.value) {
    return;
  }

  try {
    let url = "";

    if (type === "kmeans") {
      url = `http://127.0.0.1:8000/api${config.value.endpoint(tahun.value)}`;
    } else {
      url = `http://127.0.0.1:8000/api${config.value.endpoint}`;
    }

    const res = await fetch(url);
    const json = await res.json();

    allData.value = json.data ?? json;

    if (type === "kmeans") {
      data.value = allData.value;
    } else {
      applyYearFilter();
    }
  } catch (error) {
    console.error("API ERROR:", error);
    allData.value = [];
    data.value = [];
  }
};

/* ================= EXPORT EXCEL ================= */
const exportExcel = async () => {
  if (!config.value) return;

  const exportData = data.value.map((item, index) => {
    const row = {
      No: index + 1,
    };

    config.value.columns.forEach((col) => {
      row[col.label] = safeValue(col, item);
    });

    /*
      Khusus export K-Means:
      tetap ikutkan cluster dan jarak detail,
      walaupun yang tampil di tabel hanya Hasil K-Means.
    */
    if (route.params.type === "kmeans") {
      row["Cluster"] = item.cluster ?? "";
      row["Jarak C1"] = formatKmeans(item.jarak_c1);
      row["Jarak C2"] = formatKmeans(item.jarak_c2);
      row["Jarak C3"] = formatKmeans(item.jarak_c3);
    }

    return row;
  });

  const filename =
    typeof config.value.filename === "function" ? config.value.filename() : config.value.filename;

  const sheetName =
    typeof config.value.sheetName === "function"
      ? config.value.sheetName()
      : config.value.sheetName;

  await exportToExcel(exportData, filename || "data.xlsx", sheetName || "Data");
};

watch(
  () => route.params.type,
  () => {
    tahun.value = 2024;
    loadData();
  },
);

onMounted(loadData);
</script>

<style scoped>
.page {
  padding: 40px;
  background: #f3f4f6;
  min-height: 100vh;
}

.table-card {
  background: white;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
}

.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 18px;
}

.header h1 {
  font-size: 22px;
  font-weight: 600;
  margin: 0;
  color: #111827;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

.header select {
  padding: 8px 10px;
  border-radius: 6px;
  border: 1px solid #ccc;
  background: white;
  color: #111827;
  outline: none;
}

.header select:focus {
  border-color: #2563eb;
}

.btn-export {
  background: #16a34a;
  color: white;
  border: none;
  padding: 9px 16px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
}

.btn-export:hover {
  background: #15803d;
}

.empty {
  text-align: center;
  padding: 20px;
  color: #6b7280;
}

@media (max-width: 768px) {
  .page {
    padding: 20px;
  }

  .header {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }

  .header-actions {
    width: 100%;
    flex-wrap: wrap;
  }
}
</style>