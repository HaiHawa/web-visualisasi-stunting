<template>
  <div class="grafik-page">
    <div class="grafik-card">
      <div class="grafik-header">
        <div>
          <h2 class="grafik-title" :class="{ 'admin-title': mode === 'admin' }">
            Grafik Tren Kabupaten/Kota
          </h2>

          <p class="grafik-subtitle">
            {{ subtitle }}
          </p>
        </div>

        <div class="filter-wrapper">
          <div class="filter-item">
            <label for="indikator">Indikator</label>
            <select id="indikator" v-model="selectedEndpoint" @change="loadData">
              <option v-for="item in indikatorList" :key="item.value" :value="item.value">
                {{ item.label }}
              </option>
            </select>
          </div>

          <div class="filter-item">
            <label for="kabupaten">Kabupaten/Kota</label>
            <select id="kabupaten" v-model="selectedKabkota" @change="updateChart">
              <option v-for="item in kabkotaList" :key="item" :value="item">
                {{ item }}
              </option>
            </select>
          </div>
        </div>
      </div>

      <div v-if="loading" class="loading">Memuat data grafik tren...</div>

      <div v-else-if="chartData.labels.length > 0" class="chart-container">
        <Line :key="chartKey" :data="chartData" :options="chartOptions" />
      </div>

      <div v-else class="empty-data">Data grafik tren belum tersedia.</div>

      <div class="chart-note">
        <p class="chart-note-title">Keterangan Grafik Tren</p>

        <p v-if="isRisikoMode" class="chart-note-text">
          Grafik ini menampilkan perubahan tingkat risiko hasil clustering K-Means pada setiap
          kabupaten/kota dari tahun 2019 sampai 2024.
        </p>

        <p v-else class="chart-note-text">
          Grafik ini menampilkan perkembangan persentase indikator pada satu kabupaten/kota dari
          tahun 2019 sampai 2024.
        </p>
      </div>
    </div>
  </div>
</template>

<script>
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  Tooltip,
  Legend,
} from "chart.js";

import { Line } from "vue-chartjs";

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Legend);

export default {
  name: "GrafikTrenKabKota",

  components: {
    Line,
  },

  props: {
    mode: {
      type: String,
      default: "public",
    },
  },

  data() {
    return {
      loading: false,
      chartKey: 0,

      selectedEndpoint: "stunting",
      selectedKabkota: "",

      tahunList: [2019, 2020, 2021, 2022, 2023, 2024],
      rawData: [],
      kabkotaList: [],

      indikatorList: [
        { label: "Kasus Stunting", value: "stunting" },
        { label: "Pelayanan Kesehatan", value: "pelayanan" },
        { label: "Sanitasi Layak", value: "sanitasi" },
        { label: "Desa UCI", value: "uci" },
        { label: "ASI Eksklusif", value: "asi" },
        { label: "Hasil Risiko K-Means", value: "risiko-kmeans" },
      ],

      risikoToValue: {
        Rendah: 1,
        Sedang: 2,
        Tinggi: 3,
      },

      valueToRisiko: {
        1: "Rendah",
        2: "Sedang",
        3: "Tinggi",
      },

      chartData: {
        labels: [],
        datasets: [],
      },

      chartOptions: {},
    };
  },

  computed: {
    isRisikoMode() {
      return this.selectedEndpoint === "risiko-kmeans";
    },

    selectedIndikatorLabel() {
      const item = this.indikatorList.find(
        (indikator) => indikator.value === this.selectedEndpoint,
      );

      return item ? item.label : "Indikator";
    },

    subtitle() {
      if (!this.selectedKabkota) {
        return "Pilih indikator dan kabupaten/kota untuk melihat tren tahun 2019–2024";
      }

      return `${this.selectedIndikatorLabel} - ${this.selectedKabkota} Tahun 2019–2024`;
    },
  },

  mounted() {
    this.loadData();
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

    getRisikoValue(risiko) {
      const value = String(risiko || "").trim();
      return this.risikoToValue[value] || null;
    },

    getRisikoLabel(value) {
      return this.valueToRisiko[value] || "-";
    },

    async loadData() {
      this.loading = true;
      this.rawData = [];
      this.kabkotaList = [];
      this.selectedKabkota = "";

      this.chartData = {
        labels: [],
        datasets: [],
      };

      try {
        if (this.isRisikoMode) {
          await this.loadRisikoKmeans();
        } else {
          await this.loadPersentase();
        }

        this.kabkotaList = [
          ...new Set(
            this.rawData
              .map((item) => item.nama_kabkota)
              .filter((item) => item !== null && item !== undefined && item !== ""),
          ),
        ].sort((a, b) => String(a).localeCompare(String(b)));

        this.selectedKabkota = this.kabkotaList.length ? this.kabkotaList[0] : "";

        this.updateChart();
      } catch (error) {
        console.error("Gagal memuat grafik tren:", error);

        this.rawData = [];
        this.kabkotaList = [];
        this.chartData = {
          labels: [],
          datasets: [],
        };
      } finally {
        this.loading = false;
        this.chartKey++;
      }
    },

    async loadPersentase() {
      const res = await fetch(`http://127.0.0.1:8000/api/grafik/${this.selectedEndpoint}`);

      const json = await res.json();
      const data = json.data ?? json;

      this.rawData = Array.isArray(data) ? data : [];
    },

    async loadRisikoKmeans() {
      const requests = this.tahunList.map((tahun) => {
        return fetch(`http://127.0.0.1:8000/api/hasil/${tahun}`)
          .then((res) => res.json())
          .then((json) => json.data ?? json);
      });

      const results = await Promise.all(requests);

      this.rawData = results.flat();
    },

    updateChart() {
      if (!this.selectedKabkota) {
        this.chartData = {
          labels: [],
          datasets: [],
        };
        return;
      }

      if (this.isRisikoMode) {
        this.updateChartRisiko();
      } else {
        this.updateChartPersentase();
      }

      this.chartKey++;
    },

    updateChartPersentase() {
      const dataKabkota = this.rawData
        .filter((item) => item.nama_kabkota === this.selectedKabkota)
        .sort((a, b) => Number(a.tahun) - Number(b.tahun));

      const labels = this.tahunList.map((tahun) => String(tahun));

      const values = this.tahunList.map((tahun) => {
        const item = dataKabkota.find((row) => Number(row.tahun) === Number(tahun));

        if (!item) {
          return null;
        }

        return this.toOneDecimalNumber(item.persentase);
      });

      this.chartOptions = this.getPersentaseOptions();

      this.chartData = {
        labels,
        datasets: [
          {
            label: `${this.selectedIndikatorLabel} ${this.selectedKabkota}`,
            data: values,
            borderColor: "#2563eb",
            backgroundColor: "#2563eb",
            pointBackgroundColor: "#2563eb",
            pointBorderColor: "#ffffff",
            pointRadius: 5,
            pointHoverRadius: 7,
            tension: 0.3,
            spanGaps: true,
          },
        ],
      };
    },

    updateChartRisiko() {
      const dataKabkota = this.rawData.filter((item) => {
        return item.nama_kabkota === this.selectedKabkota;
      });

      const labels = this.tahunList.map((tahun) => String(tahun));

      const values = this.tahunList.map((tahun) => {
        const item = dataKabkota.find((row) => Number(row.tahun) === Number(tahun));

        if (!item) {
          return null;
        }

        return this.getRisikoValue(item.tingkat_risiko);
      });

      this.chartOptions = this.getRisikoOptions();

      this.chartData = {
        labels,
        datasets: [
          {
            label: `Tren Risiko ${this.selectedKabkota}`,
            data: values,
            borderColor: "#2563eb",
            backgroundColor: "#2563eb",
            pointBackgroundColor: "#2563eb",
            pointBorderColor: "#ffffff",
            pointRadius: 6,
            pointHoverRadius: 8,
            tension: 0.25,
            spanGaps: true,
          },
        ],
      };
    },

    getPersentaseOptions() {
      const formatPercent = this.formatPercent;

      return {
        responsive: true,
        maintainAspectRatio: false,

        interaction: {
          mode: "index",
          intersect: false,
        },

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
              title(context) {
                return `Tahun ${context[0].label}`;
              },

              label(context) {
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
            title: {
              display: true,
              text: "Tahun",
              color: "#374151",
              font: {
                size: 14,
                weight: "bold",
              },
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
              callback(value) {
                return `${formatPercent(value)}%`;
              },
            },
          },
        },
      };
    },

    getRisikoOptions() {
      const getRisikoLabel = this.getRisikoLabel;

      return {
        responsive: true,
        maintainAspectRatio: false,

        interaction: {
          mode: "index",
          intersect: false,
        },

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
              title(context) {
                return `Tahun ${context[0].label}`;
              },

              label(context) {
                return `${context.dataset.label}: ${getRisikoLabel(context.raw)}`;
              },
            },
          },

          legend: {
            position: "bottom",
          },
        },

        scales: {
          x: {
            title: {
              display: true,
              text: "Tahun",
              color: "#374151",
              font: {
                size: 14,
                weight: "bold",
              },
            },
          },

          y: {
            min: 0,
            max: 4,
            ticks: {
              stepSize: 1,
              callback(value) {
                if (value === 1) return "Rendah";
                if (value === 2) return "Sedang";
                if (value === 3) return "Tinggi";
                return "";
              },
            },
            title: {
              display: true,
              text: "Tingkat Risiko",
              color: "#374151",
              font: {
                size: 14,
                weight: "bold",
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

.filter-wrapper {
  display: flex;
  gap: 12px;
  align-items: flex-end;
  flex-wrap: wrap;
}

.filter-item {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.filter-item label {
  font-size: 13px;
  font-weight: 600;
  color: #374151;
}

.filter-item select {
  min-width: 220px;
  padding: 8px 14px;
  border-radius: 8px;
  border: 1px solid #d1d5db;
  background: white;
  color: #111827;
  font-size: 14px;
  outline: none;
}

.filter-item select:focus {
  border-color: #2563eb;
}

.chart-container {
  width: 100%;
  height: 480px;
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

  .filter-wrapper {
    width: 100%;
  }

  .filter-item {
    width: 100%;
  }

  .filter-item select {
    width: 100%;
  }

  .chart-container {
    height: 520px;
  }
}
</style>
