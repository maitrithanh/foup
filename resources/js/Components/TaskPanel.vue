<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, CornerDownRight, ExternalLink, Paperclip, Plus, Trash2, X } from '@lucide/vue';
import { DialogClose, DialogTitle } from 'reka-ui';
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { ask, eventText, fileSize, find, isClosed, isOverdue, PRIORITIES, REPEATS, STATUSES, toast } from '../lib';
import AssigneePicker from './AssigneePicker.vue';
import Avatar from './Avatar.vue';
import Breadcrumb from './Breadcrumb.vue';
import Collapsible from './Collapsible.vue';
import CommentForm from './CommentForm.vue';
import DatePicker from './DatePicker.vue';
import FileList from './FileList.vue';
import LabelPicker from './LabelPicker.vue';
import OptionIcon from './OptionIcon.vue';
import Picker from './Picker.vue';
import { lang, tr } from '../i18n';

const RichText = defineAsyncComponent(() => import('./RichText.vue'));

const props = defineProps({ task: Object, project: Object, assignable: Array, viewers: Array, labels: Array, base: String, canEdit: Boolean, edits: Object, saving: Boolean, isNew: Boolean });
const emit = defineEmits(['patch', 'save', 'leave']);
const url = computed(() => `${props.base}/${props.task.number}`);
const errors = computed(() => usePage().props.errors ?? {});

// Tên và mô tả nằm trong `edits` tới khi bấm Lưu hoặc đóng; các thuộc tính khác lưu ngay khi chọn.
const title = computed({
    get: () => props.edits.title ?? props.task.title,
    set: (v) => (v === props.task.title ? delete props.edits.title : (props.edits.title = v)),
});
const dirty = computed(() => Object.keys(props.edits).length > 0);
const discard = () => {
    Object.keys(props.edits).forEach((k) => delete props.edits[k]);
    editing.value = false;
};

// Mô tả mặc định chỉ để xem; bấm vào mới mở trình soạn thảo.
const description = ref();
const editing = ref(props.isNew || 'description' in props.edits);
const editDescription = (e) => {
    if (e.target.closest('a') || !getSelection().isCollapsed) return; // mở liên kết hoặc bôi đen để chép
    editing.value = true;
};
const settle = () => !props.isNew && !('description' in props.edits) && (editing.value = false);
watch(() => props.saving, (now) => now || settle());
// composedPath: nút trong trình soạn thảo có thể đã bị gỡ khỏi trang khi sự kiện tới đây.
const clickOutside = (e) => editing.value && !e.composedPath().includes(description.value) && settle();
onMounted(() => document.addEventListener('click', clickOutside));
onBeforeUnmount(() => document.removeEventListener('click', clickOutside));
// Chuyển sang việc khác hoặc bấm Back khi đang sửa dở thì vẫn lưu.
onBeforeUnmount(() => emit('leave', props.task.number));
const save = (data) => emit('patch', props.task.number, data);
const saveAssignees = (ids) => {
    const people = [...props.assignable, ...props.task.assignees];
    save({ assignees: ids.map((id) => people.find((u) => u.id === id)).sort((a, b) => a.name.localeCompare(b.name, 'vi')) });
};
const subtask = useForm({ title: '', parent_id: props.task.id });
const addSubtask = () => subtask.post(`${props.base}/tasks`, { preserveScroll: true, onSuccess: () => subtask.reset('title') });
// Mở việc hoặc có bình luận mới thì hiện phần mới nhất.
const thread = ref();
const toLatest = () => thread.value && (thread.value.scrollTop = thread.value.scrollHeight);
onMounted(toLatest);
watch(() => props.task.comments.length, toLatest, { flush: 'post' });
// Bình luận và lịch sử chung một dòng thời gian; cùng lúc thì thay đổi đứng trước.
const timeline = computed(() => [...(props.task.events ?? []).map((e) => ({ ...e, event: true })), ...props.task.comments]
    .sort((a, b) => a.created_at.localeCompare(b.created_at)));
// Tách nội dung để tô đậm tên được nhắc.
const parts = (c) => {
    if (!c.mentions?.length) return [{ text: c.body }];
    const names = c.mentions.map((m) => m.name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).sort((a, b) => b.length - a.length);
    return c.body.split(new RegExp(`(@(?:${names.join('|')})(?![\\p{L}\\p{N}]))`, 'iu')).map((text, i) => ({ text, mention: i % 2 === 1 }));
};

const page = usePage();
const uploading = ref(0);
const upload = async (list) => {
    for (const file of [...list]) {
        if (file.size > page.props.maxUpload) {
            toast(tr(':name vượt quá :size', { name: file.name, size: fileSize(page.props.maxUpload) }), 'error');
            continue;
        }
        uploading.value++;
        await new Promise((done) => router.post(`${url.value}/files`, { file }, { async: true, only: ['task'], preserveScroll: true, preserveState: true, onError: (e) => toast(Object.values(e)[0], 'error'), onFinish: done }));
        uploading.value--;
    }
};
const removeFile = async (f) => (await ask(tr('Xoá :name?', { name: f.name }), tr('Không thể hoàn tác.'), tr('Xoá tệp'))) && router.delete(f.url, { preserveScroll: true, preserveState: true });
const mayRemove = (f) => f.user_id === page.props.user.id || props.project.role === 'admin';
const removeComment = async (c) =>
    (await ask(tr('Xoá bình luận này?'), tr('Tệp đính kèm cũng mất. Không thể hoàn tác.'), tr('Xoá bình luận'))) && router.delete(`${url.value}/comments/${c.id}`, { preserveScroll: true });
const remove = async () => {
    const extra = props.task.subtasks.length
        ? tr('Việc này cùng :count việc con vào thùng rác, khôi phục được trong 30 ngày.', { count: props.task.subtasks.length })
        : tr('Việc này vào thùng rác, khôi phục được trong 30 ngày.');
    if (await ask(tr('Xoá “:title”?', { title: props.task.title }), extra, tr('Xoá việc'))) router.delete(url.value);
};
const time = (v) => new Date(v).toLocaleString(lang, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <header class="flex h-13 shrink-0 items-center gap-1 border-b pr-3 pl-5 sm:pl-6">
        <Breadcrumb :project class="mr-auto">{{ isNew ? $t('Việc mới') : `${project.key}-${task.number}` }}</Breadcrumb>
        <a v-if="task.clickup_url" :href="task.clickup_url" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm"><ExternalLink />{{ $t('Mở trong ClickUp') }}</a>
        <button v-if="task.can_delete" class="btn btn-ghost btn-sm btn-icon" :aria-label="$t('Xoá việc')" :title="$t('Xoá việc')" @click="remove"><Trash2 /></button>
        <DialogClose class="btn btn-ghost btn-sm btn-icon" :aria-label="$t('Đóng')" :title="$t('Đóng (Esc)')"><X /></DialogClose>
    </header>

    <!-- Rộng: việc bên trái, bình luận bên phải với ô viết luôn ở đáy. Hẹp: xếp chồng và cuộn chung. -->
    <div class="min-h-0 flex-1 overscroll-contain max-md:overflow-y-auto md:grid" :class="!isNew && 'md:grid-cols-[minmax(0,1fr)_20rem] xl:grid-cols-[minmax(0,1fr)_24rem]'">
        <DialogTitle class="sr-only">{{ isNew ? $t('Việc mới') : task.title }}</DialogTitle>
        <div class="min-h-0 overscroll-contain p-5 md:overflow-y-auto md:px-8 md:py-6">
            <Link v-if="task.parent" :href="`${base}/${task.parent.number}`" preserve-state preserve-scroll class="text-muted-foreground hover:text-foreground mb-2 flex items-center gap-1.5">
                <CornerDownRight class="size-3.5 shrink-0" aria-hidden="true" /><span class="truncate">{{ $t('Thuộc :title', { title: task.parent.title }) }}</span>
            </Link>
            <textarea
                v-model="title" :aria-label="$t('Tên việc')" :placeholder="isNew ? $t('Việc cần làm là gì?') : $t('Tên việc')" rows="1" maxlength="255" :readonly="!canEdit"
                class="field-sizing-content block w-full resize-none rounded-md text-xl leading-snug font-semibold tracking-tight outline-offset-4"
                @keydown.enter.prevent="$emit('save')"
            />
            <p v-if="errors.title" role="alert" class="text-destructive mt-1">{{ errors.title }}</p>
            <dl class="mt-4 grid grid-cols-[5.5rem_minmax(0,1fr)] items-center gap-y-0.5 xl:grid-cols-[5.5rem_minmax(0,1fr)_5.5rem_minmax(0,1fr)] [&_dt]:text-muted-foreground">
                <dt>{{ $t('Trạng thái') }}</dt>
                <dd><Picker variant="ghost" :label="$t('Trạng thái')" :options="STATUSES" :disabled="!canEdit" :model-value="task.status" @update:model-value="save({ status: $event })" /></dd>
                <dt>{{ $t('Người làm') }}</dt>
                <dd><AssigneePicker :users="assignable" :assignees="task.assignees" :disabled="!canEdit" @save="saveAssignees" /></dd>
                <dt>{{ $t('Ưu tiên') }}</dt>
                <dd><Picker variant="ghost" :label="$t('Ưu tiên')" :options="PRIORITIES" :disabled="!canEdit" :model-value="task.priority" @update:model-value="save({ priority: $event })" /></dd>
                <dt>{{ $t('Lặp lại') }}</dt>
                <dd><Picker variant="ghost" :label="$t('Lặp lại')" :options="REPEATS" :disabled="!canEdit" :model-value="task.repeat ?? 'none'" @update:model-value="save({ repeat: $event === 'none' ? null : $event })" /></dd>
                <dt>{{ $t('Thời gian') }}</dt>
                <dd class="flex flex-wrap items-center xl:col-span-3">
                    <DatePicker :label="$t('Bắt đầu')" :placeholder="$t('Bắt đầu')" :disabled="!canEdit" :model-value="task.start_date" @update:model-value="save({ start_date: $event })" />
                    <ArrowRight class="text-muted-foreground size-3.5" aria-hidden="true" />
                    <DatePicker :label="$t('Hạn chót')" :placeholder="$t('Hạn chót')" :disabled="!canEdit" :overdue="isOverdue(task)" :model-value="task.due_date" @update:model-value="save({ due_date: $event })" />
                </dd>
                <dt>{{ $t('Nhãn') }}</dt>
                <dd class="xl:col-span-3"><LabelPicker :labels :selected="task.labels" :disabled="!canEdit" @save="save({ labels: $event })" /></dd>
            </dl>
            <p v-if="errors.due_date || errors.start_date" role="alert" class="text-destructive mt-2">{{ errors.due_date || errors.start_date }}</p>
            <section ref="description" class="mt-6">
                <div class="flex h-7 items-center justify-between">
                    <h2>{{ $t('Mô tả') }}</h2>
                    <button v-if="canEdit && !editing && task.description" class="btn btn-ghost btn-sm" :aria-label="$t('Sửa mô tả')" @click="editing = true">{{ $t('Sửa') }}</button>
                </div>
                <RichText
                    v-if="editing" class="mt-1.5" :html="edits.description ?? task.description" editable :autofocus="!isNew" :label="$t('Mô tả')" :upload="`${base}/files`"
                    :placeholder="$t('Thêm bối cảnh, liên kết, tiêu chí hoàn thành')" @change="edits.description = $event"
                />
                <Collapsible v-else-if="task.description" class="mt-1" :class="canEdit && 'hover:bg-muted/50 -mx-2 cursor-text rounded-lg px-2 py-1'" @click="canEdit && editDescription($event)">
                    <RichText :html="task.description" />
                </Collapsible>
                <button v-else-if="canEdit" class="text-muted-foreground hover:bg-muted/50 -mx-2 mt-1 block w-[calc(100%+1rem)] rounded-lg px-2 py-2 text-left" @click="editing = true">{{ $t('Thêm mô tả') }}</button>
                <p v-else class="text-muted-foreground mt-1">{{ $t('Chưa có mô tả.') }}</p>
            </section>
            <section v-if="!isNew && (canEdit || task.files.length)" class="mt-6" @dragover.prevent @drop.prevent="canEdit && upload($event.dataTransfer.files)">
                <div class="flex h-7 items-center justify-between">
                    <h2>{{ $t('Tệp đính kèm') }} <span v-if="task.files.length" class="text-muted-foreground font-normal tabular-nums">{{ task.files.length }}</span></h2>
                    <label v-if="canEdit" class="btn btn-ghost btn-sm focus-within:ring-ring/30 cursor-pointer focus-within:ring-3"><Paperclip />{{ uploading ? $t('Đang tải lên…') : $t('Thêm tệp') }}<input type="file" multiple class="sr-only" :aria-label="$t('Đính kèm vào việc')" :disabled="uploading > 0" @change="upload($event.target.files); $event.target.value = ''" /></label>
                </div>
                <FileList v-if="task.files.length" :files="task.files" :can-delete="canEdit ? mayRemove : undefined" class="mt-2" @remove="removeFile" />
            </section>
            <section v-if="!isNew && !task.parent && (canEdit || task.subtasks.length)" class="mt-6">
                <h2>{{ $t('Việc con') }} <span v-if="task.subtasks.length" class="text-muted-foreground font-normal tabular-nums">{{ task.subtasks.filter((s) => s.status === 'done').length }}/{{ task.subtasks.length }}</span></h2>
                <ul class="mt-1.5">
                    <li v-for="s in task.subtasks" :key="s.id">
                        <Link :href="`${base}/${s.number}`" preserve-state preserve-scroll class="hover:bg-muted -mx-2 flex min-h-8 items-center gap-2 rounded-md px-2 py-1">
                            <OptionIcon :option="find(STATUSES, s.status)" /><span class="min-w-0 break-words" :class="{ 'text-muted-foreground': isClosed(s) }">{{ s.title }}</span>
                        </Link>
                    </li>
                </ul>
                <form v-if="canEdit" class="mt-1.5 flex gap-2" @submit.prevent="addSubtask">
                    <input v-model="subtask.title" :aria-label="$t('Tên việc con')" :placeholder="$t('Thêm việc con')" required maxlength="255" class="field" />
                    <button class="btn btn-outline btn-icon" :aria-label="$t('Thêm việc con')" :disabled="subtask.processing"><Plus /></button>
                </form>
            </section>
        </div>
        <aside v-if="!isNew" :aria-label="$t('Bình luận')" class="bg-muted/40 flex min-h-0 flex-col max-md:border-t md:border-l">
            <h2 class="flex h-11 shrink-0 items-center gap-2 px-4 md:border-b">{{ $t('Bình luận') }} <span v-if="task.comments.length" class="text-muted-foreground font-normal tabular-nums">{{ task.comments.length }}</span></h2>
            <div ref="thread" class="flex min-h-0 flex-1 flex-col gap-3 overscroll-contain px-4 pb-4 md:overflow-y-auto md:pt-4">
                <p class="text-muted-foreground flex items-center gap-2 text-xs">
                    <span class="bg-muted-foreground/50 mx-2 size-1.5 shrink-0 rounded-full" aria-hidden="true" />
                    <span class="min-w-0 flex-1 truncate">{{ $t(':value tạo việc này', { value: task.creator?.name ?? (task.clickup_url ? 'ClickUp' : $t('Tài khoản đã xoá')) }) }}</span>
                    <time :datetime="task.created_at" class="shrink-0">{{ time(task.created_at) }}</time>
                </p>
                <template v-for="c in timeline" :key="(c.event ? 'e' : 'c') + c.id">
                <p v-if="c.event" class="text-muted-foreground flex items-start gap-2 text-xs">
                    <span class="bg-muted-foreground/50 mx-2 mt-1.25 size-1.5 shrink-0 rounded-full" aria-hidden="true" />
                    <span class="line-clamp-3 min-w-0 flex-1 break-words"><span class="text-foreground font-medium">{{ c.user?.name ?? $t('Tài khoản đã xoá') }}</span> {{ eventText(c) }}</span>
                    <time :datetime="c.created_at" class="shrink-0">{{ time(c.created_at) }}</time>
                </p>
                <article v-else class="group bg-background rounded-xl border p-3">
                    <header class="relative flex h-6 items-center gap-2">
                        <Avatar :user="c.user ?? { id: 0, name: '?' }" />
                        <span class="min-w-0 truncate text-[0.8125rem] font-semibold">{{ c.user?.name ?? (c.author_name ? `${c.author_name} (ClickUp)` : $t('Tài khoản đã xoá')) }}</span>
                        <time :datetime="c.created_at" class="text-muted-foreground ml-auto shrink-0 text-xs" :class="c.can_delete && 'group-focus-within:opacity-0 group-hover:opacity-0 pointer-coarse:mr-7 pointer-coarse:opacity-100!'">{{ time(c.created_at) }}</time>
                        <button v-if="c.can_delete" class="text-muted-foreground hover:text-destructive absolute -right-1 grid size-6 place-items-center rounded opacity-0 group-hover:opacity-100 focus-visible:opacity-100 pointer-coarse:opacity-100" :aria-label="$t('Xoá bình luận')" :title="$t('Xoá')" @click="removeComment(c)"><Trash2 class="size-3.5" /></button>
                    </header>
                    <p v-if="c.body" class="mt-2 leading-relaxed break-words whitespace-pre-wrap"><span v-for="(p, i) in parts(c)" :key="i" :class="p.mention && 'text-primary font-medium'">{{ p.text }}</span></p>
                    <FileList v-if="c.files.length" :files="c.files" class="mt-2" />
                </article>
                </template>
            </div>
            <CommentForm :url="`${url}/comments`" :people="viewers" />
        </aside>
    </div>

    <footer v-if="canEdit" class="flex h-14 shrink-0 items-center gap-2 border-t px-5 sm:px-6">
        <template v-if="isNew">
            <DialogClose class="btn btn-outline ml-auto">{{ $t('Huỷ') }}</DialogClose>
            <button class="btn btn-primary" :disabled="!title.trim() || saving" @click="$emit('save')">{{ $t('Tạo việc') }}</button>
        </template>
        <template v-else>
        <p role="status" class="text-muted-foreground mr-auto">{{ saving ? $t('Đang lưu…') : dirty ? $t('Có thay đổi chưa lưu') : $t('Đã lưu') }}</p>
        <button v-if="dirty && !saving" class="btn btn-ghost" @click="discard">{{ $t('Bỏ thay đổi') }}</button>
        <button class="btn btn-primary" :title="$t('Lưu (Ctrl+S)')" :disabled="!dirty || saving" @click="$emit('save')">{{ $t('Lưu') }}</button>
        </template>
    </footer>
</template>
