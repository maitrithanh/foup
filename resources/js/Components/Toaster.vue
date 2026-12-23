<script setup>
import { router } from '@inertiajs/vue3';
import { CircleCheck, CircleX, X } from '@lucide/vue';
import { onUnmounted } from 'vue';
import { Toaster } from 'vue-sonner';
import { toast } from '../lib';
import { tr } from '../i18n';

const off = [
    router.on('flash', (e) => e.detail.flash.message && toast(e.detail.flash.message)),
    router.on('error', (e) => toast(Object.values(e.detail.errors).flat()[0], 'error')),
    router.on('networkError', () => toast(tr('Mất kết nối tới máy chủ. Thay đổi vừa rồi chưa được lưu.'), 'error')),
];
onUnmounted(() => off.forEach((f) => f()));
</script>

<template>
    <!-- Chặn pointerdown để bấm vào thông báo không bị tính là bấm ra ngoài và đóng hộp thoại đang mở. Màu và vị trí ở app.css. -->
    <div @pointerdown.stop>
        <Toaster
            position="top-right"
            close-button
            expand
            :offset="{ top: 'var(--toast-top)', right: 16 }"
            :mobile-offset="{ top: 68, left: 16, right: 16 }"
            :container-aria-label="tr('Thông báo')"
            :toast-options="{ closeButtonAriaLabel: tr('Đóng thông báo') }"
        >
            <template #success-icon><CircleCheck class="text-success size-4.5" /></template>
            <template #error-icon><CircleX class="text-destructive size-4.5" /></template>
            <template #close-icon><X class="size-3" /></template>
        </Toaster>
    </div>
</template>
