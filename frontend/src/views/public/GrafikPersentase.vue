<template>
  <div class="grafik-page">
    <div class="grafik-card">
      <div class="grafik-header">
        <div>
          <h2 class="grafik-title" :class="{ 'admin-title': mode === 'admin' }">
            {{ title }}
          </h2>
          <p class="grafik-subtitle">{{ subtitle }}</p>
        </div>

        <!-- FILTER TAHUN UNTUK GRAFIK PERSENTASE -->
        <div v-if="endpoint !== 'konsisten-tinggi'" class="filter-tahun">
          <label for="tahun">Tahun</label>
          <select id="tahun" v-model="selectedYear" @change="updateChartByYear">
            <option v-for="tahun in tahunList" :key="tahun" :value="tahun">
              {{ tahun }}
            </option>
          </select>
        </div>
      </div>

      <div v-if="loading" class="loading">Memuat data grafik...</div>

      <div v-else-if="chartData.labels.length > 0" class="chart-container">
        <div class="chart-scroll">
          <Bar :key="chartKey" :data="chartData" :options="chartOptions" />
        </div>
      </div>

      <div v-else class="empty-data">Data grafik belum tersedia.</div>

      <div v-if="description" class="chart-note">
        <p class="chart-note-title">
          {{ description.title }}
        </p>

        <p class="chart-note-text">
          {{ description.text }}
        </p>

        <ul v-if="description.formulas.length" class="chart-note-list">
          <li v-for="(formula, index) in description.formulas" :key="index">
            <strong>{{ formula.label }}</strong>
            {{ formula.value }}
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>

<script>
import {
  Chart as ChartJS,
  BarElement,
  CategoryScale,
  LinearScale,
  Tooltip,
  Legend,
} from "chart.js";

import { Bar } from "vue-chartjs";

ChartJS.register(BarElement, CategoryScale, LinearScale, Tooltip, Legend);

export default {
  name: "GrafikPersentase",

  props: {
    endpoint: {
      type: String,
      required: true,
    },
    mode: {
      type: String,
      default: "public",
    },
  },

  components: {
    Bar,
  },

  computed: {
    title() {
      const map = {
        perbandingan: "Grafik Perbandingan Stunting",
        stunting: "Data Persentase Stunting",
        pelayanan: "Data Persentase Pelayanan Kesehatan Provinsi Jawa Timur",
        sanitasi: "Data Persentase Jumlah KK Terhadap Fasilitas Sanitasi Layak",
        uci: "Data Persentase Cakupan Desa UCI (Universal Child Immunization)",
        asi: "Data Persentase Cakupan Bayi (0-6 Bulan) Mendapat ASI Eksklusif",
        "konsisten-tinggi": "Grafik Wilayah Masuk Risiko Tinggi Tahun 2019–2024",
      };

      return map[this.endpoint] || "Grafik";
    },

    subtitle() {
      if (this.endpoint === "konsisten-tinggi") {
        return "Jumlah tahun kabupaten/kota masuk cluster risiko tinggi";
      }

      if (this.selectedYear) {
        return `Provinsi Jawa Timur Tahun ${this.selectedYear}`;
      }

      return "Provinsi Jawa Timur";
    },

    description() {
      const descriptions = {
        pelayanan: {
          title: "Keterangan Grafik Pelayanan Kesehatan Balita",
          text: "Grafik ini menunjukkan persentase balita yang sudah mendapatkan pelayanan kesehatan di setiap kabupaten/kota. Semakin tinggi persentasenya, berarti semakin banyak balita yang sudah terlayani dibandingkan dengan jumlah balita yang ada.",
          formulas: [
            {
              label: "Rumus:",
              value:
                "Persentase = (Jumlah Balita yang Mendapat Pelayanan / Jumlah Seluruh Balita) × 100",
            },
          ],
        },

        asi: {
          title: "Keterangan Grafik ASI Eksklusif",
          text: "Grafik ini menunjukkan persentase bayi usia 0 sampai 6 bulan yang mendapatkan ASI eksklusif. Nilai yang lebih tinggi menunjukkan cakupan pemberian ASI eksklusif yang lebih baik.",
          formulas: [
            {
              label: "Rumus:",
              value:
                "Persentase = (Jumlah Bayi yang Mendapat ASI Eksklusif / Jumlah Bayi Usia 0–6 Bulan) × 100",
            },
          ],
        },

        uci: {
          title: "Keterangan Grafik Desa UCI",
          text: "Grafik ini menunjukkan persentase desa/kelurahan yang sudah mencapai status UCI. Semakin tinggi nilainya, berarti semakin banyak desa yang cakupan imunisasi dasarnya sudah terpenuhi.",
          formulas: [
            {
              label: "Rumus:",
              value: "Persentase = (Jumlah Desa UCI / Jumlah Seluruh Desa) × 100",
            },
          ],
        },

        sanitasi: {
          title: "Keterangan Grafik Sanitasi Layak",
          text: "Grafik ini menunjukkan persentase kepala keluarga atau KK yang sudah memiliki akses terhadap fasilitas sanitasi layak. Semakin tinggi persentasenya, semakin baik kondisi akses sanitasi di wilayah tersebut.",
          formulas: [
            {
              label: "Rumus:",
              value:
                "Persentase = (Jumlah KK dengan Akses Sanitasi Layak / Jumlah Seluruh KK) × 100",
            },
          ],
        },

        stunting: {
          title: "Keterangan Grafik Stunting",
          text: "Grafik ini menunjukkan persentase balita stunting dari jumlah balita yang sudah diukur tinggi badannya. Semakin tinggi persentasenya, berarti semakin besar proporsi balita yang mengalami stunting di wilayah tersebut.",
          formulas: [
            {
              label: "Rumus:",
              value:
                "Persentase = (Jumlah Balita Stunting / Jumlah Balita yang Diukur Tinggi Badannya) × 100",
            },
          ],
        },

        "konsisten-tinggi": {
          title: "Keterangan Grafik Risiko Tinggi",
          text: "Grafik ini menunjukkan berapa kali suatu kabupaten/kota masuk ke kategori risiko tinggi selama periode 2019 sampai 2024. Semakin besar jumlah tahunnya, berarti wilayah tersebut semakin sering masuk dalam kelompok risiko tinggi.",
          formulas: [
            {
              label: "Contoh:",
              value:
                "Jika nilainya 6, berarti wilayah tersebut masuk kategori risiko tinggi setiap tahun dari 2019 sampai 2024.",
            },
          ],
        },
      };

      return descriptions[this.endpoint] || null;
    },
  },

  data() {
    return {
      loading: false,
      chartKey: 0,

      rawData: [],
      tahunList: [],
      selectedYear: "",

      chartData: {
        labels: [],
        datasets: [],
      },

      chartOptions: {},
    };
  },

  watch: {
    endpoint: {
      immediate: true,
      handler() {
        this.loadData();
      },
    },
  },

  methods: {
    toOneDecimalNumber(value) {
      if (value === null || value === undefined || value === "") {
        return 0;
      }

      const number = Number(value);

      if (Number.isNaN(number)) {
        return 0;
      }

      return Number(number.toFixed(1));
    },

    formatPercent(value) {
      if (value === null || value === undefined || value === "") {
        return "0.0";
      }

      const number = Number(value);

      if (Number.isNaN(number)) {
        return "0.0";
      }

      return number.toFixed(1);
    },

    async loadData() {
      this.loading = true;

      this.rawData = [];
      this.tahunList = [];
      this.selectedYear = "";

      this.chartData = {
        labels: [],
        datasets: [],
      };

      try {
        if (this.endpoint === "konsisten-tinggi") {
          await this.loadKonsistenTinggi();
        } else {
          await this.loadPersentase();
        }
      } catch (error) {
        console.error("Gagal memuat data grafik:", error);
      } finally {
        this.loading = false;
        this.chartKey++;
      }
    },

    async loadPersentase() {
      const res = await fetch(`http://127.0.0.1:8000/api/grafik/${this.endpoint}`);
      const data = await res.json();

      this.rawData = data;

      this.tahunList = [...new Set(data.map((d) => Number(d.tahun)))].sort((a, b) => a - b);

      this.selectedYear = this.tahunList.length ? this.tahunList[this.tahunList.length - 1] : "";

      this.updateChartByYear();
    },

    async loadKonsistenTinggi() {
      const res = await fetch("http://127.0.0.1:8000/api/hasil/konsisten-tinggi");
      const data = await res.json();

      this.processDataKonsistenTinggi(data);
    },

    updateChartByYear() {
      const dataByYear = this.rawData.filter(
        (item) => Number(item.tahun) === Number(this.selectedYear),
      );

      this.processDataPersentaseByYear(dataByYear);

      this.chartKey++;
    },

    processDataPersentaseByYear(data) {
      const sortedData = [...data].sort((a, b) => {
        return String(a.nama_kabkota).localeCompare(String(b.nama_kabkota));
      });

      this.chartOptions = this.getPersentaseOptions();

      this.chartData = {
        labels: sortedData.map((item) => item.nama_kabkota),
        datasets: [
          {
            label: `Persentase Tahun ${this.selectedYear}`,
            data: sortedData.map((item) => this.toOneDecimalNumber(item.persentase)),
            backgroundColor: "#3b82f6",
            borderRadius: 4,
            barPercentage: 0.6,
            categoryPercentage: 0.7,
          },
        ],
      };
    },

    processDataKonsistenTinggi(data) {
      const filteredData = data.filter((item) => Number(item.jumlah_tinggi) > 0);

      this.chartOptions = this.getKonsistenTinggiOptions();

      this.chartData = {
        labels: filteredData.map((item) => item.nama_kabkota),
        datasets: [
          {
            label: "Jumlah Tahun Masuk Risiko Tinggi",
            data: filteredData.map((item) => Number(item.jumlah_tinggi)),
            backgroundColor: "#ef4444",
            borderRadius: 4,
            barPercentage: 0.6,
            categoryPercentage: 0.7,
          },
        ],
      };
    },

    getPersentaseOptions() {
      const formatPercent = this.formatPercent;

      return {
        interaction: {
          mode: "index",
          intersect: false,
        },

        responsive: true,
        maintainAspectRatio: false,

        plugins: {
          tooltip: {
            backgroundColor: "#ffffff",
            titleColor: "#111827",
            bodyColor: "#374151",
            borderColor: "#d1d5db",
            borderWidth: 1,
            padding: 12,
            displayColors: true,

            callbacks: {
              title: function (context) {
                return context[0].label;
              },
              label: function (context) {
                return `${context.dataset.label}: ${formatPercent(context.raw)}%`;
              },
            },
          },

          legend: {
            position: "bottom",
          },
        },

        scales: {
          x: {
            ticks: {
              maxRotation: 90,
              minRotation: 45,
            },
          },

          y: {
            beginAtZero: true,
            min: 0,
            max: 120,
            title: {
              display: true,
              text: "Persentase (%)",
              color: "#374151",
              font: {
                size: 14,
                weight: "bold",
              },
            },
            ticks: {
              stepSize: 20,
              callback: function (value) {
                return `${formatPercent(value)}%`;
              },
            },
          },
        },
      };
    },

    getKonsistenTinggiOptions() {
      return {
        interaction: {
          mode: "index",
          intersect: false,
        },

        responsive: true,
        maintainAspectRatio: false,

        plugins: {
          tooltip: {
            backgroundColor: "#ffffff",
            titleColor: "#111827",
            bodyColor: "#374151",
            borderColor: "#d1d5db",
            borderWidth: 1,
            padding: 12,
            displayColors: true,

            callbacks: {
              title: function (context) {
                return context[0].label;
              },
              label: function (context) {
                return `Masuk risiko tinggi: ${context.raw} tahun`;
              },
            },
          },

          legend: {
            position: "bottom",
          },
        },

        scales: {
          x: {
            ticks: {
              maxRotation: 90,
              minRotation: 45,
            },
          },

          y: {
            beginAtZero: true,
            min: 0,
            max: 6,
            title: {
              display: true,
              text: "Jumlah Tahun",
              color: "#374151",
              font: {
                size: 14,
                weight: "bold",
              },
            },
            ticks: {
              stepSize: 1,
              callback: function (value) {
                return value + " tahun";
              },
            },
          },
        },
      };
    },
  },
};
</script>

<style scoped>
.grafik-page {
  padding: 25px 20px;
}

.grafik-card {
  max-width: 1200px;
  margin: auto;
  background: white;
  padding: 30px 50px;
  border-radius: 12px;
}

.grafik-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 20px;
  margin-bottom: 20px;
  text-align: left;
}

.grafik-title {
  font-size: 25px;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 6px;
}

.grafik-title.admin-title {
  font-size: 20px;
  line-height: 1.3;
}

.grafik-subtitle {
  font-size: 14px;
  color: #6b7280;
  margin-bottom: 0;
}

.filter-tahun {
  display: flex;
  align-items: center;
  gap: 8px;
}

.filter-tahun label {
  font-size: 14px;
  font-weight: 600;
  color: #374151;
}

.filter-tahun select {
  padding: 8px 14px;
  border-radius: 8px;
  border: 1px solid #d1d5db;
  background: white;
  color: #111827;
  font-size: 14px;
  outline: none;
}

.filter-tahun select:focus {
  border-color: #2563eb;
}

.chart-container {
  width: 100%;
  height: 520px;
  display: flex;
  justify-content: center;
}

.chart-scroll {
  width: 100%;
  max-width: 1100px;
  overflow-x: auto;
  overflow-y: hidden;
}

.loading,
.empty-data {
  height: 300px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #6b7280;
  font-size: 14px;
  text-align: center;
}

.chart-note {
  margin-top: 16px;
  padding: 14px 16px;
  background: #f9fafb;
  border-left: 4px solid #2563eb;
  border-radius: 8px;
  font-size: 13px;
  color: #374151;
  text-align: left;
  line-height: 1.6;
}

.chart-note-title {
  margin: 8px 0 4px;
  font-weight: 700;
  color: #111827;
}

.chart-note-text {
  margin: 0 0 8px;
}

.chart-note-list {
  margin: 0;
  padding-left: 18px;
}

.chart-note-list li {
  margin-bottom: 4px;
}

@media (max-width: 768px) {
  .grafik-card {
    padding: 20px;
  }

  .grafik-header {
    flex-direction: column;
    align-items: stretch;
  }

  .filter-tahun {
    justify-content: flex-start;
  }

  .chart-container {
    height: 560px;
  }
}
</style>
