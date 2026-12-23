<script setup>
import { drawing } from '../lib';
defineProps({ workspace: Object });
</script>

<template>
    <img :src="workspace.icon?.includes('/') ? `/storage/${workspace.icon}` : drawing('workspaces', workspace.icon ?? workspace.id)" alt="" class="size-7 shrink-0 rounded-full bg-white object-cover" />
</template>
