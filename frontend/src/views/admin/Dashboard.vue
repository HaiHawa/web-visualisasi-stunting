<template>
  <div class="dashboard">
    <h2>Visualisasi Pemetaan Tingkat Risiko Stunting Jawa Timur</h2>

    <!-- SUMMARY CARD -->
    <div class="cards">
      <div class="card card-tinggi">
        <h3>Tinggi</h3>
        <div class="card-content">
          <p>{{ summary.tinggi }}</p>
          <span>{{ summaryPercent.tinggi }}%</span>
        </div>
      </div>

      <div class="card card-sedang">
        <h3>Sedang</h3>
        <div class="card-content">
          <p>{{ summary.sedang }}</p>
          <span>{{ summaryPercent.sedang }}%</span>
        </div>
      </div>

      <div class="card card-rendah">
        <h3>Rendah</h3>
        <div class="card-content">
          <p>{{ summary.rendah }}</p>
          <span>{{ summaryPercent.rendah }}%</span>
        </div>
      </div>
    </div>

    <!-- FILTER -->
    <div class="filter-wrapper">
      <label for="tahun">Pilih Tahun:</label>
      <select id="tahun" v-model="tahun" @change="loadData">
        <option v-for="t in listTahun" :key="t" :value="t">
          {{ t }}
        </option>
      </select>
    </div>

    <!-- MAP -->
    <div id="map"></div>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from "vue";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

const map = ref(null);
const geojsonLayer = ref(null);
const labelLayer = ref(null);

const tahun = ref(2024);
const listTahun = ref([2019, 2020, 2021, 2022, 2023, 2024]);

let geoData = null;

/* =========================
   FIELD KRITERIA DINAMIS
========================= */
const fields = ref([]);

/* =========================
   SUMMARY DATA
========================= */
const summary = ref({
  tinggi: 0,
  sedang: 0,
  rendah: 0,
});

const summaryPercent = ref({
  tinggi: 0,
  sedang: 0,
  rendah: 0,
});

/* =========================
   COLOR
========================= */
const getColor = (risiko) => {
  if (!risiko) return "#ccc";

  const val = risiko.toLowerCase();

  if (val === "tinggi") return "#ef4444";
  if (val === "sedang") return "#facc15";
  if (val === "rendah") return "#22c55e";

  return "#ccc";
};

/* =========================
   CLASS RISIKO
========================= */
const getRiskClass = (risiko) => {
  if (!risiko) return "";

  const val = risiko.toLowerCase();

  if (val === "tinggi") return "tinggi";
  if (val === "sedang") return "sedang";
  if (val === "rendah") return "rendah";

  return "";
};

/* =========================
   FORMAT PERSENTASE
========================= */
const formatPercent = (value) => {
  if (value === null || value === undefined || value === "") {
    return "-";
  }

  return `${Number(value).toFixed(1)}%`;
};

/* =========================
   NORMALIZE
========================= */
const normalizeWilayah = (nama) => {
  return String(nama || "")
    .toLowerCase()
    .replace(/\./g, "")
    .replace(/\s+/g, " ")
    .trim();
};

const getGeoJsonKey = (feature) => {
  const type = feature.properties.TYPE_2 || "";
  const name = feature.properties.NAME_2 || "";

  const nameLower = name.toLowerCase();

  if (nameLower.startsWith("kota") || nameLower.startsWith("kabupaten")) {
    return normalizeWilayah(name);
  }

  return normalizeWilayah(`${type} ${name}`);
};

const getNama = (feature) => {
  const type = feature.properties.TYPE_2 || "";
  const name = feature.properties.NAME_2 || "";

  const nameLower = name.toLowerCase();

  if (nameLower.startsWith("kota") || nameLower.startsWith("kabupaten")) {
    return name;
  }

  return `${type} ${name}`;
};

/*
  Kabupaten Tuban -> Tuban
  Kota Malang     -> Kota Malang
*/
const formatLabelWilayah = (nama) => {
  const value = String(nama || "").trim();

  if (value.toLowerCase().startsWith("kota ")) {
    return value;
  }

  if (value.toLowerCase().startsWith("kabupaten ")) {
    return value.replace(/^Kabupaten\s+/i, "").trim();
  }

  return value;
};

/* =========================
   POSISI LABEL DI DALAM POLYGON
========================= */
const getLabelPoint = (feature) => {
  const geometry = feature.geometry;

  if (!geometry) return null;

  const ring = getLargestRing(geometry);

  if (!ring || ring.length === 0) return null;

  const centroid = getPolygonCentroid(ring);

  if (centroid && isPointInsideRing(centroid, ring)) {
    return [centroid[1], centroid[0]];
  }

  const fallbackPoint = getFallbackPointInsideRing(ring);

  if (fallbackPoint) {
    return [fallbackPoint[1], fallbackPoint[0]];
  }

  return null;
};

const getLargestRing = (geometry) => {
  if (geometry.type === "Polygon") {
    return geometry.coordinates?.[0] || null;
  }

  if (geometry.type === "MultiPolygon") {
    let largestRing = null;
    let largestArea = 0;

    geometry.coordinates.forEach((polygon) => {
      const ring = polygon?.[0];

      if (!ring) return;

      const area = getPolygonArea(ring);

      if (area > largestArea) {
        largestArea = area;
        largestRing = ring;
      }
    });

    return largestRing;
  }

  return null;
};

const getPolygonArea = (ring) => {
  let area = 0;

  for (let i = 0; i < ring.length - 1; i++) {
    const x1 = ring[i][0];
    const y1 = ring[i][1];
    const x2 = ring[i + 1][0];
    const y2 = ring[i + 1][1];

    area += x1 * y2 - x2 * y1;
  }

  return Math.abs(area / 2);
};

const getPolygonCentroid = (ring) => {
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

  if (area === 0) return null;

  centroidX = centroidX / (6 * area);
  centroidY = centroidY / (6 * area);

  return [centroidX, centroidY];
};

const isPointInsideRing = (point, ring) => {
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
};

const getFallbackPointInsideRing = (ring) => {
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

      if (isPointInsideRing(point, ring)) {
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
};

/* =========================
   POPUP DINAMIS
========================= */
const buildPopup = (data, namaWilayah = "Data tidak tersedia") => {
  if (!data) {
    return `
      <div class="popup-card">
        <h3>${namaWilayah}</h3>
        <span>Data tidak tersedia</span>
      </div>
    `;
  }

  let html = `
    <div class="popup-card">
      <h3>${data.nama_kabkota}</h3>

      <div class="row">
        <span>Tahun</span>
        <span>${data.tahun}</span>
      </div>

      <div class="row">
        <span>Tingkat Risiko</span>
        <span class="${getRiskClass(data.tingkat_risiko)}">
          ${data.tingkat_risiko}
        </span>
      </div>
  `;

  fields.value.forEach((field) => {
    html += `
      <div class="row">
        <span>${field.label}</span>
        <span>${formatPercent(data[field.key])}</span>
      </div>
    `;
  });

  html += `</div>`;

  return html;
};

/* =========================
   LOAD DATA MAP DAN SUMMARY
========================= */
const loadData = async () => {
  try {
    const res = await fetch(`http://127.0.0.1:8000/api/hasil/${tahun.value}`);
    const result = await res.json();
    const data = result.data || [];

    fields.value = (result.kriteria || []).map((k) => ({
      key: k.nama_kolom,
      label: k.label,
    }));

    const mapData = {};

    data.forEach((d) => {
      mapData[normalizeWilayah(d.nama_kabkota)] = d;
    });

    summary.value = {
      tinggi: 0,
      sedang: 0,
      rendah: 0,
    };

    data.forEach((d) => {
      const key = d.tingkat_risiko?.toLowerCase();

      if (summary.value[key] !== undefined) {
        summary.value[key]++;
      }
    });

    const total = data.length;

    summaryPercent.value = {
      tinggi: total ? ((summary.value.tinggi / total) * 100).toFixed(1) : 0,
      sedang: total ? ((summary.value.sedang / total) * 100).toFixed(1) : 0,
      rendah: total ? ((summary.value.rendah / total) * 100).toFixed(1) : 0,
    };

    if (geojsonLayer.value) {
      geojsonLayer.value.remove();
    }

    if (labelLayer.value) {
      labelLayer.value.remove();
    }

    labelLayer.value = L.layerGroup();

    geojsonLayer.value = L.geoJSON(geoData, {
      style: function (feature) {
        const nama = getGeoJsonKey(feature);
        const item = mapData[nama];

        return {
          fillColor: item ? getColor(item.tingkat_risiko) : "#ccc",
          weight: 1,
          color: "#fff",
          fillOpacity: 0.8,
        };
      },

      onEachFeature: function (feature, layer) {
        const namaKey = getGeoJsonKey(feature);
        const item = mapData[namaKey];
        const namaWilayah = item?.nama_kabkota || getNama(feature);

        const labelPoint = getLabelPoint(feature);

        if (labelPoint) {
          const labelMarker = L.marker(labelPoint, {
            interactive: false,
            icon: L.divIcon({
              className: "map-label-icon",
              html: `<span>${formatLabelWilayah(namaWilayah)}</span>`,
              iconSize: [110, 24],
              iconAnchor: [55, 12],
            }),
          });

          labelLayer.value.addLayer(labelMarker);
        }

        layer.on("click", () => {
          layer
            .bindPopup(buildPopup(item, namaWilayah), {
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
            if (geojsonLayer.value) {
              geojsonLayer.value.resetStyle(e.target);
            }
          },
        });
      },
    }).addTo(map.value);

    labelLayer.value.addTo(map.value);
  } catch (error) {
    console.error("Gagal memuat data dashboard:", error);
  }
};

/* =========================
   INIT MAP
========================= */
const initMap = async () => {
  map.value = L.map("map").setView([-7.7, 112.7], 8);

  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution: "&copy; OpenStreetMap",
  }).addTo(map.value);

  const geo = await fetch("http://127.0.0.1:8000/api/geojson-jatim");
  geoData = await geo.json();

  await loadData();
};

onMounted(async () => {
  await initMap();
});

onBeforeUnmount(() => {
  if (map.value) {
    map.value.remove();
    map.value = null;
  }
});
</script>

<style scoped>
h2 {
  font-size: 22px;
  font-weight: bold;
  margin-bottom: 20px;
}

.dashboard {
  padding: 20px;
  color: black;
  background: #f3f4f6;
  min-height: 100vh;
}

/* =========================
   SUMMARY CARD
========================= */
.cards {
  display: flex;
  gap: 20px;
  margin-bottom: 20px;
}

.card {
  flex: 1;
  padding: 10px;
  border-radius: 12px;
  text-align: center;
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
}

.card h3 {
  margin: 0 0 8px;
  font-size: 18px;
  font-weight: 700;
}

.card-content {
  display: flex;
  justify-content: center;
  align-items: baseline;
  gap: 10px;
}

.card-content p {
  font-size: 20px;
  font-weight: bold;
  margin: 0;
}

.card-content span {
  font-size: 15px;
  font-weight: 600;
  opacity: 0.95;
}

/* CARD WARNA */
.card-tinggi {
  background: #ef4444;
  color: white;
}

.card-sedang {
  background: #facc15;
  color: #111827;
}

.card-rendah {
  background: #22c55e;
  color: white;
}

/* =========================
   FILTER
========================= */
.filter-wrapper {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
}

.filter-wrapper label {
  font-size: 14px;
  font-weight: 600;
}

.filter-wrapper select {
  padding: 6px 12px;
  border-radius: 6px;
  border: 1px solid #ddd;
  background: white;
  font-size: 14px;
}

/* =========================
   MAP
========================= */
#map {
  height: 550px;
  margin-top: 20px;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
}

/* =========================
   LABEL NAMA WILAYAH
========================= */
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

/* =========================
   POPUP STYLE - TETAP SAMA
========================= */
:deep(.leaflet-popup-close-button) {
  top: 10px !important;
  right: 12px !important;
  font-size: 18px !important;
  color: #666 !important;
}

:deep(.leaflet-popup-close-button:hover) {
  color: #000 !important;
}

:deep(.custom-popup .leaflet-popup-content-wrapper) {
  border-radius: 16px;
  padding: 0;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
}

:deep(.custom-popup .leaflet-popup-tip) {
  background: white;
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

:deep(.row span:last-child) {
  text-align: right;
  font-weight: 500;
}

/* WARNA TEXT RISIKO */
:deep(.tinggi) {
  color: #ef4444;
  font-weight: bold;
}

:deep(.sedang) {
  color: #f59e0b;
  font-weight: bold;
}

:deep(.rendah) {
  color: #22c55e;
  font-weight: bold;
}

/* RESPONSIVE */
@media (max-width: 768px) {
  .cards {
    flex-direction: column;
  }

  #map {
    height: 450px;
  }
}
</style>
