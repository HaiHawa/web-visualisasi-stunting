<template>
  <div class="container">
    <!-- HEADER -->
    <div class="header">
      <h1>Data Tahun</h1>
      <button class="btn-primary" @click="openModal">+ Tambah Data</button>
    </div>

    <!-- TABLE -->
    <div class="table-card">
      <table class="admin-table">
        <thead>
          <tr>
            <th class="text-center">No</th>
            <th class="text-center">Tahun</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="(item, index) in filteredData" :key="item.id_tahun">
            <td class="text-center">{{ index + 1 }}</td>

            <td class="text-center fw-medium">
              {{ item.tahun }}
            </td>

            <td class="text-center">
              <div class="action-icon">
                <button class="icon-btn edit" @click="editData(item)">
                  <Pencil size="18" />
                </button>

                <button class="icon-btn delete" @click="deleteData(item.id_tahun)">
                  <Trash2 size="18" />
                </button>
              </div>
            </td>
          </tr>

          <tr v-if="filteredData.length === 0">
            <td colspan="3" class="empty">Tidak ada data</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- MODAL GLOBAL -->
    <BaseModal
      :show="showModal"
      :title="isEdit ? 'Edit Tahun' : 'Tambah Tahun'"
      @close="closeModal"
      @save="saveData"
    >
      <input v-model="form.tahun" type="number" placeholder="Masukkan tahun, contoh: 2024" />
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import api from "@/services/api";
import useAlert from "@/composables/useAlert";
import BaseModal from "@/components/admin/BaseModal.vue";
import { Pencil, Trash2 } from "lucide-vue-next";

const data = ref([]);
const showModal = ref(false);
const isEdit = ref(false);
const searchKeyword = ref("");

const { success, error, confirmDelete } = useAlert();

const form = ref({
  id_tahun: null,
  tahun: "",
});

/* FILTER SEARCH */
const filteredData = computed(() => {
  const keyword = searchKeyword.value.toLowerCase();

  if (!keyword) {
    return data.value;
  }

  return data.value.filter((item) => String(item.tahun).toLowerCase().includes(keyword));
});

/* MENERIMA KEYWORD DARI NAVBAR */
const handleGlobalSearch = (event) => {
  searchKeyword.value = event.detail;
};

const getData = async () => {
  try {
    const res = await api.get("/tahun");
    data.value = res.data;
  } catch (err) {
    console.error("Gagal mengambil data tahun:", err.response?.data || err);
    error("Gagal mengambil data tahun");
  }
};

const openModal = () => {
  isEdit.value = false;

  form.value = {
    id_tahun: null,
    tahun: "",
  };

  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
};

const editData = (item) => {
  isEdit.value = true;

  form.value = {
    id_tahun: item.id_tahun,
    tahun: item.tahun,
  };

  showModal.value = true;
};

const validasiForm = () => {
  if (!form.value.tahun) {
    error("Tahun wajib diisi");
    return false;
  }

  const tahunValue = Number(form.value.tahun);

  if (!Number.isInteger(tahunValue)) {
    error("Tahun harus berupa angka");
    return false;
  }

  if (String(tahunValue).length !== 4) {
    error("Tahun harus terdiri dari 4 digit, contoh: 2024");
    return false;
  }

  if (tahunValue < 1900 || tahunValue > 2100) {
    error("Tahun tidak valid");
    return false;
  }

  return true;
};

const saveData = async () => {
  if (!validasiForm()) return;

  const payload = {
    tahun: Number(form.value.tahun),
  };

  try {
    if (isEdit.value) {
      await api.put(`/tahun/${form.value.id_tahun}`, payload);
      success("Data tahun berhasil diperbarui");
    } else {
      await api.post("/tahun", payload);
      success("Data tahun berhasil ditambahkan");
    }

    closeModal();
    await getData();
  } catch (err) {
    console.error("Gagal menyimpan data tahun:", err.response?.data || err);

    if (err.response?.status === 422) {
      error("Tahun sudah ada atau input tidak valid");
    } else {
      error("Gagal menyimpan data tahun");
    }
  }
};

const deleteData = async (id) => {
  if (!id) {
    error("ID data tidak ditemukan");
    return;
  }

  confirmDelete("Hapus data tahun? Data terkait tahun ini juga bisa ikut terhapus.", async () => {
    try {
      await api.delete(`/tahun/${id}`);
      success("Data tahun berhasil dihapus");
      await getData();
    } catch (err) {
      console.error("Gagal menghapus data tahun:", err.response?.data || err);
      error("Gagal menghapus data tahun");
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

.table-card {
  width: 100%;
  overflow-x: auto;
}

.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

h1 {
  font-size: 22px;
  font-weight: 600;
  color: #111827;
  margin: 0;
}
</style>
