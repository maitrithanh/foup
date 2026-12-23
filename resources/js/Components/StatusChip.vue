<script setup>
defineProps({ status: Object });
</script>

<template>
    <span class="text-background inline-flex h-6 items-center gap-1.5 rounded-md px-2" :class="status.solid"><component :is="status.icon" class="size-3.5" aria-hidden="true" /><h2 class="text-xs font-semibold">{{ status.label }}</h2></span>
</template>
