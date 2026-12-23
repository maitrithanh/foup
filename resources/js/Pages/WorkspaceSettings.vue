<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, h, ref } from 'vue';
import Avatar from '../Components/Avatar.vue';
import DrawingPicker from '../Components/DrawingPicker.vue';
import Field from '../Components/Field.vue';
import Picker from '../Components/Picker.vue';
import SwitchField from '../Components/SwitchField.vue';
import WorkspaceIcon from '../Components/WorkspaceIcon.vue';
import { FOLDER_COLORS } from '../folderIcons';
import { ask, drawingIndex, roleOptions, WORKSPACE_ROLE, toast } from '../lib';

defineProps({ members: Array, invitations: Array, mcpEnabled: Boolean, labels: Array });
const page = usePage();
const ws = computed(() => page.props.workspace);
const base = computed(() => `/w/${ws.value.slug}`);
const isOwner = computed(() => ws.value.role === 'owner');
const canManage = computed(() => ['owner', 'admin'].includes(ws.value.role));

const general = useForm({ name: ws.value.name });
const icon = useForm({});
const saveIcon = (data) => icon.transform(() => data).post(`${base.value}/icon`, { preserveScroll: true });
const invite = useForm({ email: '', role: 'member' });
const setMcp = (mcp_enabled) => router.put(base.value, { mcp_enabled }, { preserveScroll: true });
const Dot = (props) => h('span', { class: `size-3! rounded-full ${props.class}` });
const colors = FOLDER_COLORS.map(([label, color], value) => ({ value, label, color, icon: Dot }));
const saveLabel = (l, data) => router.patch(`${base.value}/labels/${l.id}`, data, { preserveScroll: true, onError: (e) => toast(Object.values(e)[0], 'error') });
const renameLabel = (l, input) => {
    const name = input.value.trim();
    if (!name) input.value = l.name;
    else if (name !== l.name) saveLabel(l, { name });
};
const removeLabel = async (l) =>
    (await ask(`Xoá nhãn “${l.name}”?`, 'Nhãn được gỡ khỏi mọi việc. Các việc vẫn còn.', 'Xoá nhãn')) && router.delete(`${base.value}/labels/${l.id}`, { preserveScroll: true });
const removal = useForm({ confirm: '' });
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
</script>

<template>
    <Head title="Thành viên và cài đặt" />
    <header class="page-header"><h1 class="text-base">Thành viên và cài đặt</h1></header>
    <div class="page-grid">
        <div class="grid min-w-0 content-start gap-6">
        <section class="card">
            <div class="border-b p-5">
                <h2>Thành viên</h2>
                <p class="text-muted-foreground mt-1">Quản trị có toàn quyền ở mọi dự án. Thành viên làm việc ở dự án chung và dự án riêng tư được thêm vào. Khách chỉ xem và bình luận ở dự án được thêm vào.</p>
            </div>
            <ul class="divide-y">
                <li v-for="m in members" :key="m.id" class="flex min-h-16 flex-wrap items-center gap-x-3 gap-y-1 px-5 py-2.5">
                    <Avatar :user="m" class="size-8! text-sm!" />
                    <span class="min-w-32 flex-1"><span class="block truncate font-medium">{{ m.name }}</span><span class="text-muted-foreground block break-all">{{ m.email }}</span></span>
                    <Picker v-if="canManage && m.role !== 'owner'" class="w-34" :label="`Vai trò của ${m.name}`" :options="roles" :model-value="m.role" @update:model-value="setRole(m, $event)" />
                    <span v-else class="badge">{{ WORKSPACE_ROLE[m.role] }}</span>
                    <button v-if="m.role !== 'owner' && (canManage || m.id === page.props.user.id)" class="btn btn-danger btn-sm" @click="remove(m)">{{ m.id === page.props.user.id ? 'Rời đi' : 'Xoá' }}</button>
                </li>
            </ul>
        </section>

        <section v-if="canManage" class="card p-5">
            <h2>Mời người mới</h2>
            <p class="text-muted-foreground mt-1">{{ page.props.mail ? 'FoUp gửi lời mời qua email.' : 'Máy chủ chưa cài đặt gửi email, nên bạn tự sao chép liên kết để gửi.' }} Người đã xác minh email đó cũng thấy lời mời ngay trong app. Liên kết dùng được trong 7 ngày và chỉ với đúng email đó.</p>
            <form class="mt-4 flex flex-wrap items-start gap-2" @submit.prevent="invite.post(`${base}/invitations`, { preserveScroll: true, onSuccess: () => invite.reset() })">
                <div class="min-w-56 flex-1">
                    <input v-model="invite.email" type="email" aria-label="Email" placeholder="email@congty.vn" required class="field" :aria-invalid="!!invite.errors.email" />
                    <p v-if="invite.errors.email" role="alert" class="text-destructive mt-1.5">{{ invite.errors.email }}</p>
                </div>
                <Picker v-model="invite.role" class="w-34" label="Vai trò" :options="roleOptions(WORKSPACE_ROLE, ['admin', 'member', 'guest'])" />
                <button class="btn btn-primary" :disabled="invite.processing">Mời</button>
            </form>
            <ul v-if="invitations.length" class="mt-4 divide-y rounded-lg border">
                <li v-for="i in invitations" :key="i.id" class="flex flex-wrap items-center gap-2 py-2 pr-2 pl-3">
                    <span class="min-w-40 flex-1 break-all">{{ i.email }}</span>
                    <span class="badge">{{ WORKSPACE_ROLE[i.role] }}</span>
                    <button class="btn btn-ghost btn-sm" @click="copy(i)">{{ copied === i.id ? 'Đã sao chép' : 'Sao chép liên kết' }}</button>
                    <button class="btn btn-danger btn-sm" @click="router.delete(`${base}/invitations/${i.id}`, { preserveScroll: true })">Thu hồi</button>
                </li>
            </ul>
        </section>

        </div>

        <div class="grid min-w-0 content-start gap-6">
        <section v-if="canManage" class="card flex flex-wrap items-center gap-4 p-5">
            <WorkspaceIcon :workspace="ws" class="size-14!" />
            <div class="min-w-40 flex-1">
                <h2>Icon workspace</h2>
                <p class="text-muted-foreground mt-1">Chọn một hình vẽ, hoặc tải ảnh vuông PNG, JPG, WebP tối đa 2 MB.</p>
                <p v-if="icon.errors.file || icon.errors.drawing" role="alert" class="text-destructive mt-1">{{ icon.errors.file || icon.errors.drawing }}</p>
            </div>
            <DrawingPicker kind="workspaces" label="Chọn icon workspace" upload :current="ws.icon?.includes('/') ? null : drawingIndex(ws.icon ?? ws.id)" @pick="saveIcon({ drawing: $event })" @file="saveIcon({ file: $event })">Đổi icon</DrawingPicker>
        </section>

        <section v-if="canManage && labels.length" class="card p-5">
            <h2>Nhãn</h2>
            <p class="text-muted-foreground mt-1">Dùng chung cho mọi dự án. Tạo nhãn mới ngay trong một việc.</p>
            <ul class="mt-3 grid gap-1">
                <li v-for="l in labels" :key="l.id" class="flex items-center gap-1">
                    <Picker variant="icon" :label="`Màu của ${l.name}`" :options="colors" :model-value="l.color" @update:model-value="saveLabel(l, { color: $event })" />
                    <input :value="l.name" :aria-label="`Tên nhãn ${l.name}`" placeholder="Tên nhãn" maxlength="40" class="field h-8 min-w-0 flex-1" @change="renameLabel(l, $event.target)" @keydown.enter.prevent="$event.target.blur()" />
                    <button class="btn btn-danger btn-sm" :aria-label="`Xoá nhãn ${l.name}`" @click="removeLabel(l)">Xoá</button>
                </li>
            </ul>
        </section>

        <section v-if="canManage" class="card flex flex-wrap items-center gap-4 p-5">
            <div class="min-w-48 flex-1">
                <h2>Đồng bộ ClickUp</h2>
                <p class="text-muted-foreground mt-1">Đưa việc, bình luận và người làm từ ClickUp sang đây.</p>
            </div>
            <Link :href="`${base}/clickup`" class="btn btn-outline">Mở</Link>
        </section>

        <section v-if="canManage" class="card p-5">
            <h2>Kết nối AI (MCP)</h2>
            <p class="text-muted-foreground mt-1 mb-4">Khi bật, nội dung mà thành viên cho công cụ AI đọc sẽ được gửi tới nhà cung cấp AI họ dùng.</p>
            <SwitchField :model-value="mcpEnabled" label="Cho phép kết nối vào workspace này" hint="Mỗi người dùng mã riêng và giữ nguyên quyền của mình." @update:model-value="setMcp" />
            <Link href="/account/mcp" class="text-primary mt-3 inline-block font-medium hover:underline">Tạo mã và xem cách kết nối</Link>
        </section>

        <form v-if="canManage" class="card grid gap-4 p-5" @submit.prevent="general.put(base, { preserveScroll: true })">
            <Field v-model="general.name" label="Tên workspace" placeholder="Tên công ty hoặc nhóm" required maxlength="80" class="max-w-sm" :error="general.errors.name" />
            <button class="btn btn-primary justify-self-start" :disabled="general.processing">Lưu tên</button>
        </form>

        <form v-if="isOwner" class="card border-destructive/40 grid gap-4 p-5" @submit.prevent="removal.delete(base)">
            <div><h2>Xoá workspace</h2><p class="text-muted-foreground mt-1">Workspace biến mất với mọi người. Bạn khôi phục được trong 30 ngày, ở trang Tạo workspace.</p></div>
            <Field v-model="removal.confirm" :label="`Nhập “${ws.name}” để xác nhận`" :placeholder="ws.name" class="max-w-sm" :error="removal.errors.confirm" autocomplete="off" />
            <button class="btn btn-destructive justify-self-start" :disabled="removal.confirm !== ws.name || removal.processing">Xoá workspace</button>
        </form>
        </div>
    </div>
</template>
