import { ref, computed } from "vue";

export default function usePagination(dataRef, perPage = 5) {
  const currentPage = ref(1);

  const paginatedData = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return dataRef.value.slice(start, start + perPage);
  });

  const totalPage = computed(() => {
    return Math.ceil(dataRef.value.length / perPage);
  });

  const next = () => {
    if (currentPage.value < totalPage.value) currentPage.value++;
  };

  const prev = () => {
    if (currentPage.value > 1) currentPage.value--;
  };

  return {
    currentPage,
    paginatedData,
    totalPage,
    next,
    prev,
  };
}