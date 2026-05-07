<template>
  <div class="faskes-page">
    <div class="faskes-card">
      <div class="header">
        <div>
          <h2>Titik Lokasi Fasilitas Kesehatan Jawa Timur</h2>
          <p>
            Informasi persebaran fasilitas kesehatan berdasarkan jenis layanan di wilayah Jawa
            Timur.
          </p>
        </div>
      </div>

      <!-- SUMMARY FASKES TANPA WARNA -->
      <div class="summary-wrapper">
        <div class="summary-card">
          <p class="summary-label">Total Faskes</p>
          <div class="summary-value">
            <span>{{ summaryFaskes.total }}</span>
            <small>Fasilitas</small>
          </div>
        </div>

        <div class="summary-card">
          <p class="summary-label">Rumah Sakit</p>
          <div class="summary-value">
            <span>{{ summaryFaskes.rumahSakit }}</span>
            <small>Lokasi</small>
          </div>
        </div>

        <div class="summary-card">
          <p class="summary-label">Puskesmas</p>
          <div class="summary-value">
            <span>{{ summaryFaskes.puskesmas }}</span>
            <small>Lokasi</small>
          </div>
        </div>

        <div class="summary-card">
          <p class="summary-label">Klinik</p>
          <div class="summary-value">
            <span>{{ summaryFaskes.klinik }}</span>
            <small>Lokasi</small>
          </div>
        </div>
      </div>

      <div class="toolbar">
        <input v-model="search" @input="initMap" placeholder="Cari nama fasilitas..." />

        <select v-model="filterJenis" @change="initMap">
          <option value="">Semua</option>
          <option value="rumah sakit">Rumah Sakit</option>
          <option value="puskesmas">Puskesmas</option>
          <option value="klinik">Klinik</option>
        </select>
      </div>

      <div id="map"></div>
    </div>
  </div>
</template>

<script>
import L from "leaflet";
import "leaflet/dist/leaflet.css";
import "leaflet.markercluster";
import "leaflet.markercluster/dist/MarkerCluster.css";
import "leaflet.markercluster/dist/MarkerCluster.Default.css";

export default {
  name: "FaskesPage",

  data() {
    return {
      map: null,
      markers: [],
      clusterGroup: null,
      filterJenis: "",
      search: "",
    };
  },

  computed: {
    summaryFaskes() {
      const summary = {
        total: this.markers.length,
        rumahSakit: 0,
        puskesmas: 0,
        klinik: 0,
      };

      this.markers.forEach((item) => {
        const jenis = this.normalizeJenis(item.jenis);

        if (jenis === "rumah sakit") {
          summary.rumahSakit++;
        }

        if (jenis === "puskesmas") {
          summary.puskesmas++;
        }

        if (jenis === "klinik") {
          summary.klinik++;
        }
      });

      return summary;
    },

    filteredMarkers() {
      return this.markers.filter((item) => {
        const jenis = this.normalizeJenis(item.jenis);
        const nama = String(item.nama_rs || "").toLowerCase();
        const keyword = String(this.search || "").toLowerCase();

        if (this.filterJenis && jenis !== this.filterJenis) {
          return false;
        }

        if (keyword && !nama.includes(keyword)) {
          return false;
        }

        return true;
      });
    },
  },

  mounted() {
    this.loadFaskes();
  },

  beforeUnmount() {
    if (this.map) {
      this.map.remove();
      this.map = null;
    }
  },

  methods: {
    normalizeJenis(value) {
      return String(value || "")
        .toLowerCase()
        .replace(/\s+/g, " ")
        .trim();
    },

    getIcon() {
      return L.icon({
        iconUrl: "https://cdn-icons-png.flaticon.com/512/684/684908.png",
        iconSize: [30, 30],
      });
    },

    async loadFaskes() {
      try {
        const res = await fetch("http://127.0.0.1:8000/api/faskes");
        const data = await res.json();

        this.markers = Array.isArray(data) ? data : [];
        this.initMap();
      } catch (error) {
        console.error("Gagal mengambil data faskes:", error);
      }
    },

    initMap() {
      if (this.map) {
        this.map.remove();
      }

      this.map = L.map("map").setView([-7.7, 112.7], 8);

      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "&copy; OpenStreetMap contributors",
      }).addTo(this.map);

      this.clusterGroup = L.markerClusterGroup();

      const bounds = [];

      this.filteredMarkers.forEach((item) => {
        const lat = parseFloat(String(item.latitude || "").replace(",", "."));
        const lng = parseFloat(String(item.longitude || "").replace(",", "."));

        if (!isNaN(lat) && !isNaN(lng)) {
          const marker = L.marker([lat, lng], {
            icon: this.getIcon(),
          });

          marker.bindPopup(`
            <div style="min-width:240px;">
              <strong>${item.nama_rs || "-"}</strong><br/>
              🏥 ${item.jenis || "-"}<br/>
              📍 ${item.alamat || "Alamat tidak tersedia"}<br/>
              📞 ${item.telepon || "Tidak tersedia"}
            </div>
          `);

          this.clusterGroup.addLayer(marker);
          bounds.push([lat, lng]);
        }
      });

      this.map.addLayer(this.clusterGroup);

      if (bounds.length > 0) {
        this.map.fitBounds(bounds, { padding: [40, 40] });
      }
    },
  },
};
</script>

<style scoped>
.faskes-page {
  background: #f3f4f6;
  min-height: 100vh;
  padding: 30px 20px 20px;
}

.faskes-card {
  max-width: 1200px;
  margin: 0 auto;
  background: #ffffff;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
}

.header {
  text-align: left;
  margin-bottom: 20px;
}

.header h2 {
  margin: 0;
  font-size: 25px;
  font-weight: 700;
  color: #111827;
}

.header p {
  margin-top: 8px;
  color: #6b7280;
  font-size: 14px;
  line-height: 1.5;
}

/* ===== SUMMARY TANPA WARNA ===== */
.summary-wrapper {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin: 18px 0 22px;
}

.summary-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 18px;
  box-shadow: 0 6px 18px rgba(15, 23, 42, 0.05);
  transition:
    transform 0.2s ease,
    box-shadow 0.2s ease,
    border-color 0.2s ease;
}

.summary-card:hover {
  transform: translateY(-2px);
  border-color: #d1d5db;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
}

.summary-label {
  margin: 0 0 12px;
  font-size: 14px;
  font-weight: 600;
  color: #6b7280;
}

.summary-value {
  display: flex;
  align-items: baseline;
  gap: 8px;
}

.summary-value span {
  font-size: 30px;
  font-weight: 800;
  color: #2563eb;
  line-height: 1;
}

.summary-value small {
  font-size: 14px;
  font-weight: 700;
  color: #6b7280;
}

/* ===== TOOLBAR ===== */
.toolbar {
  display: flex;
  gap: 10px;
  margin-bottom: 10px;
  flex-wrap: wrap;
}

.toolbar input {
  flex: 1;
  min-width: 240px;
  padding: 10px 12px;
  border-radius: 8px;
  border: 1px solid #d1d5db;
  outline: none;
  transition: 0.2s;
  color: #111827;
}

.toolbar input:focus {
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.14);
}

.toolbar select {
  min-width: 170px;
  padding: 10px 12px;
  border-radius: 8px;
  border: 1px solid #d1d5db;
  background: white;
  color: #111827;
  cursor: pointer;
  outline: none;
}

.toolbar select:focus {
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.14);
}

.filter-info {
  margin-bottom: 14px;
  color: #6b7280;
  font-size: 14px;
}

.filter-info strong {
  color: #111827;
}

#map {
  width: 100%;
  height: 550px;
  border-radius: 12px;
  overflow: hidden;
}

:deep(.leaflet-top),
:deep(.leaflet-bottom) {
  z-index: 400;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 1000px) {
  .summary-wrapper {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .header h2 {
    font-size: 20px;
  }

  .toolbar {
    flex-direction: column;
  }

  .toolbar input,
  .toolbar select {
    width: 100%;
    min-width: 100%;
  }

  #map {
    height: 420px;
  }
}

@media (max-width: 600px) {
  .faskes-page {
    padding: 18px 12px;
  }

  .faskes-card {
    padding: 18px;
  }

  .summary-wrapper {
    grid-template-columns: 1fr;
  }

  .summary-card {
    padding: 14px;
  }

  .summary-value span {
    font-size: 26px;
  }
}
</style>
