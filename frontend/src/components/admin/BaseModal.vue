<template>
  <div v-if="show" class="modal">
    <div class="modal-box">
      <div class="modal-header">
        <h3>{{ title }}</h3>
        <button class="close-btn" type="button" @click="$emit('close')">×</button>
      </div>

      <div class="modal-body">
        <slot />
      </div>

      <div class="modal-action">
        <button
          ref="saveButton"
          class="btn-primary modal-btn"
          type="button"
          @keydown.enter.prevent="$emit('save')"
          @keydown.tab.prevent="focusLastField"
          @click="$emit('save')"
        >
          Simpan
        </button>

        <button
          ref="cancelButton"
          class="btn-secondary modal-btn"
          type="button"
          @click="$emit('close')"
        >
          Batal
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, nextTick } from "vue";

defineProps({
  show: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: "Form Data",
  },
});

defineEmits(["close", "save"]);

const saveButton = ref(null);
const cancelButton = ref(null);

const focusSaveButton = async () => {
  await nextTick();

  setTimeout(() => {
    saveButton.value?.focus();
  }, 50);
};

const focusCancelButton = async () => {
  await nextTick();

  setTimeout(() => {
    cancelButton.value?.focus();
  }, 50);
};

const focusLastField = async () => {
  await nextTick();

  setTimeout(() => {
    const fields = document.querySelectorAll(
      ".modal-body input, .modal-body select, .modal-body textarea",
    );

    const lastField = fields[fields.length - 1];

    if (lastField) {
      lastField.focus();
    }
  }, 50);
};

defineExpose({
  focusSaveButton,
  focusCancelButton,
  focusLastField,
});
</script>

<style scoped>
.modal {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 3000;
}

.modal-box {
  width: 430px;
  max-width: calc(100% - 30px);
  background: white;
  padding: 22px;
  border-radius: 14px;
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.25);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.modal-header h3 {
  margin: 0;
  font-size: 18px;
  color: #111827;
}

.close-btn {
  border: none;
  background: transparent;
  font-size: 24px;
  cursor: pointer;
  color: #6b7280;
  border-radius: 8px;
  transition: all 0.2s ease;
}

.close-btn:hover {
  background: #f3f4f6;
}

.close-btn:focus,
.close-btn:focus-visible {
  outline: none;
  box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.18);
  background: #eff6ff;
}

.modal-body :deep(input),
.modal-body :deep(select),
.modal-body :deep(textarea) {
  width: 100%;
  padding: 10px 12px;
  margin-bottom: 12px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  outline: none;
  transition: all 0.2s ease;
}

.modal-body :deep(input:focus),
.modal-body :deep(select:focus),
.modal-body :deep(textarea:focus) {
  border-color: #2563eb;
  box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
}

/* ACTION */
.modal-action {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

/* BUTTON DASAR */
.modal-btn {
  min-width: 110px;
  padding: 11px 18px;
  border: none;
  border-radius: 12px;
  font-weight: 700;
  font-size: 15px;
  cursor: pointer;
  transition:
    transform 0.18s ease,
    box-shadow 0.18s ease,
    background 0.18s ease,
    opacity 0.18s ease;
}

/* SIMPAN */
.btn-primary {
  background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
  color: white;
}

.btn-primary:hover {
  transform: translateY(-1px);
  box-shadow: 0 10px 20px rgba(37, 99, 235, 0.3);
}

/* SAAT FOKUS -> LEBIH TIMBUL */
.btn-primary:focus,
.btn-primary:focus-visible {
  outline: none;
  transform: translateY(-3px) scale(1.03);
}

/* BATAL */
.btn-secondary {
  background: #e5e7eb;
  color: #111827;
  box-shadow: 0 4px 10px rgba(107, 114, 128, 0.15);
}

.btn-secondary:hover {
  transform: translateY(-1px);
  box-shadow: 0 8px 16px rgba(107, 114, 128, 0.2);
}

.btn-secondary:focus,
.btn-secondary:focus-visible {
  outline: none;
  transform: translateY(-3px) scale(1.03);
}
</style>
