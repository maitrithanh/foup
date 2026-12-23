<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { ref } from 'vue';
import Avatar from '../Components/Avatar.vue';
import Pager from '../Components/Pager.vue';
import WorkspaceIcon from '../Components/WorkspaceIcon.vue';
import { ask } from '../lib';

const props = defineProps({ q: String, accounts: Object, allWorkspaces: Object });
const me = usePage().props.user.id;
const search = ref(props.q);
const patch = (u, data) => router.patch(`/admin/users/${u.id}`, data, { preserveScroll: true });
const toggleAdmin = async (u) =>
    (u.is_admin || (await ask(`Cấp quyền quản trị hệ thống cho ${u.name}?`, 'Người này sẽ khoá được tài khoản và cấp quyền cho người khác.', 'Cấp quyền'))) && patch(u, { is_admin: !u.is_admin });
const toggleLock = async (u) =>
    (u.locked || (await ask(`Khoá ${u.name}?`, 'Người này bị đăng xuất và không đăng nhập lại được cho tới khi mở khoá.', 'Khoá tài khoản'))) && patch(u, { locked: !u.locked });
</script>

<template>
    <Head title="Quản trị hệ thống" />
    <header class="page-header"><h1 class="text-base">Quản trị hệ thống</h1></header>
    <div class="grid grid-cols-1 gap-6 px-4 py-6 md:px-6">
        <section class="card">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b p-4 pl-5">
                <h2>Tài khoản <span class="text-muted-foreground font-normal tabular-nums">{{ accounts.total }}</span></h2>
                <form role="search" class="relative w-full sm:w-64" @submit.prevent="router.get('/admin', { q: search }, { preserveState: true })">
                    <Search class="text-muted-foreground pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2" aria-hidden="true" />
                    <input v-model="search" type="search" aria-label="Tìm theo tên hoặc email" placeholder="Tên hoặc email, Enter để tìm" class="field pl-8.5" />
                </form>
            </div>
            <ul class="divide-y">
                <li v-for="u in accounts.data" :key="u.id" class="flex min-h-16 flex-wrap items-center gap-x-3 gap-y-1 px-5 py-2.5">
                    <Avatar :user="u" class="size-8! text-sm!" />
                    <span class="min-w-40 flex-1">
                        <span class="flex flex-wrap items-center gap-2 font-medium">{{ u.name }}
                            <span v-if="u.is_admin" class="badge">Quản trị hệ thống</span>
                            <span v-if="u.locked" class="badge border-destructive/40 text-destructive">Đã khoá</span>
                        </span>
                        <span class="text-muted-foreground block break-all">{{ u.email }}</span>
                    </span>
                    <span class="text-muted-foreground tabular-nums">{{ u.workspaces_count }} workspace</span>
                    <span class="flex w-44 justify-end gap-1">
                        <span v-if="u.id === me" class="text-muted-foreground px-2.5">Bạn</span>
                        <template v-else>
                            <button class="btn btn-ghost btn-sm" @click="toggleAdmin(u)">{{ u.is_admin ? 'Gỡ quyền' : 'Cấp quyền' }}</button>
                            <button class="btn btn-sm" :class="u.locked ? 'btn-ghost' : 'btn-danger'" @click="toggleLock(u)">{{ u.locked ? 'Mở khoá' : 'Khoá' }}</button>
                        </template>
                    </span>
                </li>
            </ul>
            <p v-if="!accounts.data.length" class="text-muted-foreground p-5">Không có tài khoản khớp “{{ q }}”.</p>
            <Pager :page="accounts" label="Trang tài khoản" />
        </section>

        <section class="card">
            <h2 class="border-b p-5">Workspace <span class="text-muted-foreground font-normal tabular-nums">{{ allWorkspaces.total }}</span></h2>
            <ul class="divide-y">
                <li v-for="w in allWorkspaces.data" :key="w.id" class="flex min-h-12 flex-wrap items-center gap-x-4 px-5 py-2.5">
                    <WorkspaceIcon :workspace="w" />
                    <span class="min-w-40 flex-1 font-medium break-words">{{ w.name }}</span>
                    <span class="text-muted-foreground">{{ w.owner }}</span>
                    <span class="text-muted-foreground tabular-nums">{{ w.members_count }} người, {{ w.projects_count }} dự án</span>
                </li>
            </ul>
            <Pager :page="allWorkspaces" label="Trang workspace" />
        </section>
    </div>
</template>
