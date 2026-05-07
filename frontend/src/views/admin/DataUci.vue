<template>
  <div class="container">
    <!-- HEADER -->
    <div class="header">
      <h1>Desa UCI (Universal Child Immunization)</h1>

      <div class="header-actions">
        <button class="btn-export" @click="exportExcel">Export Excel</button>

        <button class="btn-primary" @click="openModal">+ Tambah Data</button>
      </div>
    </div>

    <!-- TABLE -->
    <div class="table-container">
      <table class="admin-table">
        <thead>
          <tr>
            <th class="text-center">No</th>
            <th class="text-center">Tahun</th>
            <th>Kabupaten/Kota</th>
            <th class="text-center">Jumlah Desa</th>
            <th class="text-center">Jumlah Desa UCI</th>
            <th class="text-center">Persentase %</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="(item, i) in paginatedData" :key="item.id_desa">
            <td class="text-center">{{ (currentPage - 1) * 10 + i + 1 }}</td>
            <td class="text-center">{{ item.tahun?.tahun }}</td>
            <td>{{ item.kabupaten?.nama_kabkota }}</td>

            <td class="text-center">
              {{ formatNumber(item.kabupaten?.jml_desa) }}
            </td>

            <td class="text-center">
              {{ formatNumber(item.jml_desa_uci) }}
            </td>

            <td class="text-center percent">
              {{ formatPercent(item.persentase) }}
            </td>

            <td class="text-center">
              <div class="action-icon">
                <button class="icon-btn edit" @click="editData(item)">
                  <Pencil size="18" />
                </button>

                <button class="icon-btn delete" @click="hapus(item.id_desa)">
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
      :title="isEdit ? 'Edit Data Desa UCI' : 'Tambah Data Desa UCI'"
      @close="closeModal"
      @save="simpan"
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
        @change="setJumlahDesa"
        @keydown.enter.prevent="focusField(2)"
        @keydown.tab.prevent="focusField(0)"
      >
        <option disabled value="">Pilih Kabupaten</option>
        <option v-for="k in kabupaten" :key="k.id_kab" :value="k.id_kab">
          {{ k.nama_kabkota }}
        </option>
      </select>

      <input
        v-model="form.jml_desa"
        :ref="(el) => setFieldRef(el, 2)"
        type="text"
        inputmode="numeric"
        placeholder="Jumlah Desa, contoh: 24"
        @keydown.enter.prevent="focusField(3)"
        @keydown.tab.prevent="focusField(1)"
      />

      <input
        v-model="form.jml_desa_uci"
        :ref="(el) => setFieldRef(el, 3)"
        type="text"
        inputmode="numeric"
        placeholder="Jumlah Desa UCI, contoh: 20"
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

const searchKeyword = ref("");

const showModal = ref(false);
const isEdit = ref(false);

const { success, error, confirmDelete } = useAlert();

const form = ref({
  id_desa: null,
  id_tahun: "",
  id_kab: "",
  jml_desa: "",
  jml_desa_uci: "",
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

    const jumlahDesa = String(item.kabupaten?.jml_desa || "").toLowerCase();
    const jumlahDesaFormat = formatNumber(item.kabupaten?.jml_desa).toLowerCase();

    const jumlahDesaUci = String(item.jml_desa_uci || "").toLowerCase();
    const jumlahDesaUciFormat = formatNumber(item.jml_desa_uci).toLowerCase();

    const persentase = formatPercent(item.persentase).toLowerCase();

    return (
      tahunText.includes(keyword) ||
      kabupatenText.includes(keyword) ||
      jumlahDesa.includes(keyword) ||
      jumlahDesaFormat.includes(keyword) ||
      jumlahDesaUci.includes(keyword) ||
      jumlahDesaUciFormat.includes(keyword) ||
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

/* BALIK KE PAGE 1 SAAT SEARCH BERUBAH */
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
    "Jumlah Desa": item.kabupaten?.jml_desa || "",
    "Jumlah Desa UCI": item.jml_desa_uci || "",
    "Persentase (%)": item.persentase ? Number(item.persentase).toFixed(1) : "",
  }));

  await exportToExcel(exportData, "data-desa-uci.xlsx", "Desa UCI");
};

const getData = async () => {
  try {
    const res = await api.get("/uci");
    data.value = res.data;
  } catch (err) {
    console.error("Gagal mengambil data Desa UCI:", err.response?.data || err);
    error("Gagal mengambil data Desa UCI");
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

const setJumlahDesa = () => {
  const selectedKabupaten = kabupaten.value.find(
    (item) => Number(item.id_kab) === Number(form.value.id_kab),
  );

  form.value.jml_desa = selectedKabupaten?.jml_desa ? formatNumber(selectedKabupaten.jml_desa) : "";
};

const openModal = () => {
  isEdit.value = false;

  form.value = {
    id_desa: null,
    id_tahun: "",
    id_kab: "",
    jml_desa: "",
    jml_desa_uci: "",
  };

  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
};

const editData = (item) => {
  isEdit.value = true;

  form.value = {
    id_desa: item.id_desa,
    id_tahun: item.id_tahun,
    id_kab: item.id_kab,
    jml_desa: formatNumber(item.kabupaten?.jml_desa),
    jml_desa_uci: formatNumber(item.jml_desa_uci),
  };

  showModal.value = true;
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

  if (form.value.jml_desa === "" || cleanNumber(form.value.jml_desa) < 0) {
    error("Jumlah Desa wajib diisi dan tidak boleh negatif");
    focusField(2);
    return false;
  }

  if (form.value.jml_desa_uci === "" || cleanNumber(form.value.jml_desa_uci) < 0) {
    error("Jumlah Desa UCI wajib diisi dan tidak boleh negatif");
    focusField(3);
    return false;
  }

  if (cleanNumber(form.value.jml_desa_uci) > cleanNumber(form.value.jml_desa)) {
    error("Jumlah Desa UCI tidak boleh lebih besar dari Jumlah Desa");
    focusField(3);
    return false;
  }

  return true;
};

const simpan = async () => {
  if (!validasiForm()) return;

  const payload = {
    id_tahun: Number(form.value.id_tahun),
    id_kab: Number(form.value.id_kab),
    jml_desa: cleanNumber(form.value.jml_desa),
    jml_desa_uci: cleanNumber(form.value.jml_desa_uci),
  };

  try {
    if (isEdit.value) {
      await api.put(`/uci/${form.value.id_desa}`, payload);
      success("Data Desa UCI berhasil diperbarui");
    } else {
      await api.post("/uci", payload);
      success("Data Desa UCI berhasil ditambahkan");
    }

    closeModal();
    await getRelasi();
    await getData();
  } catch (err) {
    console.error("Gagal menyimpan data Desa UCI:", err.response?.data || err);
    error("Gagal menyimpan data Desa UCI");
  }
};

const hapus = async (id) => {
  if (!id) {
    error("ID data tidak ditemukan");
    return;
  }

  confirmDelete("Hapus data Desa UCI?", async () => {
    try {
      await api.delete(`/uci/${id}`);
      success("Data Desa UCI berhasil dihapus");
      await getData();
    } catch (err) {
      console.error("Gagal menghapus data Desa UCI:", err.response?.data || err);
      error("Gagal menghapus data Desa UCI");
    }
  });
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
  margin: 0;
  font-size: 22px;
  color: #111827;
}
</style>
