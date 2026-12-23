<script setup>
import { router } from '@inertiajs/vue3';
import { onUnmounted } from 'vue';
import { Toaster } from 'vue-sonner';
import { toast } from '../lib';
import { theme } from '../theme';
import { tr } from '../i18n';

const off = [
    router.on('flash', (e) => e.detail.flash.message && toast(e.detail.flash.message, 'success', e.detail.flash.undo)),
    router.on('error', (e) => toast(Object.values(e.detail.errors).flat()[0], 'error')),
    router.on('networkError', () => toast(tr('Mất kết nối tới máy chủ. Thay đổi vừa rồi chưa được lưu.'), 'error')),
];
onUnmounted(() => off.forEach((f) => f()));
</script>

<template>
    <!-- Chặn pointerdown để bấm vào thông báo không bị tính là bấm ra ngoài và đóng hộp thoại đang mở. -->
    <div @pointerdown.stop>
        <Toaster position="top-right" :theme :container-aria-label="tr('Thông báo')" />
    </div>
</template>
