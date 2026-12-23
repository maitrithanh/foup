<script setup>
import { drawing } from '../lib';
defineProps({ user: Object });
</script>

<template>
    <img :src="drawing('avatars', user.avatar ?? user.id)" alt="" class="size-6 shrink-0 rounded-full border bg-white object-cover" />
</template>
