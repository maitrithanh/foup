<script setup>
import { AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogOverlay, AlertDialogPortal, AlertDialogRoot, AlertDialogTitle } from 'reka-ui';
import { ref, watch } from 'vue';
import { confirmation } from '../lib';

const open = ref(false);
watch(confirmation, (c) => c && (open.value = true));
const answer = (yes) => {
    confirmation.value?.resolve(yes);
    open.value = false;
};
</script>

<template>
    <AlertDialogRoot :open="open" @update:open="$event || answer(false)">
        <AlertDialogPortal>
            <AlertDialogOverlay class="overlay" />
            <AlertDialogContent class="dialog max-w-sm! text-center">
                <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" class="mx-auto size-12" :class="confirmation.danger ? 'text-destructive' : 'text-warning'" aria-hidden="true">
                    <circle cx="32" cy="32" r="29" />
                    <g><path d="M32 18v18" /><path d="M32 45.5v.01" stroke-width="5" /></g>
                </svg>
                <AlertDialogTitle class="mt-4 text-lg font-semibold text-balance break-words">{{ confirmation.title }}</AlertDialogTitle>
                <AlertDialogDescription class="text-muted-foreground mt-1.5 text-balance">{{ confirmation.description }}</AlertDialogDescription>
                <div class="mt-6 grid grid-cols-2 gap-2">
                    <AlertDialogCancel class="btn btn-outline h-10">{{ $t('Huỷ') }}</AlertDialogCancel>
                    <!-- Nút thường: AlertDialogAction đóng hộp thoại (tức là trả lời "không") trước khi nhận cú bấm. -->
                    <button class="btn h-10" :class="confirmation.danger ? 'btn-destructive' : 'btn-primary'" @click="answer(true)">{{ confirmation.action }}</button>
                </div>
            </AlertDialogContent>
        </AlertDialogPortal>
    </AlertDialogRoot>
</template>
