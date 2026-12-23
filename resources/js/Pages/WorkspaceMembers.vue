<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Avatar from '../Components/Avatar.vue';
import Icon from '../Components/Icon.vue';
import Picker from '../Components/Picker.vue';
import SettingsTabs from '../Components/SettingsTabs.vue';
import { ask, day, ROLE_CAN, roleOptions, WORKSPACE_ROLE, toast } from '../lib';
import { tr } from '../i18n';

defineProps({ members: Array, invitations: Array });
const page = usePage();
const ws = computed(() => page.props.workspace);
const base = computed(() => `/w/${ws.value.slug}`);
const isOwner = computed(() => ws.value.role === 'owner');
const canManage = computed(() => ['owner', 'admin'].includes(ws.value.role));

const invite = useForm({ email: '', role: 'member' });
const copied = ref(null);

const roles = computed(() => roleOptions(WORKSPACE_ROLE, isOwner.value ? ['owner', 'admin', 'member', 'guest'] : ['admin', 'member', 'guest']));
const setRole = async (m, role) => {
    if (role === 'owner' && !(await ask(tr('Chuyển quyền sở hữu cho :name?', { name: m.name }), tr('Bạn sẽ trở thành quản trị và không tự lấy lại được quyền này.'), tr('Chuyển quyền'), false))) return;
    router.patch(`${base.value}/members/${m.id}`, { role }, { preserveScroll: true });
};
const remove = async (m) => {
    const ok = m.id === page.props.user.id
        ? await ask(tr('Rời :name?', { name: ws.value.name }), tr('Bạn cần được mời lại để quay lại.'), tr('Rời đi'))
        : await ask(tr('Xoá :name khỏi workspace?', { name: m.name }), tr('Việc đang giao cho người này sẽ thành chưa giao.'), tr('Xoá thành viên'));
    if (ok) router.delete(`${base.value}/members/${m.id}`, { preserveScroll: true });
};
const copy = async (i) => {
    try {
        await navigator.clipboard.writeText(i.url);
        copied.value = i.id;
        toast(tr('Đã sao chép liên kết mời :email', { email: i.email }));
    } catch {
        prompt(tr('Sao chép liên kết mời'), i.url);
    }
};
const cols = 'md:grid md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_9rem_8rem_15rem]';
</script>

<template>
    <SettingsTabs />
    <div class="px-4 py-5 md:px-6">
        <form v-if="canManage" class="mb-6" @submit.prevent="invite.post(`${base}/invitations`, { preserveScroll: true, onSuccess: () => invite.reset() })">
            <div class="flex flex-wrap items-start gap-2">
                <div class="w-full sm:w-80">
                    <input v-model="invite.email" type="email" :aria-label="$t('Email')" :placeholder="$t('Mời bằng email')" required class="field" :aria-invalid="!!invite.errors.email" />
                    <p v-if="invite.errors.email" role="alert" class="text-destructive mt-1.5">{{ invite.errors.email }}</p>
                </div>
                <Picker v-model="invite.role" class="w-34" :label="$t('Vai trò')" :options="roleOptions(WORKSPACE_ROLE, ['admin', 'member', 'guest'])" />
                <button class="btn btn-primary" :disabled="invite.processing">{{ $t('Mời') }}</button>
            </div>
            <p class="text-muted-foreground mt-2">{{ ROLE_CAN[invite.role] }} {{ page.props.mail ? $t('Lời mời được gửi qua email.') : $t('Máy chủ chưa gửi được email, hãy sao chép liên kết mời để gửi.') }}</p>
        </form>
        <div class="list-head" :class="cols" aria-hidden="true"><span>{{ $t('Tên') }}</span><span>{{ $t('Email') }}</span><span>{{ $t('Vai trò') }}</span><span>{{ $t('Ngày tham gia') }}</span><span /></div>
        <ul>
            <li v-for="m in members" :key="m.id" class="list-row" :class="cols">
                <span class="flex min-w-0 items-center gap-3 max-md:flex-1"><Avatar :user="m" class="size-7!" /><span class="min-w-0"><span class="block truncate font-medium">{{ m.name }}</span><span class="text-muted-foreground block truncate text-xs md:hidden">{{ m.email }}</span></span></span>
                <span class="text-muted-foreground truncate max-md:hidden">{{ m.email }}</span>
                <Picker v-if="canManage && m.role !== 'owner'" class="w-34" :label="$t('Vai trò của :name', { name: m.name })" :options="roles" :model-value="m.role" @update:model-value="setRole(m, $event)" />
                <span v-else :title="ROLE_CAN[m.role]">{{ WORKSPACE_ROLE[m.role] }}</span>
                <span class="text-muted-foreground tabular-nums max-md:hidden">{{ day(m.joined_at) }}</span>
                <span class="flex justify-end"><button v-if="m.role !== 'owner' && (canManage || m.id === page.props.user.id)" class="btn btn-danger btn-sm" @click="remove(m)">{{ m.id === page.props.user.id ? $t('Rời đi') : $t('Xoá') }}</button></span>
            </li>
            <li v-for="i in invitations" :key="`i${i.id}`" class="list-row" :class="cols">
                <span class="flex min-w-0 items-center gap-3 max-md:flex-1"><span class="text-muted-foreground grid size-7 shrink-0 place-items-center rounded-full border border-dashed"><Icon name="userAdd" class="size-4" /></span><span class="min-w-0"><span class="text-muted-foreground block">{{ $t('Đang chờ tham gia') }}</span><span class="text-muted-foreground block truncate text-xs md:hidden">{{ i.email }}</span></span></span>
                <span class="truncate max-md:hidden">{{ i.email }}</span>
                <span>{{ WORKSPACE_ROLE[i.role] }}</span>
                <span class="text-muted-foreground max-md:hidden">{{ $t('Hết hạn :value', { value: day(i.expires_at) }) }}</span>
                <span class="flex justify-end">
                    <button class="btn btn-ghost btn-sm" @click="copy(i)">{{ copied === i.id ? $t('Đã sao chép') : $t('Sao chép liên kết') }}</button>
                    <button class="btn btn-danger btn-sm" @click="router.delete(`${base}/invitations/${i.id}`, { preserveScroll: true })">{{ $t('Thu hồi') }}</button>
                </span>
            </li>
        </ul>
    </div>
</template>
