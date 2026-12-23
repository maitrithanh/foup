<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AvatarStack from '../Components/AvatarStack.vue';
import Icon from '../Components/Icon.vue';
import OptionIcon from '../Components/OptionIcon.vue';
import { day, find, PRIORITIES, STATUSES, today } from '../lib';
import { tr } from '../i18n';

const props = defineProps({ tasks: Array, progress: Array, recent: Array });
const ws = computed(() => usePage().props.workspace);
const groups = computed(() => {
    const now = today();
    const due = (t) => t.due_date?.slice(0, 10);
    return [
        { name: tr('Quá hạn'), late: true, items: props.tasks.filter((t) => due(t) < now) },
        { name: tr('Hôm nay'), items: props.tasks.filter((t) => due(t) === now) },
        { name: tr('Sắp tới'), items: props.tasks.filter((t) => due(t) > now) },
        { name: tr('Chưa có hạn'), items: props.tasks.filter((t) => !t.due_date) },
    ].filter((g) => g.items.length);
});
const percent = (p) => (p.total ? Math.round((p.done / p.total) * 100) : 0);
// Mọi nhóm dùng chung bộ cột để thẳng hàng từ trên xuống.
const cols = 'md:grid md:grid-cols-[1rem_minmax(0,1fr)_14rem_9rem_7rem]';
</script>

<template>
    <Head :title="$t('Việc của tôi')" />
    <header class="page-header"><h1 class="text-base">{{ $t('Việc của tôi') }}</h1></header>
    <div class="grid grid-cols-1 gap-7 px-4 py-5 md:px-6">
        <div v-if="!tasks.length" class="flex flex-col items-center px-6 py-10 text-center">
            <img :src="'/brand/tasks-empty.webp'" alt="" width="112" height="112" class="size-28 object-contain" />
            <h2 class="mt-3">{{ $t('Không có việc nào đang chờ bạn') }}</h2>
            <p class="text-muted-foreground mt-1 max-w-sm">{{ $t('Mở một dự án và chọn mình ở mục Người làm để việc hiện ở đây.') }}</p>
        </div>
        <section v-for="(g, i) in groups" :key="g.name">
            <h2 class="flex h-9 items-center gap-2" :class="{ 'text-destructive': g.late }">{{ g.name }} <span class="text-muted-foreground font-normal tabular-nums">{{ g.items.length }}</span></h2>
            <div v-if="!i" class="list-head" :class="cols" aria-hidden="true"><span /><span>{{ $t('Tên') }}</span><span>{{ $t('Dự án') }}</span><span>{{ $t('Ưu tiên') }}</span><span>{{ $t('Hạn chót') }}</span></div>
            <ul>
                <li v-for="t in g.items" :key="t.id">
                    <Link :href="`/w/${ws.slug}/p/${t.project.key}/${t.number}`" class="list-row grid grid-cols-[1rem_minmax(0,1fr)_auto] -outline-offset-2" :class="cols">
                        <OptionIcon :option="find(STATUSES, t.status)" />
                        <span class="min-w-0"><span class="block break-words md:truncate">{{ t.title }}</span><span class="text-muted-foreground block truncate text-xs md:hidden">{{ t.project.name }}</span></span>
                        <span class="text-muted-foreground truncate max-md:hidden">{{ t.project.name }}</span>
                        <span class="text-muted-foreground flex items-center gap-1.5 max-md:hidden"><template v-if="t.priority !== 'none'"><OptionIcon :option="find(PRIORITIES, t.priority)" />{{ find(PRIORITIES, t.priority).label }}</template></span>
                        <span class="tabular-nums" :class="g.late ? 'text-destructive font-medium' : 'text-muted-foreground'">{{ day(t.due_date) }}</span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-if="recent.length">
            <h2 class="flex h-9 items-center">{{ $t('Vừa cập nhật') }}</h2>
            <div class="list-head" :class="cols" aria-hidden="true"><span /><span>{{ $t('Tên') }}</span><span>{{ $t('Dự án') }}</span><span>{{ $t('Người làm') }}</span><span>{{ $t('Cập nhật') }}</span></div>
            <ul>
                <li v-for="t in recent" :key="t.id">
                    <Link :href="`/w/${ws.slug}/p/${t.project.key}/${t.number}`" class="list-row grid grid-cols-[1rem_minmax(0,1fr)_auto] -outline-offset-2" :class="cols">
                        <OptionIcon :option="find(STATUSES, t.status)" />
                        <span class="truncate">{{ t.title }}</span>
                        <span class="text-muted-foreground truncate max-md:hidden">{{ t.project.name }}</span>
                        <span class="flex"><AvatarStack v-if="t.assignees.length" :users="t.assignees" /></span>
                        <span class="text-muted-foreground tabular-nums max-md:hidden">{{ day(t.updated_at) }}</span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-if="progress.length">
            <h2 class="flex h-9 items-center">{{ $t('Tiến độ dự án') }}</h2>
            <div class="list-head" :class="cols" aria-hidden="true"><span /><span>{{ $t('Tên') }}</span><span>{{ $t('Tiến độ') }}</span><span>{{ $t('Đã xong') }}</span><span /></div>
            <ul>
                <li v-for="p in progress" :key="p.id">
                    <Link :href="`/w/${ws.slug}/p/${p.key}`" class="list-row grid grid-cols-[1rem_minmax(0,1fr)_auto] -outline-offset-2" :class="cols">
                        <Icon name="project" class="text-muted-foreground size-4" />
                        <span class="truncate">{{ p.name }}</span>
                        <span class="bg-border block h-1.5 overflow-hidden rounded-full max-md:hidden"><span class="bg-success block h-full rounded-full" :style="{ width: `${percent(p)}%` }" /></span>
                        <span class="text-muted-foreground tabular-nums">{{ $t(':done/:count việc', { done: p.done, count: p.total }) }}</span>
                        <span class="text-muted-foreground tabular-nums max-md:hidden">{{ percent(p) }}%</span>
                    </Link>
                </li>
            </ul>
        </section>
    </div>
</template>
