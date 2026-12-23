import { ref, watch } from 'vue';

/** Kiểu xem việc, nhớ theo trình duyệt và dùng chung giữa header và trang dự án. */
export const view = ref(localStorage.getItem('view') === 'board' ? 'board' : 'list');
watch(view, (v) => localStorage.setItem('view', v));
