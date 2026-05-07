<template>
  <router-view :key="$route.fullPath" />

  <AlertModal />
</template>

<script setup>
import AlertModal from "@/components/admin/AlertModal.vue";
</script>