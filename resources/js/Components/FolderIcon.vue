<script setup>
import { FOLDER_COLORS, FOLDER_ICONS, folderColor } from '../folderIcons';
/** preview: ảnh vừa chọn nhưng chưa lưu. */
defineProps({ folder: Object, preview: String });
</script>

<template>
    <img v-if="preview || folder.icon?.includes('/')" :src="preview || `/storage/${folder.icon}`" alt="" class="shrink-0 rounded object-cover" />
    <span v-else class="grid shrink-0 place-items-center rounded font-semibold text-white" :class="FOLDER_COLORS[folderColor(folder)][1]" aria-hidden="true">
        <svg v-if="FOLDER_ICONS[folder.icon]" viewBox="0 0 24 24" fill="currentColor" class="size-2/3!"><path :d="FOLDER_ICONS[folder.icon][1]" /></svg>
        <template v-else>{{ [...(folder.name || '?')][0].toUpperCase() }}</template>
    </span>
</template>
