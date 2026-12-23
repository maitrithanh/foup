<script setup>
import { Deferred, Link, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import { CircleCheck, LoaderCircle, RefreshCw, TriangleAlert } from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import Field from '../Components/Field.vue';
import Picker from '../Components/Picker.vue';
import SettingSection from '../Components/SettingSection.vue';
import SettingsTabs from '../Components/SettingsTabs.vue';
import SwitchField from '../Components/SwitchField.vue';
import { ask, toast } from '../lib';
import { lang, tr } from '../i18n';

const props = defineProps({ connection: Object, imported: Array, unmatched: Array, lists: [Array, Object] });
const base = computed(() => `/w/${usePage().props.workspace.slug}`);
const url = computed(() => `${base.value}/clickup`);
const running = computed(() => !!props.connection?.running);

const steps = [tr('Công việc'), tr('Bình luận'), tr('Nhãn và tệp')];
const filled = (i) => (i + 1 < props.connection.step ? 100 : i + 1 === props.connection.step ? props.connection.percent : 0);

const token = useForm({ token: '' });
const connect = () => token.post(url.value, { preserveScroll: true, onSuccess: () => token.reset() });
const disconnect = async () =>
    (await ask(tr('Ngắt kết nối ClickUp?'), tr('Mã API bị xoá khỏi FoUp và việc đồng bộ dừng lại. Dự án đã nhập vẫn còn.'), tr('Ngắt kết nối'))) && router.delete(url.value, { preserveScroll: true });

const { start, stop } = usePoll(2000, { only: ['connection', 'imported', 'unmatched', 'workspace'] }, { autoStart: false });
watch(running, (on, was) => {
    on ? start() : stop();
    if (was && !on) props.connection?.message ? toast(props.connection.message, 'error') : toast(tr('Đã đồng bộ xong'));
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
const time = (v) => new Date(v).toLocaleString(lang, { day: 'numeric', month: 'numeric', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <SettingsTabs />

    <div v-if="!connection?.connected" class="px-4 md:px-6">
        <SettingSection :title="$t('Kết nối ClickUp')" :hint="$t('Đưa việc, bình luận và người làm từ ClickUp sang đây.')">
            <form class="grid gap-4" @submit.prevent="connect">
                <Field v-model="token.token" :label="$t('Mã API')" type="password" placeholder="pk_..." required autocomplete="off" :hint="$t('Mã được mã hoá khi lưu. FoUp chỉ đọc, không sửa gì bên ClickUp.')" :error="token.errors.token" />
                <button class="btn btn-primary justify-self-start" :disabled="token.processing"><LoaderCircle v-if="token.processing" class="animate-spin" />{{ $t('Kết nối') }}</button>
            </form>
        </SettingSection>
        <SettingSection :title="$t('Lấy mã API ở đâu')" :hint="$t('Mỗi người có một mã riêng trong ClickUp.')">
            <ol class="text-muted-foreground grid list-decimal gap-1.5 pl-5">
                <li>{{ $t('Trong ClickUp, bấm ảnh đại diện rồi chọn') }} <b class="text-foreground font-medium">Settings</b>.</li>
                <li>{{ $t('Mở mục') }} <b class="text-foreground font-medium">ClickUp API</b> {{ $t('hoặc') }} <b class="text-foreground font-medium">Apps</b>{{ $t(', tìm phần API Token.') }}</li>
                <li>{{ $t('Bấm') }} <b class="text-foreground font-medium">Generate</b> {{ $t('rồi sao chép mã bắt đầu bằng pk_.') }}</li>
            </ol>
            <p v-if="imported.length">{{ $t('Lần kết nối trước đã nhập :count danh sách. Kết nối lại sẽ làm tiếp, không tạo trùng.', { count: imported.length }) }}</p>
        </SettingSection>
    </div>

    <div v-else class="px-4 md:px-6">
        <SettingSection :title="running ? $t('Đang đồng bộ') : connection.failed ? $t('Lần đồng bộ gần nhất chưa xong') : connection.synced_at ? $t('Đã đồng bộ') : $t('Đã kết nối')" :hint="$t('Kết nối bởi :value', { value: connection.by ?? $t('tài khoản đã xoá') })">
            <div class="flex items-center gap-3">
                <component :is="running ? LoaderCircle : connection.failed ? TriangleAlert : CircleCheck" class="size-5 shrink-0" :class="running ? 'text-primary animate-spin' : connection.failed ? 'text-destructive' : 'text-success'" aria-hidden="true" />
                <p role="status" class="min-w-0 flex-1 break-words">
                    <template v-if="running">{{ $t(':message. Bạn có thể rời trang này.', { message: connection.message }) }}</template>
                    <template v-else-if="connection.failed">{{ connection.message }}</template>
                    <template v-else-if="connection.synced_at">{{ $t('Lần cuối :value', { value: time(connection.synced_at) }) }}</template>
                    <template v-else>{{ $t('Chọn danh sách rồi bấm đồng bộ.') }}</template>
                </p>
                <button class="btn btn-danger btn-sm" @click="disconnect">{{ $t('Ngắt kết nối') }}</button>
            </div>
            <ol v-if="running" class="grid grid-cols-3 gap-3 text-xs">
                <li v-for="(label, i) in steps" :key="label" :aria-current="i + 1 === connection.step ? 'step' : null" :class="i + 1 > connection.step && 'text-muted-foreground'">
                    <div role="progressbar" :aria-label="label" :aria-valuenow="filled(i)" class="bg-border h-1.5 overflow-hidden rounded-full"><div class="bg-primary h-full rounded-full" :style="{ width: `${filled(i)}%` }" /></div>
                    <p class="mt-1.5 flex justify-between gap-2 font-medium"><span class="truncate">{{ label }}</span><span class="tabular-nums">{{ filled(i) }}%</span></p>
                </li>
            </ol>
        </SettingSection>

        <SettingSection :title="$t('Danh sách đồng bộ')" :hint="$t('Mỗi danh sách ClickUp thành một dự án, thư mục giữ nguyên.')">
            <Picker v-if="connection.teams.length > 1" class="max-w-52" label="Workspace ClickUp" :disabled="running" :options="connection.teams.map((t) => ({ value: t.id, label: t.name }))" :model-value="connection.team_id" @update:model-value="router.patch(url, { team_id: $event }, { preserveScroll: true })" />
            <div class="rounded-lg border">
            <Deferred data="lists">
                <template #fallback><p class="text-muted-foreground flex items-center gap-2 p-5"><LoaderCircle class="size-4 animate-spin" />{{ $t('Đang tải danh sách từ ClickUp') }}</p></template>
                <p v-if="lists?.error" role="alert" class="text-destructive p-5">{{ lists.error }}</p>
                <p v-else-if="!groups.length" class="text-muted-foreground p-5">{{ $t('Workspace này chưa có danh sách nào mà mã của bạn xem được.') }}</p>
                <template v-else>
                    <fieldset :disabled="running" class="max-h-[60vh] overflow-y-auto p-3">
                        <div v-for="[name, items] in groups" :key="name" class="mb-2">
                            <label class="flex min-h-9 items-center gap-2.5 px-2 font-medium"><input type="checkbox" class="checkbox" :checked="all(items)" :indeterminate="!all(items) && items.some((l) => picked.has(l.id))" @change="toggleAll(items)" />{{ name }}</label>
                            <label v-for="l in items" :key="l.id" class="hover:bg-muted/60 ml-6 flex min-h-9 items-center gap-2.5 rounded-md px-2">
                                <input type="checkbox" class="checkbox" :checked="picked.has(l.id)" @change="toggle(l.id)" />
                                <span class="min-w-0 flex-1 truncate">{{ l.name }}</span>
                                <span v-if="l.private" class="badge">{{ $t('Riêng tư') }}</span>
                                <span class="text-muted-foreground text-xs tabular-nums">{{ $t(':count việc', { count: l.count }) }}</span>
                            </label>
                        </div>
                    </fieldset>
                    <div class="grid gap-4 border-t p-5">
                        <SwitchField v-model="isPrivate" :disabled="running" :label="$t('Đặt dự án mới là riêng tư')" :hint="$t('Danh sách trong Space riêng tư luôn thành dự án riêng tư.')" />
                        <button class="btn btn-primary justify-self-start" :disabled="running || !visible.length || sync.processing" @click="startSync"><RefreshCw :class="{ 'animate-spin': running }" />{{ running ? $t('Đang đồng bộ') : $t('Đồng bộ :count danh sách', { count: visible.length }) }}</button>
                    </div>
                </template>
            </Deferred>
            </div>
        </SettingSection>

            <SettingSection v-if="imported.length" :title="$t('Đã nhập')" :hint="$t('Dự án tạo từ danh sách ClickUp.')">
                <ul class="divide-y rounded-lg border">
                    <li v-for="l in imported" :key="l.clickup_id" class="flex min-h-11 items-center gap-3 px-3 py-2">
                        <Link v-if="l.project" :href="`${base}/p/${l.project.key}`" class="min-w-0 flex-1 truncate font-medium hover:underline">{{ l.project.name }}</Link>
                        <span v-else class="text-muted-foreground min-w-0 flex-1 truncate">{{ l.name }}{{ l.deleted ? ` ${$t('(dự án đã xoá)')}` : '' }}</span>
                        <span v-if="!l.enabled" class="badge">{{ $t('Ngừng đồng bộ') }}</span>
                        <span class="text-muted-foreground tabular-nums">{{ $t(':count việc', { count: l.tasks_count }) }}</span>
                    </li>
                </ul>
            </SettingSection>

            <SettingSection v-if="unmatched.length" :title="$t('Người chưa có trong FoUp')" :hint="$t('Mời họ bằng đúng email này, lần đồng bộ sau việc sẽ tự được giao.')">
                <ul class="divide-y rounded-lg border">
                    <li v-for="p in unmatched" :key="p.email || p.name" class="flex items-center gap-3 px-3 py-2">
                        <span class="min-w-0 flex-1"><span class="block truncate font-medium">{{ p.name }}</span><span class="text-muted-foreground block truncate text-xs">{{ p.email }}</span></span>
                        <span class="text-muted-foreground tabular-nums">{{ $t(':count việc', { count: p.count }) }}</span>
                    </li>
                </ul>
                <Link :href="`${base}/settings`" class="btn btn-outline btn-sm justify-self-start">{{ $t('Mời thành viên') }}</Link>
            </SettingSection>
    </div>
</template>
