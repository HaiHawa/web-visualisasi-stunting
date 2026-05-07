<template>
  <div class="page">
    <div class="card">
      <!-- HEADER DI DALAM CARD -->
      <div class="map-header">
        <div>
          <h2>Pemetaan Risiko Stunting Jawa Timur</h2>
          <p class="map-subtitle">
            Ringkasan tingkat risiko stunting berdasarkan hasil clustering pada tahun
            {{ selectedYear }}.
          </p>
        </div>

        <div class="filter">
          <label>Tahun</label>
          <select v-model="selectedYear" @change="loadMapData">
            <option v-for="tahun in years" :key="tahun" :value="tahun">
              {{ tahun }}
            </option>
          </select>
        </div>
      </div>

      <!-- SUMMARY RISIKO COMPACT -->
      <div class="summary-wrapper">
        <div class="summary-card">
          <div class="summary-icon tinggi"></div>

          <div class="summary-content">
            <p class="summary-label">Risiko Tinggi</p>
            <div class="summary-value">
              <span>{{ summaryRisiko.tinggi }}</span>
              <small>{{ getSummaryPercent(summaryRisiko.tinggi) }}%</small>
            </div>
          </div>
        </div>

        <div class="summary-card">
          <div class="summary-icon sedang"></div>

          <div class="summary-content">
            <p class="summary-label">Risiko Sedang</p>
            <div class="summary-value">
              <span>{{ summaryRisiko.sedang }}</span>
              <small>{{ getSummaryPercent(summaryRisiko.sedang) }}%</small>
            </div>
          </div>
        </div>

        <div class="summary-card">
          <div class="summary-icon rendah"></div>

          <div class="summary-content">
            <p class="summary-label">Risiko Rendah</p>
            <div class="summary-value">
              <span>{{ summaryRisiko.rendah }}</span>
              <small>{{ getSummaryPercent(summaryRisiko.rendah) }}%</small>
            </div>
          </div>
        </div>

        <div class="summary-card total">
          <div class="summary-icon total"></div>

          <div class="summary-content">
            <p class="summary-label">Total Wilayah</p>
            <div class="summary-value">
              <span>{{ totalWilayah }}</span>
              <small>Kab/Kota</small>
            </div>
          </div>
        </div>
      </div>

      <div v-if="isLoading" class="loading">Memuat data...</div>

      <div id="map"></div>

      <div class="legend">
        <strong>Tingkat Risiko</strong>
        <div class="item"><span class="box tinggi"></span> Tinggi</div>
        <div class="item"><span class="box sedang"></span> Sedang</div>
        <div class="item"><span class="box rendah"></span> Rendah</div>
      </div>
    </div>
  </div>
</template>

<script>
import L from "leaflet";
import "leaflet/dist/leaflet.css";

export default {
  name: "PemetaanPage",

  data() {
    return {
      map: null,
      geoJsonLayer: null,
      labelLayer: null,

      selectedYear: 2024,
      years: [2019, 2020, 2021, 2022, 2023, 2024],

      risikoData: [],
      geoJsonData: null,
      fields: [],

      isLoading: false,
      error: null,
    };
  },

  computed: {
    summaryRisiko() {
      const result = {
        tinggi: 0,
        sedang: 0,
        rendah: 0,
      };

      this.risikoData.forEach((item) => {
        const risiko = String(item.tingkat_risiko || "").toLowerCase();

        if (risiko === "tinggi") {
          result.tinggi++;
        }

        if (risiko === "sedang") {
          result.sedang++;
        }

        if (risiko === "rendah") {
          result.rendah++;
        }
      });

      return result;
    },

    totalWilayah() {
      return this.summaryRisiko.tinggi + this.summaryRisiko.sedang + this.summaryRisiko.rendah;
    },
  },

  mounted() {
    this.initMap();
    this.loadMapData();
  },

  beforeUnmount() {
    if (this.map) {
      this.map.remove();
      this.map = null;
    }
  },

  methods: {
    /* ================= SUMMARY ================= */
    getSummaryPercent(value) {
      if (!this.totalWilayah) {
        return "0.0";
      }

      return ((Number(value) / this.totalWilayah) * 100).toFixed(1);
    },

    /* ================= LOAD DATA ================= */
    loadMapData() {
      this.isLoading = true;
      this.error = null;

      Promise.all([
        fetch("http://127.0.0.1:8000/api/geojson-jatim").then((res) => res.json()),
        fetch(`http://127.0.0.1:8000/api/hasil/${this.selectedYear}`).then((res) => res.json()),
      ])
        .then(([geoData, hasil]) => {
          this.geoJsonData = geoData;
          this.risikoData = hasil.data || [];

          this.fields = (hasil.kriteria || []).map((k) => ({
            key: k.nama_kolom,
            label: k.label,
          }));

          this.renderMap();
        })
        .catch((err) => {
          console.error(err);
          this.error = "Gagal memuat data";
        })
        .finally(() => {
          this.isLoading = false;
        });
    },

    /* ================= INIT MAP ================= */
    initMap() {
      this.map = L.map("map").setView([-7.7, 112.7], 8);

      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "&copy; OpenStreetMap",
      }).addTo(this.map);
    },

    /* ================= RENDER MAP ================= */
    renderMap() {
      if (!this.map || !this.geoJsonData) return;

      if (this.geoJsonLayer) {
        this.map.removeLayer(this.geoJsonLayer);
      }

      if (this.labelLayer) {
        this.map.removeLayer(this.labelLayer);
      }

      const mapData = {};

      this.risikoData.forEach((item) => {
        const key = this.normalizeWilayah(item.nama_kabkota);
        mapData[key] = item;
      });

      this.labelLayer = L.layerGroup();

      this.geoJsonLayer = L.geoJSON(this.geoJsonData, {
        style: (feature) => {
          const key = this.getGeoJsonKey(feature);
          const data = mapData[key];

          return {
            fillColor: this.getColor(data?.tingkat_risiko),
            weight: 1,
            color: "#000",
            fillOpacity: 0.85,
          };
        },

        onEachFeature: (feature, layer) => {
          const key = this.getGeoJsonKey(feature);
          const data = mapData[key];
          const nama = data?.nama_kabkota || this.getNama(feature);

          /* ================= LABEL NAMA KAB/KOTA ================= */
          const labelPoint = this.getLabelPoint(feature);

          if (labelPoint) {
            const labelMarker = L.marker(labelPoint, {
              interactive: false,
              icon: L.divIcon({
                className: "map-label-icon",
                html: `<span>${this.formatLabelWilayah(nama)}</span>`,
                iconSize: [110, 24],
                iconAnchor: [55, 12],
              }),
            });

            this.labelLayer.addLayer(labelMarker);
          }

          layer.on("click", () => {
            layer
              .bindPopup(this.buildPopup(nama, data), {
                maxWidth: 320,
                className: "custom-popup",
              })
              .openPopup();
          });

          layer.on({
            mouseover: (e) => {
              e.target.setStyle({
                weight: 2,
                color: "#000",
                fillOpacity: 1,
              });

              e.target.bringToFront();
            },
            mouseout: (e) => {
              this.geoJsonLayer.resetStyle(e.target);
            },
          });
        },
      }).addTo(this.map);

      this.labelLayer.addTo(this.map);
    },

    /* ================= HELPERS ================= */
    normalizeWilayah(nama) {
      return String(nama || "")
        .toLowerCase()
        .replace(/\./g, "")
        .replace(/\s+/g, " ")
        .trim();
    },

    getGeoJsonKey(feature) {
      const type = feature.properties.TYPE_2 || "";
      const name = feature.properties.NAME_2 || "";

      const nameLower = name.toLowerCase();

      if (nameLower.startsWith("kota") || nameLower.startsWith("kabupaten")) {
        return this.normalizeWilayah(name);
      }

      return this.normalizeWilayah(`${type} ${name}`);
    },

    getNama(feature) {
      const type = feature.properties.TYPE_2 || "";
      const name = feature.properties.NAME_2 || "";

      const nameLower = name.toLowerCase();

      if (nameLower.startsWith("kota") || nameLower.startsWith("kabupaten")) {
        return name;
      }

      return `${type} ${name}`;
    },

    /*
      Kabupaten Tuban -> Tuban
      Kota Malang     -> Kota Malang
    */
    formatLabelWilayah(nama) {
      const value = String(nama || "").trim();

      if (value.toLowerCase().startsWith("kota ")) {
        return value;
      }

      if (value.toLowerCase().startsWith("kabupaten ")) {
        return value.replace(/^Kabupaten\s+/i, "").trim();
      }

      return value;
    },

    /* ================= POSISI LABEL ================= */
    getLabelPoint(feature) {
      const geometry = feature.geometry;

      if (!geometry) return null;

      const ring = this.getLargestRing(geometry);

      if (!ring || ring.length === 0) return null;

      const centroid = this.getPolygonCentroid(ring);

      if (centroid && this.isPointInsideRing(centroid, ring)) {
        return [centroid[1], centroid[0]];
      }

      const fallbackPoint = this.getFallbackPointInsideRing(ring);

      if (fallbackPoint) {
        return [fallbackPoint[1], fallbackPoint[0]];
      }

      return null;
    },

    getLargestRing(geometry) {
      if (geometry.type === "Polygon") {
        return geometry.coordinates?.[0] || null;
      }

      if (geometry.type === "MultiPolygon") {
        let largestRing = null;
        let largestArea = 0;

        geometry.coordinates.forEach((polygon) => {
          const ring = polygon?.[0];

          if (!ring) return;

          const area = this.getPolygonArea(ring);

          if (area > largestArea) {
            largestArea = area;
            largestRing = ring;
          }
        });

        return largestRing;
      }

      return null;
    },

    getPolygonArea(ring) {
      let area = 0;

      for (let i = 0; i < ring.length - 1; i++) {
        const x1 = ring[i][0];
        const y1 = ring[i][1];
        const x2 = ring[i + 1][0];
        const y2 = ring[i + 1][1];

        area += x1 * y2 - x2 * y1;
      }

      return Math.abs(area / 2);
    },

    getPolygonCentroid(ring) {
      let area = 0;
      let centroidX = 0;
      let centroidY = 0;

      for (let i = 0; i < ring.length - 1; i++) {
        const x1 = ring[i][0];
        const y1 = ring[i][1];
        const x2 = ring[i + 1][0];
        const y2 = ring[i + 1][1];

        const factor = x1 * y2 - x2 * y1;

        area += factor;
        centroidX += (x1 + x2) * factor;
        centroidY += (y1 + y2) * factor;
      }

      area = area / 2;

      if (area === 0) {
        return null;
      }

      centroidX = centroidX / (6 * area);
      centroidY = centroidY / (6 * area);

      return [centroidX, centroidY];
    },

    isPointInsideRing(point, ring) {
      const x = point[0];
      const y = point[1];

      let inside = false;

      for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
        const xi = ring[i][0];
        const yi = ring[i][1];
        const xj = ring[j][0];
        const yj = ring[j][1];

        const intersect = yi > y !== yj > y && x < ((xj - xi) * (y - yi)) / (yj - yi) + xi;

        if (intersect) inside = !inside;
      }

      return inside;
    },

    getFallbackPointInsideRing(ring) {
      let minLng = Infinity;
      let maxLng = -Infinity;
      let minLat = Infinity;
      let maxLat = -Infinity;

      ring.forEach((coord) => {
        const lng = coord[0];
        const lat = coord[1];

        minLng = Math.min(minLng, lng);
        maxLng = Math.max(maxLng, lng);
        minLat = Math.min(minLat, lat);
        maxLat = Math.max(maxLat, lat);
      });

      const centerLng = (minLng + maxLng) / 2;
      const centerLat = (minLat + maxLat) / 2;

      const steps = 12;
      let bestPoint = null;
      let bestDistance = Infinity;

      for (let i = 0; i <= steps; i++) {
        for (let j = 0; j <= steps; j++) {
          const lng = minLng + ((maxLng - minLng) * i) / steps;
          const lat = minLat + ((maxLat - minLat) * j) / steps;
          const point = [lng, lat];

          if (this.isPointInsideRing(point, ring)) {
            const distance = Math.sqrt(Math.pow(lng - centerLng, 2) + Math.pow(lat - centerLat, 2));

            if (distance < bestDistance) {
              bestDistance = distance;
              bestPoint = point;
            }
          }
        }
      }

      if (bestPoint) return bestPoint;

      return ring[Math.floor(ring.length / 2)] || null;
    },

    getColor(risiko) {
      if (!risiko) return "#ccc";

      const val = risiko.toLowerCase();

      if (val === "rendah") return "#22c55e";
      if (val === "sedang") return "#facc15";
      if (val === "tinggi") return "#ef4444";

      return "#ccc";
    },

    getRiskClass(risiko) {
      if (!risiko) return "";

      const val = risiko.toLowerCase();

      if (val === "rendah") return "rendah";
      if (val === "sedang") return "sedang";
      if (val === "tinggi") return "tinggi";

      return "";
    },

    formatPercent(value) {
      if (value === null || value === undefined || value === "") return "-";
      return `${Number(value).toFixed(1)}%`;
    },

    buildPopup(nama, data) {
      if (!data) {
        return `<div class="popup-card"><h3>${nama}</h3><span>Data tidak tersedia</span></div>`;
      }

      let html = `
        <div class="popup-card">
          <h3>${data.nama_kabkota}</h3>
          <div class="row"><span>Tahun</span><span>${data.tahun}</span></div>
          <div class="row"><span>Tingkat Risiko</span><span class="${this.getRiskClass(data.tingkat_risiko)}">${data.tingkat_risiko}</span></div>
      `;

      this.fields.forEach((f) => {
        html += `<div class="row"><span>${f.label}</span><span>${this.formatPercent(data[f.key])}</span></div>`;
      });

      html += `</div>`;

      return html;
    },
  },
};
</script>

<style scoped>
/* ===== PAGE ===== */
.page {
  background: #f3f4f6;
  min-height: 100vh;
  padding: 30px 20px 20px;
}

/* ===== CARD ===== */
.card {
  max-width: 1200px;
  margin: 0 auto;
  background: #ffffff;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
  position: relative;
}

/* ===== HEADER ===== */
.map-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 18px;
  margin-bottom: 20px;
}

.map-header h2 {
  font-size: 25px;
  font-weight: 700;
  margin: 0;
  color: #111827;
}

.map-subtitle {
  margin: 8px 0 0;
  color: #6b7280;
  font-size: 14px;
  line-height: 1.5;
}

/* ===== FILTER ===== */
.filter {
  display: flex;
  align-items: center;
  gap: 10px;
  white-space: nowrap;
}

.filter label {
  font-weight: 600;
  color: #374151;
}

.filter select {
  padding: 8px 14px;
  border-radius: 8px;
  border: 1px solid #d1d5db;
  background: #fff;
  color: #111;
  font-weight: 600;
  outline: none;
}

.filter select:focus {
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
}

/* ===== SUMMARY COMPACT ===== */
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
  padding: 16px;
  display: flex;
  align-items: center;
  gap: 14px;
  box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
  transition:
    transform 0.2s ease,
    box-shadow 0.2s ease,
    border-color 0.2s ease;
}

.summary-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.1);
  border-color: #d1d5db;
}

.summary-card.total {
  background: #f8fafc;
}

.summary-icon {
  width: 12px;
  height: 54px;
  border-radius: 999px;
  flex-shrink: 0;
}

.summary-icon.tinggi {
  background: #ef4444;
}

.summary-icon.sedang {
  background: #facc15;
}

.summary-icon.rendah {
  background: #22c55e;
}

.summary-icon.total {
  background: #ffffff;
}

.summary-content {
  min-width: 0;
}

.summary-label {
  margin: 0 0 8px;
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
  font-size: 28px;
  font-weight: 800;
  color: #111827;
  line-height: 1;
}

.summary-value small {
  font-size: 14px;
  font-weight: 700;
  color: #6b7280;
}

/* ===== LOADING ===== */
.loading {
  margin-bottom: 10px;
  color: #374151;
}

/* ===== MAP ===== */
#map {
  height: 600px;
  border-radius: 12px;
  overflow: hidden;
  position: relative;
  z-index: 1;
}

/* ===== LEAFLET (WAJIB :deep) ===== */

/* zoom */
:deep(.leaflet-control-zoom) {
  z-index: 800 !important;
}

/* tombol zoom */
:deep(.leaflet-bar a) {
  background: #ffffff !important;
  color: #000 !important;
  border: 1px solid #ccc;
}

:deep(.leaflet-bar a:hover) {
  background: #f3f4f6 !important;
}

/* ===== LABEL NAMA WILAYAH ===== */
:deep(.map-label-icon) {
  background: transparent;
  border: none;
  box-shadow: none;
}

:deep(.map-label-icon span) {
  display: block;
  width: 110px;
  text-align: center;

  color: #111827;
  font-size: 10px;
  font-weight: 700;
  line-height: 1.1;

  text-shadow:
    -1px -1px 0 rgba(255, 255, 255, 0.95),
    1px -1px 0 rgba(255, 255, 255, 0.95),
    -1px 1px 0 rgba(255, 255, 255, 0.95),
    1px 1px 0 rgba(255, 255, 255, 0.95);

  pointer-events: none;
}

/* popup close */
:deep(.leaflet-popup-close-button) {
  top: 10px !important;
  right: 12px !important;
  font-size: 18px !important;
  color: #666 !important;
}

:deep(.leaflet-popup-close-button:hover) {
  color: #000 !important;
}

/* popup wrapper */
:deep(.custom-popup .leaflet-popup-content-wrapper) {
  border-radius: 16px;
  padding: 0;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
}

:deep(.custom-popup .leaflet-popup-tip) {
  background: white;
}

/* ===== LEGEND ===== */
.legend {
  position: absolute;
  bottom: 30px;
  left: 30px;
  background: #ffffff;
  padding: 12px 14px;
  border-radius: 12px;
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25);
  z-index: 900;
  color: #111;
  font-size: 14px;
}

.legend .item {
  display: flex;
  align-items: center;
  margin-top: 6px;
}

.legend .box {
  width: 14px;
  height: 14px;
  margin-right: 8px;
  border-radius: 4px;
}

/* warna */
.box.tinggi {
  background: #ef4444;
}

.box.sedang {
  background: #facc15;
}

.box.rendah {
  background: #22c55e;
}

:deep(.popup-card) {
  padding: 10px;
  font-family: "Segoe UI", sans-serif;
  min-width: 270px;
}

:deep(.popup-card h3) {
  margin-bottom: 12px;
  font-size: 16px;
  font-weight: 600;
}

:deep(.row) {
  display: flex;
  justify-content: space-between;
  margin: 6px 0;
  font-size: 13px;
  color: #374151;
}

/* warna text */
:deep(.tinggi) {
  color: #ef4444;
  font-weight: 600;
}

:deep(.sedang) {
  color: #f59e0b;
  font-weight: 600;
}

:deep(.rendah) {
  color: #22c55e;
  font-weight: 600;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 1000px) {
  .summary-wrapper {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 900px) {
  .map-header {
    flex-direction: column;
  }

  .filter {
    width: 100%;
    justify-content: space-between;
  }

  .filter select {
    min-width: 130px;
  }
}

@media (max-width: 600px) {
  .page {
    padding: 18px 12px;
  }

  .card {
    padding: 18px;
  }

  .map-header h2 {
    font-size: 21px;
  }

  .summary-wrapper {
    grid-template-columns: 1fr;
  }

  .summary-card {
    padding: 14px;
  }

  .summary-value span {
    font-size: 24px;
  }

  #map {
    height: 520px;
  }

  .legend {
    left: 18px;
    bottom: 24px;
  }
}
</style>
