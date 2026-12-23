<script setup>
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { ref } from 'vue';
import { drawing, DRAWINGS } from '../lib';

/** Chọn một hình vẽ có sẵn, hoặc tải ảnh riêng. Nút mở đặt trong slot. */
defineProps({ kind: String, current: Number, label: String });
const emit = defineEmits(['pick', 'file']);
const open = ref(false);
const input = ref();
// Cắt vuông ở giữa và thu nhỏ ngay trên máy: ảnh chụp điện thoại vài MB vẫn gửi được, và vị trí chụp ghi trong ảnh không bị công khai.
const SIZE = 512;
const square = async (file) => {
    try {
        const image = await createImageBitmap(file);
        const side = Math.min(image.width, image.height);
        const canvas = Object.assign(document.createElement('canvas'), { width: Math.min(side, SIZE), height: Math.min(side, SIZE) });
        canvas.getContext('2d').drawImage(image, (image.width - side) / 2, (image.height - side) / 2, side, side, 0, 0, canvas.width, canvas.height);
        return await new Promise((resolve) => canvas.toBlob((blob) => resolve(blob ?? file), 'image/webp', 0.9));
    } catch {
        return file; // không phải ảnh đọc được: để máy chủ báo lỗi
    }
};
const upload = async (event) => {
    const [file] = event.target.files;
    event.target.value = '';
    if (file) done('file', await square(file));
};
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
                <button type="button" class="btn btn-outline btn-sm mt-2 w-full" @click="input.click()">{{ $t('Tải ảnh lên') }}</button>
                <input ref="input" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="upload" />
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
