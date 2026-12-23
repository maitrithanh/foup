<script setup>
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({ status: Number });
const text = computed(() => ({
    403: ['Bạn không có quyền làm việc này', 'Nhờ quản trị workspace đổi vai trò cho bạn nếu cần.'],
    404: ['Không tìm thấy trang', 'Liên kết đã hết hạn, nội dung đã bị xoá, hoặc bạn chưa được thêm vào đây.'],
    429: ['Thử lại quá nhiều lần', 'Chờ một phút rồi thử lại.'],
    503: ['Đang bảo trì', 'Hãy quay lại sau ít phút.'],
}[props.status] ?? ['Máy chủ gặp lỗi', 'Thay đổi vừa rồi có thể chưa được lưu. Hãy tải lại trang và thử lại.']));
</script>

<template>
    <Head :title="text[0]" />
    <main class="flex min-h-dvh flex-col items-center justify-center px-4 text-center">
        <h1>{{ text[0] }}</h1>
        <p class="text-muted-foreground mt-2 max-w-sm">{{ text[1] }}</p>
        <a href="/" class="btn btn-primary mt-6">Về trang chính</a>
    </main>
</template>
