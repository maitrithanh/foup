<script setup>
import { computed } from 'vue';
import Avatar from './Avatar.vue';
const props = defineProps({ users: Array });
const names = computed(() => props.users.map((u) => u.name).join(', '));
</script>

<template>
    <span class="flex shrink-0 -space-x-1" role="img" :aria-label="names" :title="names">
        <Avatar v-for="u in users.slice(0, users.length > 3 ? 2 : 3)" :key="u.id" :user="u" class="ring-background ring-2" />
        <span v-if="users.length > 3" class="bg-muted text-muted-foreground ring-background inline-flex size-6 items-center justify-center rounded-full text-xs font-medium ring-2">+{{ users.length - 2 }}</span>
    </span>
</template>
