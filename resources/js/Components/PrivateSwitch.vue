<script setup>
import SwitchField from './SwitchField.vue';
const model = defineModel({ type: Boolean });
</script>

<template>
    <SwitchField v-model="model" :label="$t('Riêng tư')" :hint="$t('Chỉ quản trị và người được thêm mới thấy.')" />
</template>
