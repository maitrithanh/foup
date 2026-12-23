<script setup>
import { FileText, X } from '@lucide/vue';
import { fileSize } from '../lib';

/** Tệp đã tải lên. Ảnh hiện hình thu nhỏ; canDelete(file) quyết định có nút xoá hay không. */
defineProps({ files: Array, canDelete: { type: Function, default: () => false } });
defineEmits(['remove']);
</script>

<template>
    <ul class="flex flex-wrap gap-2">
        <li v-for="f in files" :key="f.id" class="group/file relative max-w-full">
            <a :href="f.url" target="_blank" class="bg-background hover:border-ring flex h-12 max-w-60 items-center gap-2 overflow-hidden rounded-lg border pr-3" :title="f.name">
                <img v-if="f.image" :src="f.url" alt="" loading="lazy" class="size-12 shrink-0 object-cover" />
                <span v-else class="bg-muted text-muted-foreground grid size-12 shrink-0 place-items-center"><FileText class="size-5" aria-hidden="true" /></span>
                <span class="min-w-0"><span class="block truncate text-[0.8125rem] font-medium">{{ f.name }}</span><span class="text-muted-foreground block text-xs">{{ fileSize(f.size) }}</span></span>
            </a>
            <button v-if="canDelete(f)" type="button" class="bg-background text-muted-foreground hover:text-destructive absolute -top-1.5 -right-1.5 grid size-5 place-items-center rounded-full border opacity-0 group-hover/file:opacity-100 focus-visible:opacity-100 pointer-coarse:size-7 pointer-coarse:opacity-100" :aria-label="$t('Xoá :name', { name: f.name })" :title="$t('Xoá tệp')" @click="$emit('remove', f)"><X class="size-3" /></button>
        </li>
    </ul>
</template>
