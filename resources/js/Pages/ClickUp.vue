<script setup>
import { Deferred, Head, Link, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import { ChevronRight, CircleCheck, LoaderCircle, RefreshCw, TriangleAlert } from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import Field from '../Components/Field.vue';
import Picker from '../Components/Picker.vue';
import SwitchField from '../Components/SwitchField.vue';
import { ask, toast } from '../lib';

const props = defineProps({ connection: Object, imported: Array, unmatched: Array, lists: [Array, Object] });
const base = computed(() => `/w/${usePage().props.workspace.slug}`);
const url = computed(() => `${base.value}/clickup`);
const running = computed(() => !!props.connection?.running);

const token = useForm({ token: '' });
const connect = () => token.post(url.value, { preserveScroll: true, onSuccess: () => token.reset() });
const disconnect = async () =>
    (await ask('Ngắt kết nối ClickUp?', 'Mã API bị xoá khỏi FoUp và việc đồng bộ dừng lại. Dự án đã nhập vẫn còn.', 'Ngắt kết nối')) && router.delete(url.value, { preserveScroll: true });

const { start, stop } = usePoll(2000, { only: ['connection', 'imported', 'unmatched', 'workspace'] }, { autoStart: false });
watch(running, (on, was) => {
    on ? start() : stop();
    if (was && !on) props.connection?.message ? toast(props.connection.message, 'error') : toast('Đã đồng bộ xong');
}, { immediate: true });

const groups = computed(() => {
    const out = {};
    for (const l of Array.isArray(props.lists) ? props.lists : []) (out[l.folder ? `${l.space} / ${l.folder}` : l.space] ??= []).push(l);
    return Object.entries(out);
});
const picked = reactive(new Set(props.imported.filter((l) => l.enabled).map((l) => l.clickup_id)));
const toggle = (id) => (picked.has(id) ? picked.delete(id) : picked.add(id));
const all = (lists) => lists.every((l) => picked.has(l.id));
const toggleAll = (lists) => (all(lists) ? lists.forEach((l) => picked.delete(l.id)) : lists.forEach((l) => picked.add(l.id)));
const isPrivate = ref(false);
const sync = useForm({});
const visible = computed(() => groups.value.flatMap(([, lists]) => lists).filter((l) => picked.has(l.id)));
const startSync = () => sync.transform(() => ({ lists: visible.value.map((l) => l.id), is_private: isPrivate.value })).post(`${url.value}/sync`, { preserveScroll: true });
const time = (v) => new Date(v).toLocaleString('vi', { day: 'numeric', month: 'numeric', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <Head title="Đồng bộ ClickUp" />
    <header class="page-header gap-1.5">
        <Link :href="`${base}/settings`" class="text-muted-foreground hover:text-foreground truncate text-base">Cài đặt</Link>
        <ChevronRight class="text-muted-foreground size-4 shrink-0" aria-hidden="true" />
        <h1 class="shrink-0 text-base">Đồng bộ ClickUp</h1>
    </header>

    <div v-if="!connection?.connected" class="page-grid">
        <section class="card p-5">
            <h2>Kết nối ClickUp</h2>
            <form class="mt-4 grid gap-4" @submit.prevent="connect">
                <Field v-model="token.token" label="Mã API" type="password" placeholder="pk_..." required autocomplete="off" hint="Mã được mã hoá khi lưu. FoUp chỉ đọc, không sửa gì bên ClickUp." :error="token.errors.token" />
                <button class="btn btn-primary justify-self-start" :disabled="token.processing"><LoaderCircle v-if="token.processing" class="animate-spin" />Kết nối</button>
            </form>
        </section>
        <section class="card p-5">
            <h2>Lấy mã API ở đâu</h2>
            <ol class="text-muted-foreground mt-3 grid list-decimal gap-1.5 pl-5">
                <li>Trong ClickUp, bấm ảnh đại diện rồi chọn <b class="text-foreground font-medium">Settings</b>.</li>
                <li>Mở mục <b class="text-foreground font-medium">ClickUp API</b> hoặc <b class="text-foreground font-medium">Apps</b>, tìm phần API Token.</li>
                <li>Bấm <b class="text-foreground font-medium">Generate</b> rồi sao chép mã bắt đầu bằng pk_.</li>
            </ol>
            <p v-if="imported.length" class="mt-4">Lần kết nối trước đã nhập {{ imported.length }} danh sách. Kết nối lại sẽ làm tiếp, không tạo trùng.</p>
        </section>
    </div>

    <div v-else class="page-grid">
        <section class="card min-w-0">
            <div class="flex flex-wrap items-center gap-3 border-b p-5">
                <div class="mr-auto">
                    <h2>Chọn danh sách để đồng bộ</h2>
                    <p class="text-muted-foreground mt-1">Mỗi danh sách ClickUp thành một dự án, thư mục giữ nguyên.</p>
                </div>
                <Picker v-if="connection.teams.length > 1" class="max-w-52" label="Workspace ClickUp" :disabled="running" :options="connection.teams.map((t) => ({ value: t.id, label: t.name }))" :model-value="connection.team_id" @update:model-value="router.patch(url, { team_id: $event }, { preserveScroll: true })" />
            </div>
            <Deferred data="lists">
                <template #fallback><p class="text-muted-foreground flex items-center gap-2 p-5"><LoaderCircle class="size-4 animate-spin" />Đang tải danh sách từ ClickUp</p></template>
                <p v-if="lists?.error" role="alert" class="text-destructive p-5">{{ lists.error }}</p>
                <p v-else-if="!groups.length" class="text-muted-foreground p-5">Workspace này chưa có danh sách nào mà mã của bạn xem được.</p>
                <template v-else>
                    <fieldset :disabled="running" class="max-h-[60vh] overflow-y-auto p-3">
                        <div v-for="[name, items] in groups" :key="name" class="mb-2">
                            <label class="flex min-h-9 items-center gap-2.5 px-2 font-medium"><input type="checkbox" class="checkbox" :checked="all(items)" :indeterminate="!all(items) && items.some((l) => picked.has(l.id))" @change="toggleAll(items)" />{{ name }}</label>
                            <label v-for="l in items" :key="l.id" class="hover:bg-muted/60 ml-6 flex min-h-9 items-center gap-2.5 rounded-md px-2">
                                <input type="checkbox" class="checkbox" :checked="picked.has(l.id)" @change="toggle(l.id)" />
                                <span class="min-w-0 flex-1 truncate">{{ l.name }}</span>
                                <span v-if="l.private" class="badge">Riêng tư</span>
                                <span class="text-muted-foreground text-xs tabular-nums">{{ l.count }} việc</span>
                            </label>
                        </div>
                    </fieldset>
                    <div class="grid gap-4 border-t p-5">
                        <SwitchField v-model="isPrivate" :disabled="running" label="Đặt dự án mới là riêng tư" hint="Danh sách trong Space riêng tư luôn thành dự án riêng tư." />
                        <button class="btn btn-primary justify-self-start" :disabled="running || !visible.length || sync.processing" @click="startSync"><RefreshCw :class="{ 'animate-spin': running }" />{{ running ? 'Đang đồng bộ' : `Đồng bộ ${visible.length} danh sách` }}</button>
                    </div>
                </template>
            </Deferred>
        </section>

        <div class="grid min-w-0 content-start gap-6">
            <section class="card p-5">
                <div class="flex items-start gap-3">
                    <component :is="running ? LoaderCircle : connection.failed ? TriangleAlert : CircleCheck" class="mt-0.5 size-5 shrink-0" :class="running ? 'text-primary animate-spin' : connection.failed ? 'text-destructive' : 'text-success'" aria-hidden="true" />
                    <div class="min-w-0 flex-1" role="status">
                        <h2>{{ running ? 'Đang đồng bộ' : connection.failed ? 'Lần đồng bộ gần nhất chưa xong' : connection.synced_at ? 'Đã đồng bộ' : 'Đã kết nối' }}</h2>
                        <p class="text-muted-foreground mt-1 break-words">
                            <template v-if="running">{{ connection.message }}. Bạn có thể rời trang này.</template>
                            <template v-else-if="connection.failed">{{ connection.message }}</template>
                            <template v-else-if="connection.synced_at">Lần cuối {{ time(connection.synced_at) }}</template>
                            <template v-else>Chọn danh sách rồi bấm đồng bộ.</template>
                        </p>
                    </div>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3 border-t pt-4">
                    <span class="text-muted-foreground">Kết nối bởi {{ connection.by ?? 'tài khoản đã xoá' }}</span>
                    <button class="btn btn-danger btn-sm" @click="disconnect">Ngắt kết nối</button>
                </div>
            </section>

            <section v-if="imported.length" class="card">
                <h2 class="border-b p-5">Đã nhập</h2>
                <ul class="divide-y">
                    <li v-for="l in imported" :key="l.clickup_id" class="flex min-h-11 items-center gap-3 px-5 py-2">
                        <Link v-if="l.project" :href="`${base}/p/${l.project.key}`" class="min-w-0 flex-1 truncate font-medium hover:underline">{{ l.project.name }}</Link>
                        <span v-else class="text-muted-foreground min-w-0 flex-1 truncate">{{ l.name }}{{ l.deleted ? ' (dự án đã xoá)' : '' }}</span>
                        <span v-if="!l.enabled" class="badge">Ngừng đồng bộ</span>
                        <span class="text-muted-foreground tabular-nums">{{ l.tasks_count }} việc</span>
                    </li>
                </ul>
            </section>

            <section v-if="unmatched.length" class="card p-5">
                <h2>Người chưa có trong FoUp</h2>
                <p class="text-muted-foreground mt-1">Mời họ bằng đúng email này, lần đồng bộ sau việc sẽ tự được giao.</p>
                <ul class="mt-3 grid gap-2">
                    <li v-for="p in unmatched" :key="p.email || p.name" class="flex items-center gap-3">
                        <span class="min-w-0 flex-1"><span class="block truncate font-medium">{{ p.name }}</span><span class="text-muted-foreground block truncate text-xs">{{ p.email }}</span></span>
                        <span class="text-muted-foreground tabular-nums">{{ p.count }} việc</span>
                    </li>
                </ul>
                <Link :href="`${base}/settings`" class="btn btn-outline btn-sm mt-4">Mời thành viên</Link>
            </section>
        </div>
    </div>
</template>
