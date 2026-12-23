<script setup>
import { Head, Link } from '@inertiajs/vue3';
import InviteList from '../Components/InviteList.vue';
</script>

<!-- Trang chủ khi tài khoản chưa thuộc workspace nào. -->
<template>
    <Head :title="$t('Bắt đầu')" />
    <header class="page-header"><h1 class="text-base">{{ $t('Bắt đầu') }}</h1></header>
    <div class="flex flex-col items-center px-6 py-20 text-center">
        <img :src="'/brand/workspaces/6.webp'" alt="" width="96" height="96" class="size-28 rounded-full" />
        <template v-if="$page.props.invites.length">
            <h2 class="mt-3">{{ $t('Có người đang chờ bạn') }}</h2>
            <InviteList :invites="$page.props.invites" class="card mt-5 w-full max-w-md" />
            <Link href="/workspaces/new" class="btn btn-ghost mt-4">{{ $t('Hoặc tạo workspace riêng') }}</Link>
        </template>
        <template v-else>
            <h2 class="mt-3">{{ $t('Bạn chưa ở workspace nào') }}</h2>
            <p class="text-muted-foreground mt-1 max-w-sm">{{ $t('Được mời vào nhóm có sẵn thì mở liên kết mời họ gửi. Còn không, tạo workspace của riêng bạn khi nào cần.') }}</p>
            <Link href="/workspaces/new" class="btn btn-primary mt-5">{{ $t('Tạo workspace') }}</Link>
        </template>
    </div>
</template>
