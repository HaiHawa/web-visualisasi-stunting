<template>
  <div class="auth-container">
    <!-- LEFT -->
    <div class="left">
      <!-- LOGO -->
      <div class="logo">
        <img src="@/assets/logo.png" />
        <span>Stunting</span>
      </div>

      <!-- CARD -->
      <div class="card">
        <h1>Log in</h1>
        <p>Hai! Selamat datang kembali.</p>

        <!-- EMAIL / USERNAME -->
        <div class="input-group">
          <input
            ref="emailInput"
            v-model="form.email"
            placeholder="Masukkan username atau email Anda"
            @keydown.enter.prevent="focusPassword"
            @keydown.tab.prevent="focusEmail"
          />
        </div>

        <!-- PASSWORD -->
        <div class="input-group">
          <input
            ref="passwordInput"
            v-model="form.password"
            :type="showPassword ? 'text' : 'password'"
            placeholder="Masukkan Password Anda"
            @keydown.enter.prevent="handleLogin"
            @keydown.tab.prevent="focusEmail"
          />

          <span class="eye" @click="showPassword = !showPassword">
            <Eye v-if="!showPassword" size="20" />
            <EyeOff v-else size="20" />
          </span>
        </div>

        <button :disabled="loading" @click="handleLogin">
          {{ loading ? "Loading..." : "Login" }}
        </button>

        <p class="switch">
          Belum punya akun?
          <span @click="goRegister">Register</span>
        </p>
      </div>
    </div>

    <!-- RIGHT -->
    <div class="right">
      <img class="bg-icon" src="@/assets/icon.png" />
      <img class="kids" src="@/assets/kids.png" />
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, nextTick } from "vue";
import { useRouter } from "vue-router";
import { Eye, EyeOff } from "lucide-vue-next";
import useAlert from "@/composables/useAlert";

const router = useRouter();

const { success, error, warning } = useAlert();

const form = ref({
  email: "",
  password: "",
});

const loading = ref(false);
const showPassword = ref(false);

const emailInput = ref(null);
const passwordInput = ref(null);

const focusEmail = () => {
  emailInput.value?.focus();
};

const focusPassword = () => {
  passwordInput.value?.focus();
};

/* FOKUS OTOMATIS SAAT HALAMAN LOGIN DIBUKA */
onMounted(async () => {
  await nextTick();

  setTimeout(() => {
    focusEmail();
  }, 100);
});

const validasiForm = () => {
  if (!form.value.email.trim()) {
    warning("Username atau email wajib diisi");
    focusEmail();
    return false;
  }

  if (!form.value.password.trim()) {
    warning("Password wajib diisi");
    focusPassword();
    return false;
  }

  return true;
};

const handleLogin = async () => {
  if (loading.value) return;

  if (!validasiForm()) return;

  try {
    loading.value = true;

    const res = await fetch("http://127.0.0.1:8000/api/login", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(form.value),
    });

    const data = await res.json();

    if (!res.ok) {
      error(data.message || "Login gagal");
      return;
    }

    localStorage.setItem("token", data.token);

    if (data.user) {
      localStorage.setItem("user", JSON.stringify(data.user));
    }

    success("Login berhasil!");

    setTimeout(() => {
      router.push("/admin/dashboard");
    }, 1000);
  } catch (err) {
    console.error("Login error:", err);
    error("Server error!");
  } finally {
    loading.value = false;
  }
};

const goRegister = () => {
  router.push("/admin/register");
};
</script>

<style scoped>
.auth-container {
  display: flex;
  height: 100vh;
}

/* LEFT */
.left {
  width: 50%;
  background: #043873;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  position: relative;
}

.logo {
  position: absolute;
  top: 30px;
  left: 40px;
  display: flex;
  align-items: center;
  gap: 10px;
  color: white;
  font-weight: bold;
  font-size: 22px;
}

.logo img {
  width: 45px;
}

/* CARD */
.card {
  background: #ffffff;
  padding: 50px;
  border-radius: 20px;
  width: 400px;
  text-align: center;
  color: black;
}

.card h1 {
  margin-bottom: 10px;
}

.card p {
  margin-bottom: 20px;
  color: #555;
}

/* BUTTON */
button {
  width: 100%;
  padding: 14px;
  background: #0b3c74;
  color: white;
  border: none;
  border-radius: 10px;
  cursor: pointer;
  margin-top: 10px;
  font-weight: 600;
  transition: 0.2s;
}

button:hover {
  background: #082f5c;
}

button:disabled {
  background: #9ca3af;
  cursor: not-allowed;
}

/* SWITCH */
.switch {
  margin-top: 20px;
  text-align: center;
}

.switch span {
  color: #2563eb;
  cursor: pointer;
  font-weight: 600;
}

/* RIGHT */
.right {
  width: 50%;
  background: #eaeaea;
  position: relative;
  overflow: hidden;
}

.bg-icon {
  position: absolute;
  top: 50px;
  left: 50%;
  transform: translateX(-50%);
  width: 70%;
  opacity: 0.3;
  z-index: 1;
}

.kids {
  position: absolute;
  bottom: 0;
  left: 50%;
  transform: translateX(-50%);
  width: 60%;
  z-index: 2;
}

.input-group {
  position: relative;
  width: 100%;
  margin-bottom: 20px;
}

.input-group input {
  width: 100%;
  padding: 14px 45px 14px 15px;
  border-radius: 10px;
  border: 1px solid #ccc;
  outline: none;
  transition: 0.2s;
  font-size: 14px;
}

/* focus effect */
.input-group input:focus {
  border-color: #0b3c74;
  box-shadow: 0 0 0 2px rgba(11, 60, 116, 0.1);
}

.eye {
  position: absolute;
  right: 15px;
  top: 60%;
  transform: translateY(-50%);
  cursor: pointer;
  color: #666;
}

.eye:hover {
  color: #0b3c74;
}

@media (max-width: 900px) {
  .auth-container {
    flex-direction: column;
  }

  .right {
    display: none;
  }

  .left {
    width: 100%;
    height: 100vh;
  }

  .card {
    width: 90%;
    max-width: 400px;
    padding: 35px 25px;
  }

  .logo {
    left: 25px;
  }
}
</style>
