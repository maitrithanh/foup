<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageTabs from './PageTabs.vue';
const ws = computed(() => usePage().props.workspace);
const canManage = computed(() => ['owner', 'admin'].includes(ws.value.role));
const tabs = computed(() => {
    const base = `/w/${ws.value.slug}`;
    return [[`${base}/settings`, 'Thành viên'], ...(canManage.value ? [[`${base}/settings/general`, 'Cài đặt chung'], [`${base}/clickup`, 'ClickUp']] : [])];
});
</script>

<template><PageTabs :title="canManage ? 'Thành viên và cài đặt' : 'Thành viên'" label="Cài đặt workspace" :tabs /></template>
