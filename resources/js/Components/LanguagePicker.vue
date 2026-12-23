<script setup>
import { router } from '@inertiajs/vue3';
import { lang, LANGUAGES } from '../i18n';
import Picker from './Picker.vue';
defineProps({ variant: { type: String, default: 'outline' } });
// Server trả lời bằng một lần tải lại cả trang.
const change = (locale) => locale !== lang && router.post('/locale', { locale }, { preserveScroll: true });
</script>

<template>
    <Picker :variant label="Ngôn ngữ / Language" :options="LANGUAGES" :model-value="lang" @update:model-value="change" />
</template>
