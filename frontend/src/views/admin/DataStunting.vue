<template>
  <div class="container">
    <!-- HEADER -->
    <div class="header">
      <h1>Kasus Stunting Balita Provinsi Jawa Timur</h1>

      <div class="header-actions">
        <button class="btn-export" @click="exportExcel">Export Excel</button>

        <button class="btn-primary" @click="openModal">+ Tambah Data</button>
      </div>
    </div>

    <!-- FILTER -->
    <!-- <div class="toolbar">
      <select v-model="selectedTahun" @change="filterData">
        <option value="">Semua Tahun</option>
        <option v-for="t in tahun" :key="t.id_tahun" :value="t.id_tahun">
          {{ t.tahun }}
        </option>
      </select>
    </div> -->

    <!-- TABLE -->
    <div class="table-container">
      <table class="admin-table">
        <thead>
          <tr>
            <th class="text-center">No</th>
            <th class="text-center">Tahun</th>
            <th>Kabupaten/Kota</th>
            <th class="text-center">Jumlah Balita Diukur TB</th>
            <th class="text-center">Jumlah Balita Stunting</th>
            <th class="text-center">Persentase %</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="(item, i) in paginatedData" :key="item.id_stunting">
            <td class="text-center">{{ (currentPage - 1) * 10 + i + 1 }}</td>
            <td class="text-center">{{ item.tahun?.tahun }}</td>
            <td>{{ item.kabupaten?.nama_kabkota }}</td>
            <td class="text-center">{{ formatNumber(item.jml_balita_diukur) }}</td>
            <td class="text-center">{{ formatNumber(item.jml_balita_stunting) }}</td>
            <td class="text-center percent">
              {{ formatPercent(item.persentase) }}
            </td>

            <td class="text-center">
              <div class="action-icon">
                <button class="icon-btn edit" @click="editData(item)">
                  <Pencil size="18" />
                </button>

                <button class="icon-btn delete" @click="deleteData(item.id_stunting)">
                  <Trash2 size="18" />
                </button>
              </div>
            </td>
          </tr>

          <tr v-if="paginatedData.length === 0">
            <td colspan="7" class="empty">Tidak ada data</td>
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

    <!-- MODAL GLOBAL -->
    <BaseModal
      ref="modalRef"
      :show="showModal"
      :title="isEdit ? 'Edit Data Stunting' : 'Tambah Data Stunting'"
      @close="closeModal"
      @save="saveData"
    >
      <select
        v-model="form.id_tahun"
        :ref="(el) => setFieldRef(el, 0)"
        @keydown.enter.prevent="focusField(1)"
        @keydown.tab.prevent="focusSaveButton"
      >
        <option disabled value="">Pilih Tahun</option>
        <option v-for="t in tahun" :key="t.id_tahun" :value="t.id_tahun">
          {{ t.tahun }}
        </option>
      </select>

      <select
        v-model="form.id_kab"
        :ref="(el) => setFieldRef(el, 1)"
        @keydown.enter.prevent="focusField(2)"
        @keydown.tab.prevent="focusField(0)"
      >
        <option disabled value="">Pilih Kabupaten</option>
        <option v-for="k in kabupaten" :key="k.id_kab" :value="k.id_kab">
          {{ k.nama_kabkota }}
        </option>
      </select>

      <input
        v-model="form.jml_balita_diukur"
        :ref="(el) => setFieldRef(el, 2)"
        type="text"
        inputmode="numeric"
        placeholder="Jumlah Balita Diukur TB, contoh: 13,596"
        @keydown.enter.prevent="focusField(3)"
        @keydown.tab.prevent="focusField(1)"
      />

      <input
        v-model="form.jml_balita_stunting"
        :ref="(el) => setFieldRef(el, 3)"
        type="text"
        inputmode="numeric"
        placeholder="Jumlah Balita Stunting, contoh: 1,713"
        @keydown.enter.prevent="focusSaveButton"
        @keydown.tab.prevent="focusField(2)"
      />
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from "vue";
import api from "@/services/api";
import usePagination from "@/composables/usePagination";
import useAlert from "@/composables/useAlert";
import BaseModal from "@/components/admin/BaseModal.vue";
import { Pencil, Trash2 } from "lucide-vue-next";
import { exportToExcel } from "@/utils/exportExcel";

const data = ref([]);
const tahun = ref([]);
const kabupaten = ref([]);

const showModal = ref(false);
const isEdit = ref(false);
const selectedTahun = ref("");
const searchKeyword = ref("");

const { success, error, confirmDelete } = useAlert();

const form = ref({
  id_stunting: null,
  id_tahun: "",
  id_kab: "",
  jml_balita_diukur: "",
  jml_balita_stunting: "",
});

/* ================= KEYBOARD MODAL ================= */

const modalRef = ref(null);
const fieldRefs = ref([]);

const setFieldRef = (el, index) => {
  if (el) {
    fieldRefs.value[index] = el;
  }
};

const focusField = async (index) => {
  await nextTick();

  setTimeout(() => {
    fieldRefs.value[index]?.focus();
  }, 50);
};

const focusFirstField = async () => {
  await focusField(0);
};

const focusSaveButton = async () => {
  await nextTick();

  setTimeout(() => {
    modalRef.value?.focusSaveButton();
  }, 50);
};

watch(showModal, async (value) => {
  if (value) {
    await focusFirstField();
  }
});

/* ================= FILTER SEARCH GLOBAL ================= */

const filteredData = computed(() => {
  const keyword = searchKeyword.value.toLowerCase();

  if (!keyword) {
    return data.value;
  }

  return data.value.filter((item) => {
    const tahunText = String(item.tahun?.tahun || "").toLowerCase();
    const kabupatenText = String(item.kabupaten?.nama_kabkota || "").toLowerCase();

    const jumlahDiukur = String(item.jml_balita_diukur || "").toLowerCase();
    const jumlahDiukurFormat = formatNumber(item.jml_balita_diukur).toLowerCase();

    const jumlahStunting = String(item.jml_balita_stunting || "").toLowerCase();
    const jumlahStuntingFormat = formatNumber(item.jml_balita_stunting).toLowerCase();

    const persentase = formatPercent(item.persentase).toLowerCase();

    return (
      tahunText.includes(keyword) ||
      kabupatenText.includes(keyword) ||
      jumlahDiukur.includes(keyword) ||
      jumlahDiukurFormat.includes(keyword) ||
      jumlahStunting.includes(keyword) ||
      jumlahStuntingFormat.includes(keyword) ||
      persentase.includes(keyword)
    );
  });
});

/* PAGINATION MENGGUNAKAN HASIL SEARCH */
const { currentPage, paginatedData, totalPage, next, prev } = usePagination(filteredData, 10);

/* MENERIMA KEYWORD DARI NAVBAR */
const handleGlobalSearch = (event) => {
  searchKeyword.value = event.detail;
};

/* BALIK KE HALAMAN 1 SAAT SEARCH BERUBAH */
watch(searchKeyword, () => {
  currentPage.value = 1;
});

const cleanNumber = (value) => {
  return Number(String(value || "").replace(/[^\d]/g, ""));
};

const formatNumber = (value) => {
  if (value === null || value === undefined || value === "" || Number(value) === 0) {
    return "";
  }

  return Number(value).toLocaleString("en-US");
};

const formatPercent = (value) => {
  if (value === null || value === undefined || value === "" || Number(value) === 0) {
    return "";
  }

  return Number(value).toFixed(1);
};

const exportExcel = async () => {
  const exportData = filteredData.value.map((item, index) => ({
    No: index + 1,
    Tahun: item.tahun?.tahun || "",
    "Kabupaten/Kota": item.kabupaten?.nama_kabkota || "",
    "Jumlah Balita Diukur TB": item.jml_balita_diukur || "",
    "Jumlah Balita Stunting": item.jml_balita_stunting || "",
    "Persentase (%)": item.persentase ? Number(item.persentase).toFixed(1) : "",
  }));

  const namaFile = selectedTahun.value
    ? `data-stunting-${getSelectedTahunLabel()}.xlsx`
    : "data-stunting.xlsx";

  const namaSheet = selectedTahun.value ? `Stunting ${getSelectedTahunLabel()}` : "Stunting";

  await exportToExcel(exportData, namaFile, namaSheet);
};

const getSelectedTahunLabel = () => {
  const item = tahun.value.find((t) => Number(t.id_tahun) === Number(selectedTahun.value));

  return item?.tahun || selectedTahun.value;
};

const getData = async () => {
  try {
    const res = await api.get("/stunting");
    data.value = res.data;
  } catch (err) {
    console.error("Gagal mengambil data stunting:", err.response?.data || err);
    error("Gagal mengambil data stunting");
  }
};

const filterData = async () => {
  currentPage.value = 1;

  try {
    if (selectedTahun.value) {
      const res = await api.get(`/stunting?tahun=${selectedTahun.value}`);
      data.value = res.data;
    } else {
      await getData();
    }
  } catch (err) {
    console.error("Gagal memfilter data stunting:", err.response?.data || err);
    error("Gagal memfilter data stunting");
  }
};

const getRelasi = async () => {
  try {
    const resTahun = await api.get("/tahun");
    const resKabupaten = await api.get("/kabupaten");

    tahun.value = resTahun.data;
    kabupaten.value = resKabupaten.data;
  } catch (err) {
    console.error("Gagal mengambil data relasi:", err.response?.data || err);
    error("Gagal mengambil data tahun/kabupaten");
  }
};

const openModal = () => {
  resetForm();
  isEdit.value = false;
  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
};

const validasiForm = () => {
  if (!form.value.id_tahun) {
    error("Tahun wajib dipilih");
    focusField(0);
    return false;
  }

  if (!form.value.id_kab) {
    error("Kabupaten/Kota wajib dipilih");
    focusField(1);
    return false;
  }

  if (form.value.jml_balita_diukur === "" || cleanNumber(form.value.jml_balita_diukur) < 0) {
    error("Jumlah balita diukur TB wajib diisi dan tidak boleh negatif");
    focusField(2);
    return false;
  }

  if (form.value.jml_balita_stunting === "" || cleanNumber(form.value.jml_balita_stunting) < 0) {
    error("Jumlah balita stunting wajib diisi dan tidak boleh negatif");
    focusField(3);
    return false;
  }

  if (cleanNumber(form.value.jml_balita_stunting) > cleanNumber(form.value.jml_balita_diukur)) {
    error("Jumlah balita stunting tidak boleh lebih besar dari jumlah balita diukur TB");
    focusField(3);
    return false;
  }

  return true;
};

const saveData = async () => {
  if (!validasiForm()) return;

  const payload = {
    id_tahun: Number(form.value.id_tahun),
    id_kab: Number(form.value.id_kab),
    jml_balita_diukur: cleanNumber(form.value.jml_balita_diukur),
    jml_balita_stunting: cleanNumber(form.value.jml_balita_stunting),
  };

  try {
    if (isEdit.value) {
      await api.put(`/stunting/${form.value.id_stunting}`, payload);
      success("Data stunting berhasil diperbarui");
    } else {
      await api.post("/stunting", payload);
      success("Data stunting berhasil ditambahkan");
    }

    closeModal();

    if (selectedTahun.value) {
      await filterData();
    } else {
      await getData();
    }
  } catch (err) {
    console.error("Gagal menyimpan data stunting:", err.response?.data || err);
    error("Gagal menyimpan data stunting");
  }
};

const editData = (item) => {
  form.value = {
    id_stunting: item.id_stunting,
    id_tahun: item.id_tahun,
    id_kab: item.id_kab,
    jml_balita_diukur: formatNumber(item.jml_balita_diukur),
    jml_balita_stunting: formatNumber(item.jml_balita_stunting),
  };

  isEdit.value = true;
  showModal.value = true;
};

const deleteData = async (id) => {
  if (!id) {
    error("ID data tidak ditemukan");
    return;
  }

  confirmDelete("Hapus data stunting?", async () => {
    try {
      await api.delete(`/stunting/${id}`);
      success("Data stunting berhasil dihapus");

      if (selectedTahun.value) {
        await filterData();
      } else {
        await getData();
      }
    } catch (err) {
      console.error("Gagal menghapus data stunting:", err.response?.data || err);
      error("Gagal menghapus data stunting");
    }
  });
};

const resetForm = () => {
  form.value = {
    id_stunting: null,
    id_tahun: "",
    id_kab: "",
    jml_balita_diukur: "",
    jml_balita_stunting: "",
  };
};

onMounted(() => {
  getData();
  getRelasi();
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

.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 15px;
}

h1 {
  font-size: 22px;
  color: #111827;
}

.toolbar {
  margin-bottom: 15px;
}

.toolbar select {
  padding: 8px 12px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  outline: none;
  background: white;
}
</style>
