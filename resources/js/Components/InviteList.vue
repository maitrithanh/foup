<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ask, WORKSPACE_ROLE } from '../lib';
import WorkspaceIcon from './WorkspaceIcon.vue';

defineProps({ invites: Array });

const decline = async (i) =>
    (await ask(`Từ chối vào ${i.workspace.name}?`, 'Muốn tham gia sau này, bạn cần được mời lại.', 'Từ chối')) && router.delete(`/invites/${i.token}`, { preserveScroll: true });
</script>

<template>
    <ul class="divide-y">
        <li v-for="i in invites" :key="i.token" class="flex gap-3 p-3 text-left">
            <WorkspaceIcon :workspace="i.workspace" class="size-10!" />
            <div class="min-w-0 flex-1">
                <p class="break-words">{{ i.inviter?.name ?? 'Quản trị viên' }} mời bạn vào <Link :href="`/invites/${i.token}`" class="font-semibold underline-offset-4 hover:underline">{{ i.workspace.name }}</Link></p>
                <p class="text-muted-foreground mt-0.5 text-xs">Vai trò: {{ WORKSPACE_ROLE[i.role] }}</p>
                <div class="mt-2.5 flex gap-2">
                    <Link :href="`/invites/${i.token}`" method="post" as="button" class="btn btn-primary btn-sm">Tham gia</Link>
                    <button class="btn btn-outline btn-sm" @click="decline(i)">Từ chối</button>
                </div>
            </div>
        </li>
    </ul>
</template>
