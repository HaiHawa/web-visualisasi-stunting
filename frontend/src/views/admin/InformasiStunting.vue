<template>
  <div class="page">
    <h2 class="page-title">Informasi Stunting</h2>

    <div class="form-card">
      <div class="form">
        <input v-model="form.nama_info" placeholder="Judul / Nama Informasi (opsional)" />

        <select v-model="form.kategoriUtama">
          <option value="pengertian">Pengertian</option>
          <option value="penyebab">Penyebab</option>
          <option value="dampak">Dampak</option>
          <option value="pencegahan">Pencegahan</option>
        </select>

        <select v-model="form.tipeKonten">
          <option value="judul">Judul Section</option>
          <option value="header">Header / Kalimat Pembuka</option>
          <option value="isi">Isi Konten</option>
        </select>

        <textarea v-model="form.isi_info" :placeholder="isiPlaceholder"></textarea>

        <input v-model="form.link_video" placeholder="Link YouTube (opsional)" />

        <div class="hint">
          <strong>Aturan:</strong>
          <ul>
            <li><b>Judul Section</b>: isi field Judul saja.</li>
            <li><b>Header</b>: isi kalimat pembuka/subtitle.</li>
            <li><b>Isi Konten</b>: isi card/list/video.</li>
          </ul>
        </div>

        <div class="table-action form-button-action">
          <button class="btn-edit" :disabled="loading" @click="save">
            {{ loading ? "Menyimpan..." : form.id ? "Update" : "Tambah" }}
          </button>

          <button v-if="form.id" class="btn-delete" :disabled="loading" @click="resetForm">
            Batal
          </button>
        </div>
      </div>
    </div>

    <div class="list">
      <div v-for="item in list" :key="item.id_info" class="card">
        <h3>{{ item.nama_info || "(Tanpa Judul)" }}</h3>

        <div class="meta">
          <span class="kategori">{{ labelKategori(item.kategori) }}</span>
          <span class="tipe">{{ labelTipe(item) }}</span>
        </div>

        <p v-if="item.isi_info" class="isi">{{ item.isi_info }}</p>
        <p v-if="item.link_video" class="video">🎥 {{ item.link_video }}</p>

        <div class="table-action card-button-action">
          <button class="btn-edit" :disabled="loading" @click="edit(item)">Edit</button>
          <button class="btn-delete" :disabled="loading" @click="hapus(item.id_info)">Hapus</button>
        </div>
      </div>

      <div v-if="list.length === 0" class="empty-card">Tidak ada data informasi stunting</div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import "@/styles/table.css";
import useAlert from "@/composables/useAlert";

const { success, error, confirmDelete } = useAlert();

const list = ref([]);
const loading = ref(false);

const form = ref({
  id: null,
  nama_info: "",
  isi_info: "",
  kategoriUtama: "pengertian",
  tipeKonten: "isi",
  link_video: "",
});

const isiPlaceholder = computed(() => {
  if (form.value.tipeKonten === "judul") {
    return "Boleh dikosongkan. Isi judul di field paling atas.";
  }

  if (form.value.tipeKonten === "header") {
    return "Contoh: Stunting memberi dampak serius, baik jangka pendek maupun jangka panjang.";
  }

  if (form.value.kategoriUtama === "penyebab") {
    return `Contoh:
Penyebab Langsung:
1. Gizi Tidak Adekuat
Kurang asupan energi, protein, dan mikronutrien penting.
2. Penyakit Infeksi Berulang
Seperti diare, ISPA, dan cacingan.`;
  }

  if (form.value.kategoriUtama === "dampak") {
    return "Isi penjelasan dampak. Judul card bisa diisi di field Judul.";
  }

  if (form.value.kategoriUtama === "pencegahan") {
    return "Isi informasi pencegahan atau kosongkan jika hanya menambahkan link video.";
  }

  return "Isi informasi...";
});

const kategoriUntukSimpan = () => {
  if (form.value.tipeKonten === "judul" || form.value.tipeKonten === "header") {
    if (form.value.kategoriUtama === "pengertian") {
      return "pengertian";
    }

    return `${form.value.kategoriUtama}_header`;
  }

  return form.value.kategoriUtama;
};

const validate = () => {
  if (!form.value.kategoriUtama) {
    error("Kategori wajib dipilih");
    return false;
  }

  if (!form.value.tipeKonten) {
    error("Jenis konten wajib dipilih");
    return false;
  }

  if (!form.value.nama_info && !form.value.isi_info && !form.value.link_video) {
    error("Minimal isi salah satu: Judul, Isi, atau Link Video");
    return false;
  }

  return true;
};

const cleanPayload = () => {
  return {
    nama_info: form.value.nama_info || null,
    isi_info: form.value.isi_info || null,
    kategori: kategoriUntukSimpan(),
    link_video: form.value.link_video || null,
  };
};

const loadData = async () => {
  try {
    const res = await fetch("http://127.0.0.1:8000/api/informasi");

    if (!res.ok) {
      error("Gagal mengambil data informasi stunting");
      return;
    }

    list.value = await res.json();
  } catch (err) {
    console.error("Gagal mengambil data informasi:", err);
    error("Server error saat mengambil data informasi");
  }
};

const save = async () => {
  if (loading.value) return;
  if (!validate()) return;

  const payload = cleanPayload();

  let url = "http://127.0.0.1:8000/api/informasi";
  let method = "POST";

  if (form.value.id) {
    url = `http://127.0.0.1:8000/api/informasi/${form.value.id}`;
    method = "PUT";
  }

  try {
    loading.value = true;

    const res = await fetch(url, {
      method,
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });

    if (!res.ok) {
      const text = await res.text();
      console.error("Gagal menyimpan data informasi:", text);
      error("Gagal menyimpan data informasi");
      return;
    }

    if (form.value.id) {
      success("Data informasi berhasil diperbarui");
    } else {
      success("Data informasi berhasil ditambahkan");
    }

    resetForm();
    await loadData();
  } catch (err) {
    console.error("Server error saat menyimpan data informasi:", err);
    error("Server error saat menyimpan data informasi");
  } finally {
    loading.value = false;
  }
};

const edit = (item) => {
  const isHeader = item.kategori?.includes("_header");

  form.value = {
    id: item.id_info,
    nama_info: item.nama_info || "",
    isi_info: item.isi_info || "",
    kategoriUtama: item.kategori ? item.kategori.replace("_header", "") : "pengertian",
    tipeKonten: isHeader ? (item.nama_info && !item.isi_info ? "judul" : "header") : "isi",
    link_video: item.link_video || "",
  };

  window.scrollTo({ top: 0, behavior: "smooth" });
};

const hapus = async (id) => {
  if (!id) {
    error("ID data tidak ditemukan");
    return;
  }

  confirmDelete("Hapus data informasi ini?", async () => {
    try {
      loading.value = true;

      const res = await fetch(`http://127.0.0.1:8000/api/informasi/${id}`, {
        method: "DELETE",
      });

      if (!res.ok) {
        const text = await res.text();
        console.error("Gagal menghapus data informasi:", text);
        error("Gagal menghapus data informasi");
        return;
      }

      success("Data informasi berhasil dihapus");
      await loadData();
    } catch (err) {
      console.error("Server error saat menghapus data informasi:", err);
      error("Server error saat menghapus data informasi");
    } finally {
      loading.value = false;
    }
  });
};

const resetForm = () => {
  form.value = {
    id: null,
    nama_info: "",
    isi_info: "",
    kategoriUtama: "pengertian",
    tipeKonten: "isi",
    link_video: "",
  };
};

const labelKategori = (kategori) => {
  if (!kategori) return "-";
  return kategori.replace("_header", "");
};

const labelTipe = (item) => {
  if (item.kategori?.includes("_header")) {
    if (item.nama_info && !item.isi_info) return "Judul Section";
    if (!item.nama_info && item.isi_info) return "Header / Pembuka";
    return "Judul + Header";
  }

  return "Isi Konten";
};

onMounted(loadData);
</script>

<style scoped>
h2 {
  font-size: 22px;
  font-weight: bold;
  margin-bottom: 20px;
}

.page {
  padding: 20px;
  color: #111827;
}

.page-title {
  color: #111827 !important;
  opacity: 1 !important;
  font-size: 32px;
  font-weight: 700;
  margin-bottom: 20px;
}

.form-card {
  background: white;
  padding: 20px;
  border-radius: 14px;
  margin-bottom: 22px;
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
}

.form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

input,
textarea,
select {
  width: 100%;
  padding: 12px;
  border-radius: 9px;
  border: 1px solid #d1d5db;
  color: #111827;
  font-size: 14px;
  background: white;
}

input:focus,
textarea:focus,
select:focus {
  border-color: #2563eb;
  outline: none;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

textarea {
  min-height: 120px;
  resize: vertical;
}

button:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.hint {
  background: #f3f4f6;
  padding: 12px;
  border-left: 4px solid #2563eb;
  border-radius: 8px;
}

.hint ul {
  margin: 8px 0 0;
  padding-left: 20px;
}

.card {
  background: white;
  padding: 16px;
  border-radius: 12px;
  margin-bottom: 12px;
  box-shadow: 0 5px 14px rgba(15, 23, 42, 0.05);
}

.card h3 {
  margin: 0 0 8px;
  color: #111827;
}

.meta {
  display: flex;
  gap: 8px;
  margin-bottom: 10px;
  flex-wrap: wrap;
}

.kategori,
.tipe {
  font-size: 12px;
  padding: 4px 8px;
  border-radius: 999px;
}

.kategori {
  color: #2563eb;
  background: #eff6ff;
}

.tipe {
  color: #047857;
  background: #ecfdf5;
}

.isi {
  white-space: pre-line;
  line-height: 1.6;
}

.video {
  color: #047857;
  word-break: break-all;
}

.form-button-action {
  justify-content: flex-start;
  margin-top: 4px;
}

.card-button-action {
  margin-top: 12px;
  justify-content: left;
}

.empty-card {
  background: white;
  color: #6b7280;
  padding: 22px;
  border-radius: 12px;
  text-align: center;
  box-shadow: 0 5px 14px rgba(15, 23, 42, 0.05);
}
</style>
