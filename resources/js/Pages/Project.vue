<script setup>
import { Head, Link, router, usePage, usePoll } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { AlignLeft, ChevronRight, Plus, Search } from '@lucide/vue';
import { DialogContent, DialogPortal, DialogRoot } from 'reka-ui';
import AssigneePicker from '../Components/AssigneePicker.vue';
import AvatarStack from '../Components/AvatarStack.vue';
import Collapsible from '../Components/Collapsible.vue';
import DatePicker from '../Components/DatePicker.vue';
import Icon from '../Components/Icon.vue';
import InlineCell from '../Components/InlineCell.vue';
import LabelChip from '../Components/LabelChip.vue';
import OptionIcon from '../Components/OptionIcon.vue';
import Picker from '../Components/Picker.vue';
import ProjectHeader from '../Components/ProjectHeader.vue';
import StatusChip from '../Components/StatusChip.vue';
import TaskPanel from '../Components/TaskPanel.vue';
import { view } from '../projectView';
import { ask, day, find, isClosed, isOverdue, PRIORITIES, repeatLabel, STATUSES, toast, userOption, quiet } from '../lib';
import { tr } from '../i18n';

const RichText = defineAsyncComponent(() => import('../Components/RichText.vue'));

const props = defineProps({ project: Object, tasks: Array, assignable: Array, viewers: Array, labels: Array, task: Object });
const page = usePage();
const base = computed(() => `/w/${page.props.workspace.slug}/p/${props.project.key}`);
const canEdit = computed(() => props.project.role !== 'viewer');

const search = ref('');
const who = ref('all');
const label = ref(0);
const labelOptions = computed(() => [{ value: 0, label: tr('Mọi nhãn') }, ...props.labels.map((l) => ({ value: l.id, label: l.name }))]);
const people = computed(() => [
    { value: 'all', label: tr('Mọi người') },
    { value: 'none', label: tr('Chưa giao') },
    ...props.assignable.map((u) => ({ ...userOption(u), label: u.id === page.props.user.id ? tr(':name (tôi)', { name: u.name }) : u.name })),
]);

const shown = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.tasks
        .filter((t) => (!q || t.title.toLowerCase().includes(q) || `${props.project.key}-${t.number}`.toLowerCase() === q)
            && (!label.value || t.labels.some((l) => l.id === label.value))
            && (who.value === 'all' || (who.value === 'none' ? !t.assignees.length : t.assignees.some((u) => u.id === who.value))))
        .sort((a, b) => a.position - b.position || a.id - b.id);
});
const groups = computed(() => STATUSES.map((s) => ({ ...s, status: s.value, items: shown.value.filter((t) => t.status === s.value) })));

// Đang lọc thì chỉ hiện nhóm có kết quả; không lọc thì nhóm đang mở luôn hiện để còn thêm việc.
const filtering = computed(() => !!search.value.trim() || who.value !== 'all' || !!label.value);
const listGroups = computed(() => groups.value.filter((g) => g.items.length || (canEdit.value && !filtering.value && !isClosed(g))));
const folded = ref(JSON.parse(localStorage.getItem('folded') ?? '["cancelled"]'));
const fold = (status, open) => {
    folded.value = open ? folded.value.filter((s) => s !== status) : [...new Set([...folded.value, status])];
    localStorage.setItem('folded', JSON.stringify(folded.value));
};

const total = computed(() => props.tasks.filter((t) => t.status !== 'cancelled').length);
const done = computed(() => props.tasks.filter((t) => t.status === 'done').length);
const percent = computed(() => (total.value ? Math.round((done.value / total.value) * 100) : 0));

const saved = (t, { assignees, labels, ...data }) => {
    if (labels) return labels.length ? tr('Đã gắn nhãn :value', { value: labels.map((l) => l.name).join(', ') }) : tr('Đã gỡ hết nhãn');
    if ('repeat' in data) return data.repeat ? tr('Đã đặt lặp lại :value', { value: repeatLabel(data.repeat).toLowerCase() }) : tr('Đã tắt lặp lại');
    if (data.status && data.status !== t?.status) return tr('Đã chuyển sang “:value”', { value: find(STATUSES, data.status).label });
    if ('position' in data) return tr('Đã sắp xếp lại');
    if (data.priority) return data.priority === 'none' ? tr('Đã bỏ ưu tiên') : tr('Đã đặt ưu tiên “:value”', { value: find(PRIORITIES, data.priority).label });
    if (assignees) return assignees.length ? tr('Đã giao cho :value', { value: assignees.map((u) => u.name).join(', ') }) : tr('Đã bỏ người làm');
    if ('due_date' in data) return data.due_date ? tr('Đã đặt hạn chót :value', { value: day(data.due_date) }) : tr('Đã bỏ hạn chót');
    if ('start_date' in data) return data.start_date ? tr('Đã đặt ngày bắt đầu :value', { value: day(data.start_date) }) : tr('Đã bỏ ngày bắt đầu');
    return tr('Đã lưu thay đổi');
};
// Người làm và nhãn hiện ngay bằng cả đối tượng, nhưng gửi đi bằng id và tên.
const patch = (number, { assignees, labels, ...data }, { close = false, onSuccess, ...options } = {}) => {
    const shownData = { ...data, ...(assignees && { assignees }), ...(labels && { labels }) };
    const message = saved(props.tasks.find((t) => t.number === number), shownData);
    options.onSuccess = () => {
        toast(message);
        onSuccess?.();
    };
    router
        .optimistic((p) => ({
            tasks: p.tasks.map((t) => (t.number === number
                ? { ...t, ...shownData }
                : t)),
            ...(p.task?.number === number && { task: { ...p.task, ...shownData } }),
        }))
        .patch(`${base.value}/${number}`, { ...data, ...(assignees && { assignee_ids: assignees.map((u) => u.id) }), ...(labels && { labels: labels.map((l) => l.name) }), ...(close && { close }) }, { preserveScroll: true, preserveState: true, ...(!close && { async: true, only: ['tasks', 'task', 'labels', 'workspace'] }), ...options });
};

// Tên và mô tả đang sửa, theo số của việc. Chỉ xoá khi server đã lưu, nên lưu lỗi thì chữ vẫn còn.
const edits = reactive({});
const saving = ref(null);
const saveEdits = (number, close = false) => {
    if (!edits[number]?.title?.trim()) delete edits[number]?.title;
    const data = { ...edits[number] };
    if (!Object.keys(data).length || saving.value === number) return false;
    saving.value = number;
    patch(number, data, {
        close,
        onSuccess: () => Object.keys(data).forEach((k) => edits[number][k] === data[k] && delete edits[number][k]),
        onFinish: () => {
            saving.value = null;
            if (close && Object.keys(edits[number]).length) closed.value = null; // chưa lưu được: mở lại
        },
    });
    return true;
};
const warn = (e) => Object.values(edits).some((d) => Object.keys(d).length) && e.preventDefault();
window.addEventListener('beforeunload', warn);

// Đóng ngay khi bấm, không chờ server; giữ việc cuối cùng để hiệu ứng đóng còn nội dung.
const closed = ref(null);
const shownTask = ref(null);
watch(() => props.task, (t) => {
    if (!t) return;
    edits[t.number] ??= {};
    shownTask.value = t;
}, { immediate: true });
const close = () => {
    const { id, number } = props.task;
    closed.value = id;
    // Có sửa thì một yêu cầu vừa lưu vừa về danh sách, thay vì hai yêu cầu chạy chồng nhau.
    if (!saveEdits(number, true)) router.visit(base.value, { preserveState: true, preserveScroll: true });
};
// Việc vừa đóng chỉ mở lại khi người dùng chuyển tới một việc, không phải vì dữ liệu cũ về muộn.
const off = router.on('before', ({ detail: { visit } }) => {
    const leaving = visit.method === 'get' && !visit.only.length;
    if (leaving && creating.value && Object.keys(edits.new).length) {
        cancelCreate().then(() => creating.value || router.visit(visit.url));
        return false;
    }
    if (visit.method === 'get' && !visit.only.length && visit.url.pathname !== base.value) closed.value = null;
});
// Thấy thay đổi của người khác mà không cần tải lại. Đang lưu hoặc kéo thả thì bỏ lượt, và lưu thì huỷ lượt đang chạy, để dữ liệu cũ không đè lên.
// ponytail: mỗi lượt tải lại cả danh sách; hàng trăm người cùng mở thì chuyển sang websocket.
let writes = 0;
let poll = null;
const isWrite = (e) => e.detail.visit.method !== 'get';
const offWrites = [router.on('start', (e) => isWrite(e) && (writes++, poll?.cancel())), router.on('finish', (e) => isWrite(e) && writes--)];
usePoll(15_000, { only: ['tasks', 'task', 'labels', 'workspace'], ...quiet, onBefore: () => !writes && !dragging.value, onCancelToken: (token) => (poll = token), onFinish: () => (poll = null) });
// Tải sẵn trình soạn thảo khi rảnh, để popup đầu tiên hiện đủ ngay.
onMounted(() => setTimeout(() => import('../Components/RichText.vue'), 300));
onUnmounted(() => {
    off();
    offWrites.forEach((f) => f());
    window.removeEventListener('beforeunload', warn);
});

// Việc mới dùng chung popup với việc có sẵn; mọi thứ giữ ở đây tới khi bấm Tạo việc.
const creating = ref(false);
const add = (status) => {
    edits.new = {};
    shownTask.value = { id: 'new', number: 'new', title: '', description: null, status, priority: 'none', assignees: [], start_date: null, due_date: null, repeat: null, labels: [], subtasks: [], comments: [] };
    creating.value = true;
};
const create = () => {
    const { title, description } = edits.new;
    if (!title?.trim() || saving.value === 'new') return;
    const { status, priority, start_date, due_date, repeat, labels, assignees } = shownTask.value;
    saving.value = 'new';
    router.post(`${base.value}/tasks`, { title, description, status, priority, start_date, due_date, repeat, labels: labels.map((l) => l.name), assignee_ids: assignees.map((u) => u.id) }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { creating.value = false; edits.new = {}; },
        onFinish: () => (saving.value = null),
    });
};
const cancelCreate = async () => {
    if (Object.keys(edits.new).length && !(await ask(tr('Bỏ việc đang tạo?'), tr('Nội dung vừa nhập sẽ mất.'), tr('Bỏ')))) return;
    creating.value = false;
    edits.new = {};
};
const dialogOpen = computed(() => creating.value || (!!props.task && props.task.id !== closed.value));
// Bấm thanh bên hay thông báo không phải là đóng popup; đi trang khác thì phần đang sửa tự lưu.
const keepOpen = (e) => e.target.closest?.('#sidebar, [data-sonner-toaster]') && e.preventDefault();
const assign = (t, ids) => {
    const known = [...props.assignable, ...t.assignees];
    patch(t.number, { assignees: ids.map((id) => known.find((u) => u.id === id)).sort((a, b) => a.name.localeCompare(b.name, 'vi')) });
};
const isNew = computed(() => shownTask.value?.number === 'new');
const change = (number, data) => (isNew.value ? Object.assign(shownTask.value, data) : patch(number, data));
const submit = () => (isNew.value ? create() : canEdit.value && saveEdits(shownTask.value.number));

// ponytail: vị trí là trung điểm số thực, hết độ chính xác sau ~50 lần chèn cùng một khe; khi đó đánh số lại cả cột.
const open = (t) => `${base.value}/${t.number}`;
const dragging = ref(null);
const over = ref(null);
const drop = (group, before) => {
    const moved = dragging.value;
    dragging.value = over.value = null;
    if (!moved || before?.id === moved.id) return;
    const items = group.items.filter((t) => t.id !== moved.id);
    const i = before ? items.findIndex((t) => t.id === before.id) : items.length;
    const prev = items[i - 1]?.position;
    const next = items[i]?.position;
    const position = prev == null ? (next ?? 1000) - (next == null ? 0 : 1000) : next == null ? prev + 1000 : (prev + next) / 2;
    patch(moved.number, { status: group.status, position });
};
</script>

<template>
    <Head :title="task ? task.title : project.name" />
    <!-- inert: khi popup mở, phím Tab và trình đọc màn hình bỏ qua danh sách phía sau. -->
    <div :inert="dialogOpen">
        <ProjectHeader :project current="tasks">
            <div class="text-muted-foreground flex items-center gap-2 text-xs tabular-nums" role="img" :aria-label="$t('Đã xong :done trên :count việc', { done, count: total })">
                <span class="bg-border h-1.5 w-16 overflow-hidden rounded-full"><span class="bg-success block h-full rounded-full" :style="{ width: `${percent}%` }" /></span>
                {{ done }}/{{ total }}
            </div>
        </ProjectHeader>

        <div class="px-4 py-4 md:px-6">
            <Collapsible v-if="project.description" class="mb-4 max-w-5xl"><RichText :html="project.description" class="text-muted-foreground" /></Collapsible>
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative w-full sm:w-60">
                    <Search class="text-muted-foreground pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2" aria-hidden="true" />
                    <input v-model="search" type="search" :aria-label="$t('Tìm việc')" :placeholder="$t('Tìm việc')" class="field pl-8.5" />
                </div>
                <Picker v-model="who" :label="$t('Lọc theo người làm')" :options="people" class="max-w-52" />
                <Picker v-if="labels.length" v-model="label" :label="$t('Lọc theo nhãn')" :options="labelOptions" class="max-w-44" />
                <button v-if="canEdit" class="btn btn-primary ml-auto" @click="add('todo')"><Plus />{{ $t('Việc mới') }}</button>
            </div>

            <div v-if="view === 'list'" class="@container mt-3">
                <div aria-hidden="true" class="text-muted-foreground bg-background sticky top-22 z-5 hidden h-8 grid-cols-[2rem_4rem_minmax(0,1fr)_10rem_8rem_8rem] items-center gap-x-2 border-b pr-3 pl-6 text-xs @3xl:grid">
                    <span /><span>{{ $t('Mã') }}</span><span>{{ $t('Tên') }}</span><span class="px-2">{{ $t('Người làm') }}</span><span class="px-2">{{ $t('Hạn chót') }}</span><span class="px-2">{{ $t('Ưu tiên') }}</span>
                </div>
                <p v-if="!listGroups.length" class="text-muted-foreground py-14 text-center">{{ filtering ? $t('Không có việc nào khớp bộ lọc.') : $t('Dự án chưa có việc nào.') }}</p>
                <details v-for="g in listGroups" :key="g.status" class="group/section mt-4" :open="filtering || !folded.includes(g.status)" @toggle="filtering || fold(g.status, $event.target.open)">
                    <summary class="flex h-9 w-fit cursor-pointer list-none items-center gap-2 rounded-md pr-2 [&::-webkit-details-marker]:hidden">
                        <ChevronRight class="text-muted-foreground size-4 group-open/section:rotate-90" aria-hidden="true" />
                        <StatusChip :status="g" />
                        <span class="text-muted-foreground tabular-nums">{{ g.items.length }}</span>
                    </summary>
                    <ul class="pl-4">
                        <li
                            v-for="t in g.items" :key="t.id"
                            class="hover:bg-muted/50 grid min-h-11 @3xl:min-h-9 @3xl:py-0.5 grid-cols-[2rem_minmax(0,1fr)_auto] items-center gap-x-2 border-b py-1 pr-3 pl-2 @3xl:grid-cols-[2rem_4rem_minmax(0,1fr)_10rem_8rem_8rem]" :class="{ 'bg-primary/8!': task?.id === t.id }"
                        >
                            <InlineCell :label="$t('Trạng thái của :title: :label', { title: t.title, label: g.label })" :disabled="!canEdit" class="[&>button]:size-8 [&>button]:justify-center [&>button]:p-0">
                                <OptionIcon :option="g" />
                                <template #editor="{ close: done }"><Picker default-open variant="icon" :label="$t('Trạng thái của :title', { title: t.title })" :options="STATUSES" :model-value="t.status" @update:model-value="patch(t.number, { status: $event })" @close="done" /></template>
                            </InlineCell>
                            <span class="text-muted-foreground text-xs tabular-nums @max-3xl:hidden">{{ project.key }}-{{ t.number }}</span>
                            <Link :href="open(t)" preserve-state preserve-scroll class="min-w-0 py-1 break-words @3xl:py-0.5" :class="{ 'text-muted-foreground': isClosed(t) }">
                                <span class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 @3xl:flex-nowrap"><span class="min-w-0 @3xl:line-clamp-1">{{ t.title }}</span><AlignLeft v-if="t.has_description" class="text-muted-foreground size-3.5 shrink-0" :aria-label="$t('Có mô tả')" /><LabelChip v-for="l in t.labels.slice(0, 2)" :key="l.id" :label="l" class="@3xl:shrink-0" /><span v-if="t.labels.length > 2" class="text-muted-foreground shrink-0 text-xs" :title="t.labels.map((l) => l.name).join(', ')">+{{ t.labels.length - 2 }}</span></span>
                                <span v-if="t.parent" class="text-muted-foreground block truncate text-xs">{{ $t('Thuộc :title', { title: t.parent.title }) }}</span>
                                <!-- Khung hẹp: gom thông tin phụ thành một dòng dưới tên. -->
                                <span class="text-muted-foreground mt-0.5 flex flex-wrap items-center gap-x-3 text-xs @3xl:hidden">
                                    <span class="tabular-nums">{{ project.key }}-{{ t.number }}</span>
                                    <span v-if="t.priority !== 'none'" class="flex items-center gap-1"><OptionIcon :option="find(PRIORITIES, t.priority)" class="size-3.5!" />{{ find(PRIORITIES, t.priority).label }}</span>
                                    <span v-if="t.due_date" :class="{ 'text-destructive font-medium': isOverdue(t) }">{{ day(t.due_date) }}</span>
                                </span>
                            </Link>
                            <AvatarStack v-if="t.assignees.length" :users="t.assignees" class="@3xl:hidden" />
                            <InlineCell :label="$t('Người làm :title: :value', { title: t.title, value: t.assignees.map((u) => u.name).join(', ') || $t('chưa giao') })" :disabled="!canEdit" class="@max-3xl:hidden">
                                <template v-if="t.assignees.length"><AvatarStack :users="t.assignees" /><span v-if="t.assignees.length === 1" class="truncate">{{ t.assignees[0].name }}</span></template>
                                <Icon v-else name="userAdd" class="empty text-muted-foreground size-4 opacity-60" />
                                <template #editor="{ close: done }"><AssigneePicker default-open :users="assignable" :assignees="t.assignees" @save="assign(t, $event)" @close="done" /></template>
                            </InlineCell>
                            <InlineCell :label="$t('Hạn chót của :title: :value:late', { title: t.title, value: day(t.due_date) || $t('chưa đặt'), late: isOverdue(t) ? $t(', quá hạn') : '' })" :disabled="!canEdit" class="@max-3xl:hidden">
                                <span v-if="t.due_date" class="tabular-nums" :class="isOverdue(t) ? 'text-destructive font-medium' : 'text-muted-foreground'">{{ day(t.due_date) }}</span>
                                <Icon v-else name="calendarAdd" class="empty text-muted-foreground size-4 opacity-60" />
                                <template #editor="{ close: done }"><DatePicker default-open :label="$t('Hạn chót')" :overdue="isOverdue(t)" :model-value="t.due_date?.slice(0, 10) ?? null" @update:model-value="patch(t.number, { due_date: $event })" @close="done" /></template>
                            </InlineCell>
                            <InlineCell :label="$t('Ưu tiên của :title: :value', { title: t.title, value: find(PRIORITIES, t.priority).label })" :disabled="!canEdit" class="@max-3xl:hidden">
                                <OptionIcon :option="find(PRIORITIES, t.priority)" :class="t.priority === 'none' && 'empty opacity-60'" /><template v-if="t.priority !== 'none'">{{ find(PRIORITIES, t.priority).label }}</template>
                                <template #editor="{ close: done }"><Picker default-open variant="ghost" :label="$t('Ưu tiên')" :options="PRIORITIES" :model-value="t.priority" @update:model-value="patch(t.number, { priority: $event })" @close="done" /></template>
                            </InlineCell>
                        </li>
                        <li v-if="canEdit && !isClosed(g)">
                            <button class="text-muted-foreground hover:bg-muted/50 hover:text-foreground flex h-9 w-full items-center gap-2 rounded-md pl-4 text-[0.8125rem] pointer-coarse:h-11" :aria-label="$t('Thêm việc vào :label', { label: g.label })" @click="add(g.status)"><Plus class="size-4" aria-hidden="true" />{{ $t('Thêm việc') }}</button>
                        </li>
                    </ul>
                </details>
            </div>

            <div v-else class="relative -mx-4 mt-4 flex snap-x scroll-px-4 gap-3 overflow-x-auto px-4 pb-4 md:-mx-6 md:scroll-px-6 md:px-6">
                <section
                    v-for="g in groups" :key="g.status" class="flex w-72 min-w-52 flex-1 snap-start flex-col rounded-xl border p-2 max-md:min-w-[80vw]"
                    :class="dragging && over === g.status ? 'border-ring bg-primary/5' : 'bg-muted/40 border-transparent'"
                    @dragover.prevent="over = g.status" @drop.prevent="drop(g)"
                >
                    <div class="flex h-8 items-center gap-2 px-1.5">
                        <StatusChip :status="g" /><span class="text-muted-foreground tabular-nums">{{ g.items.length }}</span>
                    </div>
                    <ul class="mt-1.5 flex min-h-20 flex-1 flex-col gap-2">
                        <li
                            v-for="t in g.items" :key="t.id" :draggable="canEdit"
                            class="bg-background hover:border-ring rounded-lg border transition-colors" :class="{ 'opacity-40': dragging?.id === t.id, 'border-ring': task?.id === t.id }"
                            @dragstart="dragging = t; $event.dataTransfer.setData('text/plain', t.title)" @dragend="dragging = over = null"
                            @dragover.prevent @drop.prevent.stop="drop(g, t)"
                        >
                            <Link :href="open(t)" preserve-state preserve-scroll draggable="false" class="block rounded-lg p-3">
                                <span class="text-muted-foreground text-xs tabular-nums">{{ project.key }}-{{ t.number }}</span>
                                <span class="mt-0.5 block font-medium break-words">{{ t.title }}</span>
                                <span v-if="t.labels.length" class="mt-2 flex flex-wrap gap-1"><LabelChip v-for="l in t.labels" :key="l.id" :label="l" /></span>
                                <span v-if="t.priority !== 'none' || t.due_date || t.assignees.length" class="text-muted-foreground mt-2.5 flex min-h-6 flex-wrap items-center gap-x-3 gap-y-1.5 text-xs whitespace-nowrap">
                                    <span v-if="t.priority !== 'none'" class="flex items-center gap-1"><OptionIcon :option="find(PRIORITIES, t.priority)" class="size-3.5!" />{{ find(PRIORITIES, t.priority).label }}</span>
                                    <span v-if="t.due_date" :class="{ 'text-destructive font-medium': isOverdue(t) }">{{ day(t.due_date) }}</span>
                                    <AvatarStack v-if="t.assignees.length" :users="t.assignees" class="ml-auto" />
                                </span>
                            </Link>
                        </li>
                        <li v-if="canEdit && !isClosed(g)" key="add">
                            <button class="text-muted-foreground hover:bg-muted hover:text-foreground flex h-9 w-full items-center gap-2 rounded-lg px-2 transition-colors pointer-coarse:h-11" :aria-label="$t('Thêm việc vào :label', { label: g.label })" @click="add(g.status)"><Plus class="size-4 shrink-0" aria-hidden="true" />{{ $t('Thêm việc') }}</button>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </div>

    <DialogRoot :modal="false" :open="dialogOpen" @update:open="$event || (creating ? cancelCreate() : close())">
        <DialogPortal>
            <Transition name="fade"><div v-if="dialogOpen" class="overlay overlay-content" @touchmove.prevent /></Transition>
            <DialogContent
                class="dialog dialog-task" :aria-describedby="undefined" @interact-outside="keepOpen"
                @open-auto-focus.prevent="(isNew ? $event.target.querySelector('textarea') : $event.target).focus()" @keydown.ctrl.s.prevent="submit" @keydown.meta.s.prevent="submit"
            >
                <TaskPanel
                    v-if="shownTask" :key="shownTask.id" :task="shownTask" :is-new :project :assignable :viewers :labels :base :can-edit="canEdit" :edits="edits[shownTask.number]" :saving="saving === shownTask.number"
                    @patch="change" @save="submit" @leave="$event !== 'new' && saveEdits($event)"
                />
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
