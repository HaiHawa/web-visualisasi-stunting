<template>
  <div class="layout">
    <Sidebar />

    <div class="main">
      <Navbar />
      <div class="content">
        <router-view />
      </div>
    </div>

    <!-- MODAL ALERT GLOBAL -->
    <AlertModal />
  </div>
</template>

<script setup>
import Sidebar from "@/components/admin/Sidebar.vue";
import Navbar from "@/components/admin/Navbar.vue";
import AlertModal from "@/components/admin/AlertModal.vue";
</script>

<style scoped>
.layout {
  display: flex;
  height: 100vh;
}

.main {
  flex: 1;
  display: flex;
  flex-direction: column;
  background: #f3f4f6;
}

.content {
  padding: 20px;
  overflow-y: auto;
}
</style>
