<template>
  <div class="faskes-page">
    <div class="faskes-card">
      <div class="header">
        <h2>Informasi Fasilitas Kesehatan Jawa Timur</h2>
      </div>

      <div class="summary-cards">
        <div class="summary-card">
          <h3>Total Faskes</h3>
          <p>{{ totalFaskes }}</p>
        </div>

        <div class="summary-card">
          <h3>Rumah Sakit</h3>
          <p>{{ totalRumahSakit }}</p>
        </div>

        <div class="summary-card">
          <h3>Puskesmas</h3>
          <p>{{ totalPuskesmas }}</p>
        </div>

        <div class="summary-card">
          <h3>Klinik</h3>
          <p>{{ totalKlinik }}</p>
        </div>
      </div>

      <div class="toolbar">
        <input
          v-model="search"
          @input="renderMap"
          type="text"
          placeholder="Cari nama fasilitas..."
        />

        <select v-model="filterJenis" @change="renderMap">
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
  name: "InformasiFaskes",

  data() {
    return {
      map: null,
      clusterGroup: null,
      faskes: [],
      search: "",
      filterJenis: "",
    };
  },

  computed: {
    totalFaskes() {
      return this.faskes.length;
    },

    totalRumahSakit() {
      return this.faskes.filter((item) => String(item.jenis || "").toLowerCase() === "rumah sakit")
        .length;
    },

    totalPuskesmas() {
      return this.faskes.filter((item) => String(item.jenis || "").toLowerCase() === "puskesmas")
        .length;
    },

    totalKlinik() {
      return this.faskes.filter((item) => String(item.jenis || "").toLowerCase() === "klinik")
        .length;
    },

    filteredFaskes() {
      return this.faskes.filter((item) => {
        const nama = String(item.nama_rs || "").toLowerCase();
        const jenis = String(item.jenis || "").toLowerCase();

        const cocokNama = nama.includes(this.search.toLowerCase());
        const cocokJenis = this.filterJenis ? jenis === this.filterJenis.toLowerCase() : true;

        return cocokNama && cocokJenis;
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
    getIcon() {
      return L.icon({
        iconUrl: "https://cdn-icons-png.flaticon.com/512/684/684908.png",
        iconSize: [30, 30],
        iconAnchor: [15, 30],
        popupAnchor: [0, -28],
      });
    },

    async loadFaskes() {
      try {
        const res = await fetch("http://127.0.0.1:8000/api/faskes");
        const data = await res.json();

        this.faskes = Array.isArray(data) ? data : [];

        this.initMap();
      } catch (error) {
        console.error("Gagal mengambil data faskes:", error);
      }
    },

    initMap() {
      this.map = L.map("map").setView([-7.7, 112.7], 8);

      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "&copy; OpenStreetMap contributors",
      }).addTo(this.map);

      this.renderMap();
    },

    renderMap() {
      if (!this.map) return;

      if (this.clusterGroup) {
        this.map.removeLayer(this.clusterGroup);
      }

      this.clusterGroup = L.markerClusterGroup();

      const bounds = [];

      this.filteredFaskes.forEach((item) => {
        const lat = parseFloat(String(item.latitude || "").replace(",", "."));
        const lng = parseFloat(String(item.longitude || "").replace(",", "."));

        if (!isNaN(lat) && !isNaN(lng)) {
          const marker = L.marker([lat, lng], {
            icon: this.getIcon(),
          });

          marker.bindPopup(`
            <div style="min-width:240px; font-family: Arial, sans-serif;">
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
        this.map.fitBounds(bounds, {
          padding: [40, 40],
        });
      }
    },
  },
};
</script>

<style scoped>
.faskes-page {
  padding: 20px;
  color: black;
  background: #f3f4f6;
  min-height: 100vh;
}

.faskes-card {
  background: #ffffff;
  border-radius: 16px;
  padding: 20px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
}

.header {
  margin-bottom: 20px;
}

.header h2 {
  margin: 0;
  font-size: 24px;
  font-weight: 700;
  color: #111827;
}

.summary-cards {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 18px;
  margin-bottom: 20px;
}

.summary-card {
  background: #f9fafb;
  padding: 10px;
  border-radius: 12px;
  border: 1px solid #e5e7eb;
  text-align: center;
}

.summary-card h3 {
  font-size: 14px;
  color: #000000;
  margin: 0 0 8px;
}

.summary-card p {
  font-size: 28px;
  font-weight: 700;
  color: #2563eb;
  margin: 0;
}

.toolbar {
  display: flex;
  gap: 10px;
  margin-bottom: 16px;
  flex-wrap: wrap;
}

.toolbar input {
  flex: 1;
  min-width: 260px;
  padding: 10px 12px;
  border-radius: 8px;
  border: 1px solid #d1d5db;
  outline: none;
  font-size: 14px;
}

.toolbar input:focus {
  border-color: #2563eb;
}

.toolbar select {
  width: 180px;
  padding: 10px 12px;
  border-radius: 8px;
  border: 1px solid #d1d5db;
  background: white;
  cursor: pointer;
  font-size: 14px;
}

#map {
  width: 100%;
  height: 560px;
  border-radius: 12px;
  overflow: hidden;
  z-index: 1;
}

:deep(.leaflet-top),
:deep(.leaflet-bottom) {
  z-index: 400;
}

@media (max-width: 900px) {
  .summary-cards {
    grid-template-columns: repeat(2, 1fr);
  }

  .toolbar select {
    width: 100%;
  }
}

@media (max-width: 600px) {
  .summary-cards {
    grid-template-columns: 1fr;
  }

  .header h2 {
    font-size: 20px;
  }

  #map {
    height: 420px;
  }
}
</style>
