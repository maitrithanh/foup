<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Avatar from '../Components/Avatar.vue';
import Icon from '../Components/Icon.vue';
import Picker from '../Components/Picker.vue';
import SettingsTabs from '../Components/SettingsTabs.vue';
import { ask, day, ROLE_CAN, roleOptions, WORKSPACE_ROLE, toast } from '../lib';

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
    if (role === 'owner' && !(await ask(`Chuyển quyền sở hữu cho ${m.name}?`, 'Bạn sẽ trở thành quản trị và không tự lấy lại được quyền này.', 'Chuyển quyền', false))) return;
    router.patch(`${base.value}/members/${m.id}`, { role }, { preserveScroll: true });
};
const remove = async (m) => {
    const ok = m.id === page.props.user.id
        ? await ask(`Rời ${ws.value.name}?`, 'Bạn cần được mời lại để quay lại.', 'Rời đi')
        : await ask(`Xoá ${m.name} khỏi workspace?`, 'Việc đang giao cho người này sẽ thành chưa giao.', 'Xoá thành viên');
    if (ok) router.delete(`${base.value}/members/${m.id}`, { preserveScroll: true });
};
const copy = async (i) => {
    try {
        await navigator.clipboard.writeText(i.url);
        copied.value = i.id;
        toast(`Đã sao chép liên kết mời ${i.email}`);
    } catch {
        prompt('Sao chép liên kết mời', i.url);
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
                    <input v-model="invite.email" type="email" aria-label="Email" placeholder="Mời bằng email" required class="field" :aria-invalid="!!invite.errors.email" />
                    <p v-if="invite.errors.email" role="alert" class="text-destructive mt-1.5">{{ invite.errors.email }}</p>
                </div>
                <Picker v-model="invite.role" class="w-34" label="Vai trò" :options="roleOptions(WORKSPACE_ROLE, ['admin', 'member', 'guest'])" />
                <button class="btn btn-primary" :disabled="invite.processing">Mời</button>
            </div>
            <p class="text-muted-foreground mt-2">{{ ROLE_CAN[invite.role] }} {{ page.props.mail ? 'Lời mời được gửi qua email.' : 'Máy chủ chưa gửi được email, hãy sao chép liên kết mời để gửi.' }}</p>
        </form>
        <div class="list-head" :class="cols" aria-hidden="true"><span>Tên</span><span>Email</span><span>Vai trò</span><span>Tham gia</span><span /></div>
        <ul>
            <li v-for="m in members" :key="m.id" class="list-row" :class="cols">
                <span class="flex min-w-0 items-center gap-3 max-md:flex-1"><Avatar :user="m" class="size-7!" /><span class="min-w-0"><span class="block truncate font-medium">{{ m.name }}</span><span class="text-muted-foreground block truncate text-xs md:hidden">{{ m.email }}</span></span></span>
                <span class="text-muted-foreground truncate max-md:hidden">{{ m.email }}</span>
                <Picker v-if="canManage && m.role !== 'owner'" class="w-34" :label="`Vai trò của ${m.name}`" :options="roles" :model-value="m.role" @update:model-value="setRole(m, $event)" />
                <span v-else :title="ROLE_CAN[m.role]">{{ WORKSPACE_ROLE[m.role] }}</span>
                <span class="text-muted-foreground tabular-nums max-md:hidden">{{ day(m.joined_at) }}</span>
                <span class="flex justify-end"><button v-if="m.role !== 'owner' && (canManage || m.id === page.props.user.id)" class="btn btn-danger btn-sm" @click="remove(m)">{{ m.id === page.props.user.id ? 'Rời đi' : 'Xoá' }}</button></span>
            </li>
            <li v-for="i in invitations" :key="`i${i.id}`" class="list-row" :class="cols">
                <span class="flex min-w-0 items-center gap-3 max-md:flex-1"><span class="text-muted-foreground grid size-7 shrink-0 place-items-center rounded-full border border-dashed"><Icon name="userAdd" class="size-4" /></span><span class="min-w-0"><span class="text-muted-foreground block">Đang chờ tham gia</span><span class="text-muted-foreground block truncate text-xs md:hidden">{{ i.email }}</span></span></span>
                <span class="truncate max-md:hidden">{{ i.email }}</span>
                <span>{{ WORKSPACE_ROLE[i.role] }}</span>
                <span class="text-muted-foreground max-md:hidden">Hết hạn {{ day(i.expires_at) }}</span>
                <span class="flex justify-end">
                    <button class="btn btn-ghost btn-sm" @click="copy(i)">{{ copied === i.id ? 'Đã sao chép' : 'Sao chép liên kết' }}</button>
                    <button class="btn btn-danger btn-sm" @click="router.delete(`${base}/invitations/${i.id}`, { preserveScroll: true })">Thu hồi</button>
                </span>
            </li>
        </ul>
    </div>
</template>
