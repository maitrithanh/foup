<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import Avatar from '../Components/Avatar.vue';
import Brand from '../Components/Brand.vue';
import ConfirmDialog from '../Components/ConfirmDialog.vue';
import WorkspaceIcon from '../Components/WorkspaceIcon.vue';
import { ask, day, ROLE_CAN, WORKSPACE_ROLE } from '../lib';
import { tr } from '../i18n';

const props = defineProps({ invite: Object, user: Object });

const withEmail = (path) => `${path}?email=${encodeURIComponent(props.invite.email)}`;
const decline = async () =>
    (await ask(tr('Từ chối vào :name?', { name: props.invite.workspace.name }), tr('Muốn tham gia sau này, bạn cần được mời lại.'), tr('Từ chối'))) && router.delete(`/invites/${props.invite.token}`);
</script>

<template>
    <Head :title="invite ? $t('Lời mời vào :name', { name: invite.workspace.name }) : $t('Lời mời')" />
    <main class="mx-auto grid min-h-dvh max-w-[100rem] lg:grid-cols-2 lg:p-4">
        <div class="flex flex-col items-center px-6 py-8 sm:px-10">
            <div class="w-full max-w-sm"><Brand /></div>

            <div v-if="invite" class="my-auto w-full max-w-sm py-10">
                <div class="flex items-end">
                    <WorkspaceIcon :workspace="invite.workspace" class="size-24!" />
                    <Avatar v-if="invite.inviter" :user="invite.inviter" class="ring-background -ml-7 size-11! ring-4" />
                </div>
                <p class="text-muted-foreground mt-6 text-base">{{ invite.inviter ? $t(':name mời bạn vào', { name: invite.inviter.name }) : $t('Bạn được mời vào') }}</p>
                <h1 class="mt-1 text-3xl text-balance break-words">{{ invite.workspace.name }}</h1>

                <dl class="mt-6 grid gap-3 border-y py-4">
                    <div class="flex gap-4">
                        <dt class="text-muted-foreground w-24 shrink-0">{{ $t('Vai trò') }}</dt>
                        <dd><span class="font-medium">{{ WORKSPACE_ROLE[invite.role] }}</span><span class="text-muted-foreground block">{{ ROLE_CAN[invite.role] }}</span></dd>
                    </div>
                    <div class="flex gap-4"><dt class="text-muted-foreground w-24 shrink-0">{{ $t('Đang có') }}</dt><dd>{{ $t(':count người', { count: invite.members }) }}</dd></div>
                    <div class="flex gap-4"><dt class="text-muted-foreground w-24 shrink-0">{{ $t('Dành cho') }}</dt><dd class="min-w-0 break-all">{{ invite.email }}</dd></div>
                    <div class="flex gap-4"><dt class="text-muted-foreground w-24 shrink-0">{{ $t('Hết hạn') }}</dt><dd>{{ day(invite.expires_at) }}</dd></div>
                </dl>

                <div class="mt-6 grid gap-2">
                    <template v-if="invite.matches">
                        <Link :href="`/invites/${invite.token}`" method="post" as="button" class="btn btn-primary h-11 w-full">{{ $t('Tham gia workspace') }}</Link>
                        <button class="btn btn-ghost h-11 w-full" @click="decline">{{ $t('Từ chối') }}</button>
                    </template>
                    <template v-else-if="user">
                        <p class="bg-warning/10 mb-2 rounded-lg p-3">{{ $t('Bạn đang đăng nhập bằng :email. Đăng xuất, đăng nhập bằng :invited rồi mở lại liên kết này.', { email: user.email, invited: invite.email }) }}</p>
                        <Link href="/logout" method="post" as="button" class="btn btn-primary h-11 w-full">{{ $t('Đăng xuất') }}</Link>
                    </template>
                    <template v-else>
                        <Link :href="withEmail('/register')" class="btn btn-primary h-11 w-full">{{ $t('Tạo tài khoản để tham gia') }}</Link>
                        <Link :href="withEmail('/login')" class="btn btn-outline h-11 w-full">{{ $t('Tôi đã có tài khoản') }}</Link>
                    </template>
                </div>
            </div>

            <div v-else class="my-auto w-full max-w-sm py-10">
                <h1 class="text-3xl text-balance">{{ $t('Lời mời không còn hiệu lực') }}</h1>
                <p class="text-muted-foreground mt-2">{{ $t('Lời mời đã được dùng, bị thu hồi hoặc quá 7 ngày. Hãy nhờ người mời gửi lại liên kết mới.') }}</p>
                <Link href="/" class="btn btn-primary mt-6 h-11 w-full">{{ $t('Về FoUp') }}</Link>
            </div>
        </div>
        <div aria-hidden="true" class="bg-primary hidden rounded-2xl bg-cover bg-center lg:block" style="background-image: url('/brand/auth-art.webp')"></div>
        <ConfirmDialog />
    </main>
</template>
