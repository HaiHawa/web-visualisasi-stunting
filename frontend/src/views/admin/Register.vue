<template>
  <div class="auth-container">
    <!-- LEFT IMAGE -->
    <div class="right">
      <img class="bg-icon" src="@/assets/icon.png" />
      <img class="kids" src="@/assets/kids.png" />
    </div>

    <!-- RIGHT FORM -->
    <div class="left">
      <div class="logo">
        <img src="@/assets/logo.png" />
        <span>Stunting</span>
      </div>

      <div class="card">
        <h1>Register</h1>
        <p>Senang bertemu Anda! Yuk, buat akun sebentar.</p>

        <!-- USERNAME -->
        <div class="input-group">
          <input
            ref="nameInput"
            v-model="form.name"
            placeholder="Masukkan username anda *"
            @keydown.enter.prevent="focusEmail"
            @keydown.tab.prevent="focusPassword"
          />
        </div>

        <!-- EMAIL -->
        <div class="input-group">
          <input
            ref="emailInput"
            v-model="form.email"
            type="email"
            placeholder="Masukkan email anda *"
            @keydown.enter.prevent="focusPassword"
            @keydown.tab.prevent="focusName"
          />
        </div>

        <!-- PASSWORD -->
        <div class="input-group">
          <input
            ref="passwordInput"
            v-model="form.password"
            :type="showPassword ? 'text' : 'password'"
            placeholder="Masukkan password minimal 6 karakter *"
            @keydown.enter.prevent="handleRegister"
            @keydown.tab.prevent="focusEmail"
          />

          <span class="eye" @click="showPassword = !showPassword">
            <Eye v-if="!showPassword" size="20" />
            <EyeOff v-else size="20" />
          </span>
        </div>

        <button :disabled="loading" @click="handleRegister">
          {{ loading ? "Memproses..." : "Daftar" }}
        </button>

        <p class="switch">
          Sudah punya akun?
          <span @click="goLogin">Log in</span>
        </p>
      </div>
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
  name: "",
  email: "",
  password: "",
});

const loading = ref(false);
const showPassword = ref(false);

const nameInput = ref(null);
const emailInput = ref(null);
const passwordInput = ref(null);

const focusName = () => {
  nameInput.value?.focus();
};

const focusEmail = () => {
  emailInput.value?.focus();
};

const focusPassword = () => {
  passwordInput.value?.focus();
};

onMounted(async () => {
  await nextTick();

  setTimeout(() => {
    focusName();
  }, 100);
});

const validasiForm = () => {
  if (!form.value.name.trim()) {
    warning("Username wajib diisi");
    focusName();
    return false;
  }

  if (!form.value.email.trim()) {
    warning("Email wajib diisi");
    focusEmail();
    return false;
  }

  if (!form.value.password.trim()) {
    warning("Password wajib diisi");
    focusPassword();
    return false;
  }

  if (form.value.password.length < 6) {
    warning("Password minimal 6 karakter");
    focusPassword();
    return false;
  }

  return true;
};

const handleRegister = async () => {
  if (loading.value) return;

  if (!validasiForm()) return;

  try {
    loading.value = true;

    const res = await fetch("http://127.0.0.1:8000/api/register", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(form.value),
    });

    const data = await res.json();

    if (!res.ok) {
      error(data.message || "Register gagal");
      return;
    }

    success("Register berhasil!");

    setTimeout(() => {
      router.push("/admin/login");
    }, 800);
  } catch (err) {
    console.error("Register error:", err);
    error("Server error!");
  } finally {
    loading.value = false;
  }
};

const goLogin = () => {
  router.push("/admin/login");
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
  top: 10px;
  right: 40px;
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
  width: 450px;
  text-align: center;
  color: black;
  margin-top: 10%;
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

.input-group input::placeholder {
  color: #9ca3af;
}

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
    max-width: 450px;
    padding: 35px 25px;
  }

  .logo {
    right: 25px;
  }
}
</style>