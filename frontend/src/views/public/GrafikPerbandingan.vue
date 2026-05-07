<template>
  <div class="grafik-page">
    <div class="grafik-card">
      <div class="header">
        <h2>Grafik Perbandingan Tingkat Risiko Stunting</h2>
      </div>

      <div v-if="loading" class="loading">
        Memuat data...
      </div>

      <div v-else-if="error" class="error">
        {{ error }}
      </div>

      <div v-else class="chart-container">
        <Bar :data="chartData" :options="chartOptions" />
      </div>
    </div>
  </div>
</template>

<script>
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  BarElement,
  CategoryScale,
  LinearScale,
} from "chart.js";
import { Bar } from "vue-chartjs";

ChartJS.register(
  Title,
  Tooltip,
  Legend,
  BarElement,
  CategoryScale,
  LinearScale
);

export default {
  name: "GrafikPerbandingan",

  components: {
    Bar,
  },

  data() {
    return {
      loading: true,
      error: null,

      chartData: {
        labels: [],
        datasets: [],
      },

      chartOptions: {
        responsive: true,
        maintainAspectRatio: false,

        interaction: {
          mode: "index",
          intersect: false,
        },

        plugins: {
          legend: {
            position: "bottom",
            labels: {
              usePointStyle: true,
              pointStyle: "circle",
              padding: 20,
              font: {
                size: 13,
                weight: "600",
              },
              color: "#374151",
            },
          },

          tooltip: {
            backgroundColor: "#ffffff",
            titleColor: "#111827",
            bodyColor: "#374151",
            borderColor: "#d1d5db",
            borderWidth: 1,
            padding: 12,
            displayColors: true,
            callbacks: {
              label: function (context) {
                return `${context.dataset.label}: ${context.raw} wilayah`;
              },
            },
          },
        },

        scales: {
          x: {
            grid: { display: false },
            ticks: {
              color: "#4b5563",
              font: { size: 13, weight: "600" },
            },
          },

          y: {
            beginAtZero: true,
            ticks: {
              stepSize: 5,
              color: "#6b7280",
            },
            title: {
              display: true,
              text: "Jumlah Wilayah",
              color: "#4b5563",
              font: { size: 13, weight: "600" },
            },
            grid: {
              color: "rgba(0,0,0,0.08)",
            },
          },
        },
      },
    };
  },

  mounted() {
    this.loadGrafik();
  },

  methods: {
    async loadGrafik() {
      try {
        const res = await fetch("http://127.0.0.1:8000/api/grafik/perbandingan");

        if (!res.ok) throw new Error("Gagal mengambil data dari server");

        const data = await res.json();

        this.processData(data);
      } catch (err) {
        this.error = err.message;
        console.error(err);
      } finally {
        this.loading = false;
      }
    },

    processData(data) {
      const tahunList = [...new Set(data.map((item) => item.tahun))].sort();

      const tinggiData = [];
      const sedangData = [];
      const rendahData = [];

      tahunList.forEach((tahun) => {
        const dataTahun = data.filter((item) => item.tahun == tahun);

        tinggiData.push(
          Number(
            dataTahun.find((d) => d.tingkat_risiko === "Tinggi")?.jumlah || 0
          )
        );

        sedangData.push(
          Number(
            dataTahun.find((d) => d.tingkat_risiko === "Sedang")?.jumlah || 0
          )
        );

        rendahData.push(
          Number(
            dataTahun.find((d) => d.tingkat_risiko === "Rendah")?.jumlah || 0
          )
        );
      });

      this.chartData = {
        labels: tahunList,
        datasets: [
          {
            label: "Rendah",
            data: rendahData,
            backgroundColor: "#22c55e",
            borderRadius: 6,
          },
          {
            label: "Sedang",
            data: sedangData,
            backgroundColor: "#facc15",
            borderRadius: 6,
          },
          {
            label: "Tinggi",
            data: tinggiData,
            backgroundColor: "#ef4444",
            borderRadius: 6,
          },
        ],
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
  max-width: 1100px;
  margin: 0 auto;
  background: #ffffff;
  border-radius: 14px;
  padding: 28px;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
}

.header {
  margin-bottom: 20px;
}

.header h2 {
  text-align: center;
  font-size: 25px;
  font-weight: 700;
  color: #1f2937;
}

.chart-container {
  width: 100%;
  height: 520px;
}

.loading,
.error {
  text-align: center;
  padding: 40px;
  font-size: 16px;
  color: #6b7280;
}

.error {
  color: red;
}
</style>