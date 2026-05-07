<template>
  <div class="public-layout">
    <PublicNavbar />
    <main class="public-content">
      <router-view />
    </main>
    <PublicFooter />
  </div>
</template>

<script>
import PublicNavbar from "@/components/public/Navbar.vue";
import PublicFooter from "@/components/public/Footer.vue";

export default {
  name: "PublicLayout",
  components: {
    PublicNavbar,
    PublicFooter,
  },
};
</script>

<style scoped>
.public-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background: #f5f5f5;
}

.public-content {
  flex: 1;
  background: #f5f5f5;
  padding: 0 0 5px;
}
</style>