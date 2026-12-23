<script setup>
import { FOLDER_COLORS } from '../folderIcons';
defineProps({ label: Object });
</script>

<template>
    <span class="inline-flex max-w-40 min-w-0 items-center gap-1.5 rounded-full border px-2 text-xs/5 font-normal"><span class="size-2 shrink-0 rounded-full" :class="FOLDER_COLORS[label.color][1]" /><span class="truncate">{{ label.name }}</span></span>
</template>
