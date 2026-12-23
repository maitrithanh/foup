<script setup>
import Avatar from './Avatar.vue';
defineProps({ option: Object });
</script>

<template>
    <Avatar v-if="option.user" :user="option.user" />
    <component :is="option.icon" v-else-if="option.icon" aria-hidden="true" class="size-4 shrink-0" :class="option.color" />
</template>
