<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { ref } from 'vue';
import Avatar from '../Components/Avatar.vue';
import Pager from '../Components/Pager.vue';
import WorkspaceIcon from '../Components/WorkspaceIcon.vue';
import { ask } from '../lib';
import { tr } from '../i18n';

const props = defineProps({ q: String, accounts: Object, allWorkspaces: Object });
const me = usePage().props.user.id;
const search = ref(props.q);
const patch = (u, data) => router.patch(`/admin/users/${u.id}`, data, { preserveScroll: true });
const toggleAdmin = async (u) =>
    (u.is_admin || (await ask(tr('Cấp quyền quản trị hệ thống cho :name?', { name: u.name }), tr('Người này sẽ khoá được tài khoản và cấp quyền cho người khác.'), tr('Cấp quyền')))) && patch(u, { is_admin: !u.is_admin });
const toggleLock = async (u) =>
    (u.locked || (await ask(tr('Khoá :name?', { name: u.name }), tr('Người này bị đăng xuất và không đăng nhập lại được cho tới khi mở khoá.'), tr('Khoá tài khoản')))) && patch(u, { locked: !u.locked });
const userCols = 'md:grid md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_7rem_12rem]';
const wsCols = 'md:grid md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_7rem_12rem]';
</script>

<template>
    <Head :title="$t('Quản trị hệ thống')" />
    <header class="page-header"><h1 class="text-base">{{ $t('Quản trị hệ thống') }}</h1></header>
    <div class="grid grid-cols-1 gap-8 px-4 py-5 md:px-6">
        <section>
            <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
                <h2>{{ $t('Tài khoản') }} <span class="text-muted-foreground font-normal tabular-nums">{{ accounts.total }}</span></h2>
                <form role="search" class="relative w-full sm:w-64" @submit.prevent="router.get('/admin', { q: search }, { preserveState: true })">
                    <Search class="text-muted-foreground pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2" aria-hidden="true" />
                    <input v-model="search" type="search" :aria-label="$t('Tìm theo tên hoặc email')" :placeholder="$t('Tên hoặc email, Enter để tìm')" class="field pl-8.5" />
                </form>
            </div>
            <div class="list-head" :class="userCols" aria-hidden="true"><span>{{ $t('Tên') }}</span><span>{{ $t('Email') }}</span><span>Workspace</span><span /></div>
            <ul>
                <li v-for="u in accounts.data" :key="u.id" class="list-row" :class="userCols">
                    <span class="flex min-w-0 items-center gap-3 max-md:flex-1"><Avatar :user="u" class="size-7!" /><span class="min-w-0">
                        <span class="flex flex-wrap items-center gap-2 font-medium">{{ u.name }}
                            <span v-if="u.is_admin" class="badge">{{ $t('Quản trị hệ thống') }}</span>
                            <span v-if="u.locked" class="badge border-destructive/40 text-destructive">{{ $t('Đã khoá') }}</span>
                        </span>
                        <span class="text-muted-foreground block truncate text-xs md:hidden">{{ u.email }}</span>
                    </span></span>
                    <span class="text-muted-foreground truncate max-md:hidden">{{ u.email }}</span>
                    <span class="text-muted-foreground tabular-nums max-md:hidden">{{ u.workspaces_count }}</span>
                    <span class="flex justify-end gap-1">
                        <span v-if="u.id === me" class="text-muted-foreground px-2.5">{{ $t('Bạn') }}</span>
                        <template v-else>
                            <button class="btn btn-ghost btn-sm" @click="toggleAdmin(u)">{{ u.is_admin ? $t('Gỡ quyền') : $t('Cấp quyền') }}</button>
                            <button class="btn btn-sm" :class="u.locked ? 'btn-ghost' : 'btn-danger'" @click="toggleLock(u)">{{ u.locked ? $t('Mở khoá') : $t('Khoá') }}</button>
                        </template>
                    </span>
                </li>
            </ul>
            <p v-if="!accounts.data.length" class="text-muted-foreground p-5">{{ $t('Không có tài khoản khớp “:q”.', { q }) }}</p>
            <Pager :page="accounts" :label="$t('Trang tài khoản')" />
        </section>

        <section>
            <h2 class="mb-2">Workspace <span class="text-muted-foreground font-normal tabular-nums">{{ allWorkspaces.total }}</span></h2>
            <div class="list-head" :class="wsCols" aria-hidden="true"><span>{{ $t('Tên') }}</span><span>{{ $t('Chủ sở hữu') }}</span><span>{{ $t('Thành viên', { count: 2 }) }}</span><span>{{ $t('Dự án', { count: 2 }) }}</span></div>
            <ul>
                <li v-for="w in allWorkspaces.data" :key="w.id" class="list-row" :class="wsCols">
                    <span class="flex min-w-0 items-center gap-3 max-md:flex-1"><WorkspaceIcon :workspace="w" /><span class="truncate font-medium">{{ w.name }}</span></span>
                    <span class="text-muted-foreground truncate">{{ w.owner }}</span>
                    <span class="text-muted-foreground tabular-nums max-md:hidden">{{ w.members_count }}</span>
                    <span class="text-muted-foreground tabular-nums max-md:hidden">{{ w.projects_count }}</span>
                </li>
            </ul>
            <Pager :page="allWorkspaces" :label="$t('Trang workspace')" />
        </section>
    </div>
</template>
