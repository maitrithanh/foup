<script setup>
import { usePage } from '@inertiajs/vue3';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { computed } from 'vue';
import Icon from './Icon.vue';
import InviteList from './InviteList.vue';

defineOptions({ inheritAttrs: false });
const invites = computed(() => usePage().props.invites);
</script>

<template>
    <PopoverRoot>
        <PopoverTrigger v-bind="$attrs" class="btn btn-ghost btn-icon relative" :aria-label="invites.length ? `Thông báo: ${invites.length} lời mời` : 'Thông báo'" title="Thông báo">
            <Icon name="bell" class="size-5!" />
            <span v-if="invites.length" class="bg-destructive ring-background absolute top-1 right-1 flex h-4 min-w-4 items-center justify-center rounded-full px-1 text-[0.625rem] font-semibold text-white ring-2">{{ invites.length }}</span>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent align="start" :side-offset="6" :collision-padding="12" class="menu w-80 max-w-[calc(100vw-1.5rem)] p-0">
                <h2 class="border-b px-3 py-2.5 text-sm">Thông báo</h2>
                <InviteList v-if="invites.length" :invites="invites" />
                <p v-else class="text-muted-foreground px-3 py-8 text-center">Chưa có lời mời nào.</p>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
