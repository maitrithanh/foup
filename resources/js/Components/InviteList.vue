<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ask, WORKSPACE_ROLE } from '../lib';
import WorkspaceIcon from './WorkspaceIcon.vue';
import { tr } from '../i18n';

defineProps({ invites: Array });

const decline = async (i) =>
    (await ask(tr('Từ chối vào :name?', { name: i.workspace.name }), tr('Muốn tham gia sau này, bạn cần được mời lại.'), tr('Từ chối'))) && router.delete(`/invites/${i.token}`, { preserveScroll: true });
</script>

<template>
    <ul class="divide-y">
        <li v-for="i in invites" :key="i.token" class="flex gap-3 p-3 text-left">
            <WorkspaceIcon :workspace="i.workspace" class="size-10!" />
            <div class="min-w-0 flex-1">
                <p class="break-words">{{ $t(':value mời bạn vào', { value: i.inviter?.name ?? $t('Quản trị viên') }) }} <Link :href="`/invites/${i.token}`" class="font-semibold underline-offset-4 hover:underline">{{ i.workspace.name }}</Link></p>
                <p class="text-muted-foreground mt-0.5 text-xs">{{ $t('Vai trò: :role', { role: WORKSPACE_ROLE[i.role] }) }}</p>
                <div class="mt-2.5 flex gap-2">
                    <Link :href="`/invites/${i.token}`" method="post" as="button" class="btn btn-primary btn-sm">{{ $t('Tham gia') }}</Link>
                    <button class="btn btn-outline btn-sm" @click="decline(i)">{{ $t('Từ chối') }}</button>
                </div>
            </div>
        </li>
    </ul>
</template>
