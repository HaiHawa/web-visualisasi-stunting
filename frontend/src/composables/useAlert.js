import { reactive } from "vue";

const alertState = reactive({
  show: false,
  type: "success",
  title: "",
  message: "",
  showCancel: false,
  showConfirm: false,
  confirmText: "OK",
  cancelText: "Batal",
  onConfirm: null,
  autoClose: true,
  duration: 1400,
});

let timer = null;

const closeAlert = () => {
  alertState.show = false;
  alertState.onConfirm = null;

  if (timer) {
    clearTimeout(timer);
    timer = null;
  }
};

const openAlert = ({
  type = "success",
  title = "",
  message = "",
  showCancel = false,
  showConfirm = false,
  confirmText = "OK",
  cancelText = "Batal",
  onConfirm = null,
  autoClose = true,
  duration = 1400,
}) => {
  if (timer) {
    clearTimeout(timer);
    timer = null;
  }

  alertState.show = true;
  alertState.type = type;
  alertState.title = title;
  alertState.message = message;
  alertState.showCancel = showCancel;
  alertState.showConfirm = showConfirm;
  alertState.confirmText = confirmText;
  alertState.cancelText = cancelText;
  alertState.onConfirm = onConfirm;
  alertState.autoClose = autoClose;
  alertState.duration = duration;

  if (autoClose) {
    timer = setTimeout(() => {
      const callback = alertState.onConfirm;

      closeAlert();

      if (typeof callback === "function") {
        callback();
      }
    }, duration);
  }
};

export default function useAlert() {
  const success = (message = "Berhasil", onDone = null, duration = 1400) => {
    openAlert({
      type: "success",
      title: "Berhasil",
      message,
      showCancel: false,
      showConfirm: false,
      autoClose: true,
      duration,
      onConfirm: onDone,
    });
  };

  const error = (message = "Terjadi kesalahan", onDone = null, duration = 1600) => {
    openAlert({
      type: "error",
      title: "Gagal",
      message,
      showCancel: false,
      showConfirm: false,
      autoClose: true,
      duration,
      onConfirm: onDone,
    });
  };

  const warning = (message = "Perhatian", onDone = null, duration = 1600) => {
    openAlert({
      type: "warning",
      title: "Peringatan",
      message,
      showCancel: false,
      showConfirm: false,
      autoClose: true,
      duration,
      onConfirm: onDone,
    });
  };

  const info = (message = "Informasi", onDone = null, duration = 1400) => {
    openAlert({
      type: "info",
      title: "Informasi",
      message,
      showCancel: false,
      showConfirm: false,
      autoClose: true,
      duration,
      onConfirm: onDone,
    });
  };

  const confirm = (message = "Apakah Anda yakin?", onConfirm = null) => {
    openAlert({
      type: "confirm",
      title: "Konfirmasi",
      message,
      showCancel: true,
      showConfirm: true,
      confirmText: "Ya",
      cancelText: "Batal",
      autoClose: false,
      onConfirm,
    });
  };

  const confirmDelete = (message = "Yakin ingin menghapus data ini?", onConfirm = null) => {
    openAlert({
      type: "delete",
      title: "Hapus Data",
      message,
      showCancel: true,
      showConfirm: true,
      confirmText: "Hapus",
      cancelText: "Batal",
      autoClose: false,
      onConfirm,
    });
  };

  return {
    alertState,
    closeAlert,
    success,
    error,
    warning,
    info,
    confirm,
    confirmDelete,
  };
}
