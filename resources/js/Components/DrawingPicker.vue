<script setup>
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { ref } from 'vue';
import { drawing, DRAWINGS } from '../lib';

/** Chọn một hình vẽ có sẵn; khi `upload` bật thì tải được ảnh riêng. Nút mở đặt trong slot. */
defineProps({ kind: String, current: Number, upload: Boolean, label: String });
const emit = defineEmits(['pick', 'file']);
const open = ref(false);
const input = ref();
const done = (event, value) => {
    open.value = false;
    emit(event, value);
};
</script>

<template>
    <PopoverRoot v-model:open="open">
        <PopoverTrigger class="btn btn-outline"><slot /></PopoverTrigger>
        <PopoverPortal>
            <PopoverContent align="start" :side-offset="4" class="menu p-2" :aria-label="label">
                <div class="grid grid-cols-4 gap-1">
                    <button
                        v-for="n in DRAWINGS" :key="n" type="button" class="hover:bg-muted rounded-lg p-1.5" :class="{ 'bg-primary/10 ring-primary ring-2': n === current }"
                        :aria-label="$t('Hình :n', { n })" :aria-pressed="n === current" @click="done('pick', n)"
                    ><img :src="drawing(kind, n)" alt="" class="size-11 rounded-full object-cover" /></button>
                </div>
                <template v-if="upload">
                    <button type="button" class="btn btn-ghost btn-sm mt-2 w-full" @click="input.click()">{{ $t('Tải ảnh lên') }}</button>
                    <input ref="input" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="$event.target.files[0] && done('file', $event.target.files[0])" />
                </template>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
