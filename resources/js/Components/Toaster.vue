<script setup>
import { router } from '@inertiajs/vue3';
import { CircleCheck, CircleX, X } from '@lucide/vue';
import { onUnmounted } from 'vue';
import { dismiss, toast, toasts } from '../lib';
import { tr } from '../i18n';

const off = [
    router.on('flash', (e) => e.detail.flash.message && toast(e.detail.flash.message)),
    router.on('error', (e) => toast(Object.values(e.detail.errors).flat()[0], 'error')),
    router.on('networkError', () => toast(tr('Mất kết nối tới máy chủ. Thay đổi vừa rồi chưa được lưu.'), 'error')),
];
onUnmounted(() => off.forEach((f) => f()));
</script>

<template>
    <!-- Ngang header, bên trái các nút ở góc, để không che nút nào. -->
    <TransitionGroup tag="div" name="toast" role="status" aria-live="polite" class="pointer-events-none fixed inset-x-4 top-18 z-60 flex flex-col items-end gap-2 lg:top-3.5 lg:right-28">
        <div v-for="t in toasts" :key="t.id" class="bg-popover pointer-events-auto flex w-full items-start gap-2.5 rounded-xl border py-3 pr-2 pl-3.5 sm:w-auto sm:max-w-md">
            <component :is="t.type === 'error' ? CircleX : CircleCheck" class="mt-px size-4.5 shrink-0" :class="t.type === 'error' ? 'text-destructive' : 'text-success'" aria-hidden="true" />
            <p class="min-w-0 flex-1 font-medium break-words">{{ t.message }}</p>
            <button class="text-muted-foreground hover:text-foreground -my-0.5 p-1" :aria-label="$t('Đóng thông báo')" @click="dismiss(t.id)"><X class="size-3.5" /></button>
        </div>
    </TransitionGroup>
</template>
