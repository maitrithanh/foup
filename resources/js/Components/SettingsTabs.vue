<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageTabs from './PageTabs.vue';
import { tr } from '../i18n';
const ws = computed(() => usePage().props.workspace);
const canManage = computed(() => ['owner', 'admin'].includes(ws.value.role));
const tabs = computed(() => {
    const base = `/w/${ws.value.slug}`;
    return [[`${base}/settings`, tr('Thành viên', { count: 2 })], ...(canManage.value ? [[`${base}/settings/general`, tr('Cài đặt chung')], [`${base}/clickup`, 'ClickUp']] : [])];
});
</script>

<template><PageTabs :title="canManage ? $t('Thành viên và cài đặt') : $t('Thành viên', { count: 2 })" :label="$t('Cài đặt workspace')" :tabs /></template>
