<template>
  <div class="container">
    <!-- HEADER -->
    <div class="header">
      <h1>Data Kabupaten/Kota</h1>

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
            <th>Nama</th>
            <th class="text-center">Jumlah Desa</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="(item, i) in paginatedData" :key="item.id_kab">
            <td class="text-center">{{ (currentPage - 1) * 10 + i + 1 }}</td>
            <td>{{ item.nama_kabkota }}</td>
            <td class="text-center">{{ formatNumber(item.jml_desa) }}</td>

            <td class="text-center">
              <div class="action-icon">
                <button class="icon-btn edit" @click="editData(item)">
                  <Pencil size="18" />
                </button>

                <button class="icon-btn delete" @click="hapus(item.id_kab)">
                  <Trash2 size="18" />
                </button>
              </div>
            </td>
          </tr>

          <tr v-if="paginatedData.length === 0">
            <td colspan="4" class="empty">Tidak ada data</td>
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
      :title="isEdit ? 'Edit Kabupaten/Kota' : 'Tambah Kabupaten/Kota'"
      @close="closeModal"
      @save="simpan"
    >
      <input
        v-model="form.nama_kabkota"
        :ref="(el) => setFieldRef(el, 0)"
        type="text"
        placeholder="Nama Kabupaten/Kota, contoh: Kabupaten Pacitan"
        @keydown.enter.prevent="focusField(1)"
        @keydown.tab.prevent="focusSaveButton"
      />

      <input
        v-model="form.jml_desa"
        :ref="(el) => setFieldRef(el, 1)"
        type="text"
        inputmode="numeric"
        placeholder="Jumlah Desa, contoh: 24"
        @keydown.enter.prevent="focusSaveButton"
        @keydown.tab.prevent="focusField(0)"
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
const searchKeyword = ref("");

const showModal = ref(false);
const isEdit = ref(false);

const { success, error, confirmDelete } = useAlert();

const form = ref({
  id_kab: null,
  nama_kabkota: "",
  jml_desa: "",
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

/* ================= FILTER SEARCH ================= */

const filteredData = computed(() => {
  const keyword = searchKeyword.value.toLowerCase();

  if (!keyword) {
    return data.value;
  }

  return data.value.filter((item) => {
    const nama = String(item.nama_kabkota || "").toLowerCase();
    const jumlahDesa = String(item.jml_desa || "").toLowerCase();
    const jumlahDesaFormat = formatNumber(item.jml_desa).toLowerCase();

    return (
      nama.includes(keyword) || jumlahDesa.includes(keyword) || jumlahDesaFormat.includes(keyword)
    );
  });
});

/* PAGINATION MENGGUNAKAN DATA HASIL FILTER */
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

const exportExcel = async () => {
  const exportData = filteredData.value.map((item, index) => ({
    No: index + 1,
    "Kabupaten/Kota": item.nama_kabkota || "",
    "Jumlah Desa": item.jml_desa || "",
  }));

  await exportToExcel(exportData, "data-kabupaten-kota.xlsx", "Kabupaten Kota");
};

const getData = async () => {
  try {
    const res = await api.get("/kabupaten");
    data.value = res.data;
  } catch (err) {
    console.error("Gagal mengambil data kabupaten/kota:", err.response?.data || err);
    error("Gagal mengambil data kabupaten/kota");
  }
};

const openModal = () => {
  isEdit.value = false;

  form.value = {
    id_kab: null,
    nama_kabkota: "",
    jml_desa: "",
  };

  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
};

const editData = (item) => {
  isEdit.value = true;

  form.value = {
    id_kab: item.id_kab,
    nama_kabkota: item.nama_kabkota,
    jml_desa: formatNumber(item.jml_desa),
  };

  showModal.value = true;
};

const validasiForm = () => {
  if (!form.value.nama_kabkota || !form.value.nama_kabkota.trim()) {
    error("Nama kabupaten/kota wajib diisi");
    focusField(0);
    return false;
  }

  if (form.value.jml_desa === "" || cleanNumber(form.value.jml_desa) < 0) {
    error("Jumlah desa wajib diisi dan tidak boleh negatif");
    focusField(1);
    return false;
  }

  return true;
};

const simpan = async () => {
  if (!validasiForm()) return;

  const payload = {
    nama_kabkota: form.value.nama_kabkota.trim(),
    jml_desa: cleanNumber(form.value.jml_desa),
  };

  try {
    if (isEdit.value) {
      await api.put(`/kabupaten/${form.value.id_kab}`, payload);
      success("Data kabupaten/kota berhasil diperbarui");
    } else {
      await api.post("/kabupaten", payload);
      success("Data kabupaten/kota berhasil ditambahkan");
    }

    closeModal();
    await getData();
  } catch (err) {
    console.error("Gagal menyimpan data kabupaten/kota:", err.response?.data || err);
    error("Gagal menyimpan data kabupaten/kota");
  }
};

const hapus = async (id) => {
  if (!id) {
    error("ID data tidak ditemukan");
    return;
  }

  confirmDelete("Hapus data kabupaten/kota?", async () => {
    try {
      await api.delete(`/kabupaten/${id}`);
      success("Data kabupaten/kota berhasil dihapus");
      await getData();
    } catch (err) {
      console.error("Gagal menghapus data kabupaten/kota:", err.response?.data || err);
      error("Gagal menghapus data kabupaten/kota");
    }
  });
};

onMounted(() => {
  getData();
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
  margin-bottom: 20px;
}

h1 {
  margin: 0;
  font-size: 22px;
  color: #111827;
}
</style>
