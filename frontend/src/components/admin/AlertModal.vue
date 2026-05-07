<template>
  <Teleport to="body">
    <div v-if="alertState.show" class="alert-overlay">
      <div class="alert-box">
        <div class="alert-icon" :class="alertState.type">
          <span v-if="alertState.type === 'success'">✓</span>
          <span v-else-if="alertState.type === 'error'">!</span>
          <span v-else-if="alertState.type === 'warning'">!</span>
          <span v-else-if="alertState.type === 'delete'">×</span>
          <span v-else>?</span>
        </div>

        <h3>{{ alertState.title }}</h3>

        <p>{{ alertState.message }}</p>

        <!-- TOMBOL HANYA MUNCUL UNTUK CONFIRM / DELETE -->
        <div v-if="alertState.showCancel || alertState.showConfirm" class="alert-actions">
          <button v-if="alertState.showCancel" class="btn-cancel" @click="closeAlert">
            {{ alertState.cancelText }}
          </button>

          <button
            v-if="alertState.showConfirm"
            class="btn-confirm"
            :class="alertState.type"
            @click="handleConfirm"
          >
            {{ alertState.confirmText }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import useAlert from "@/composables/useAlert";

const { alertState, closeAlert } = useAlert();

const handleConfirm = async () => {
  const callback = alertState.onConfirm;

  closeAlert();

  if (typeof callback === "function") {
    await callback();
  }
};
</script>

<style scoped>
.alert-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  padding: 20px;
}

.alert-box {
  width: 100%;
  max-width: 380px;
  background: white;
  border-radius: 18px;
  padding: 30px 24px;
  text-align: center;
  box-shadow: 0 24px 50px rgba(15, 23, 42, 0.22);
  animation: popIn 0.22s ease;
}

.alert-icon {
  width: 68px;
  height: 68px;
  margin: 0 auto 16px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 36px;
  font-weight: 800;
}

.alert-icon.success {
  background: #22c55e;
}

.alert-icon.error {
  background: #ef4444;
}

.alert-icon.warning {
  background: #f59e0b;
}

.alert-icon.info,
.alert-icon.confirm {
  background: #2563eb;
}

.alert-icon.delete {
  background: #dc2626;
}

.alert-box h3 {
  margin: 0 0 8px;
  font-size: 20px;
  font-weight: 700;
  color: #111827;
}

.alert-box p {
  margin: 0;
  font-size: 14px;
  color: #6b7280;
  line-height: 1.5;
}

.alert-actions {
  display: flex;
  justify-content: center;
  gap: 10px;
  margin-top: 24px;
}

.alert-actions button {
  min-width: 90px;
  border: none;
  border-radius: 10px;
  padding: 10px 16px;
  font-weight: 700;
  cursor: pointer;
  transition: 0.2s;
}

.btn-cancel {
  background: #e5e7eb;
  color: #374151;
}

.btn-cancel:hover {
  background: #d1d5db;
}

.btn-confirm {
  background: #2563eb;
  color: white;
}

.btn-confirm.delete {
  background: #dc2626;
}

.btn-confirm:hover {
  opacity: 0.9;
}

@keyframes popIn {
  from {
    opacity: 0;
    transform: scale(0.92);
  }

  to {
    opacity: 1;
    transform: scale(1);
  }
}
</style>
