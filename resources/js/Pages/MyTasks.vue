<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AvatarStack from '../Components/AvatarStack.vue';
import OptionIcon from '../Components/OptionIcon.vue';
import { day, find, PRIORITIES, STATUSES, today } from '../lib';

const props = defineProps({ tasks: Array, progress: Array, recent: Array });
const ws = computed(() => usePage().props.workspace);
const groups = computed(() => {
    const now = today();
    const due = (t) => t.due_date?.slice(0, 10);
    return [
        { name: 'Quá hạn', late: true, items: props.tasks.filter((t) => due(t) < now) },
        { name: 'Hôm nay', items: props.tasks.filter((t) => due(t) === now) },
        { name: 'Sắp tới', items: props.tasks.filter((t) => due(t) > now) },
        { name: 'Chưa có hạn', items: props.tasks.filter((t) => !t.due_date) },
    ].filter((g) => g.items.length);
});
</script>

<template>
    <Head title="Việc của tôi" />
    <header class="page-header"><h1 class="text-base">Việc của tôi</h1></header>
    <div class="page-grid">
        <div class="grid min-w-0 grid-cols-1 content-start gap-6">
        <div v-if="!tasks.length" class="card flex flex-col items-center px-6 py-14 text-center">
            <img :src="'/brand/tasks-empty.webp'" alt="" width="112" height="112" class="size-28 object-contain" />
            <h2 class="mt-3">Không có việc nào đang chờ bạn</h2>
            <p class="text-muted-foreground mt-1 max-w-sm">Mở một dự án và chọn mình ở mục Người làm để việc hiện ở đây.</p>
        </div>
        <section v-for="g in groups" :key="g.name">
            <h2 class="mb-2 px-1" :class="{ 'text-destructive': g.late }">{{ g.name }} <span class="text-muted-foreground font-normal tabular-nums">{{ g.items.length }}</span></h2>
            <ul class="card divide-y overflow-hidden">
                <li v-for="t in g.items" :key="t.id">
                    <Link :href="`/w/${ws.slug}/p/${t.project.key}/${t.number}`" class="hover:bg-muted/50 grid min-h-12 grid-cols-[1rem_minmax(0,1fr)_auto] items-center gap-3 px-4 py-2 -outline-offset-2 sm:grid-cols-[1rem_minmax(0,1fr)_7rem_6rem_4rem]">
                        <OptionIcon :option="find(STATUSES, t.status)" />
                        <span class="min-w-0"><span class="block break-words">{{ t.title }}</span><span class="text-muted-foreground block truncate text-xs sm:hidden">{{ t.project.name }}</span></span>
                        <span class="text-muted-foreground truncate max-sm:hidden">{{ t.project.name }}</span>
                        <span class="text-muted-foreground flex items-center gap-1.5 max-sm:hidden"><template v-if="t.priority !== 'none'"><OptionIcon :option="find(PRIORITIES, t.priority)" />{{ find(PRIORITIES, t.priority).label }}</template></span>
                        <span class="text-right tabular-nums" :class="g.late ? 'text-destructive font-medium' : 'text-muted-foreground'">{{ day(t.due_date) }}</span>
                    </Link>
                </li>
            </ul>
        </section>
        </div>

        <div v-if="progress.length" class="grid min-w-0 grid-cols-1 content-start gap-6">
            <section class="card p-5">
                <h2>Tiến độ dự án</h2>
                <ul class="mt-3 -mb-1.5">
                    <li v-for="p in progress" :key="p.id">
                        <Link :href="`/w/${ws.slug}/p/${p.key}`" class="hover:bg-muted/50 -mx-2 block rounded-lg px-2 py-2">
                            <span class="flex items-center justify-between gap-3"><span class="truncate font-medium">{{ p.name }}</span><span class="text-muted-foreground tabular-nums">{{ p.done }}/{{ p.total }}</span></span>
                            <span class="bg-border mt-2 block h-1.5 overflow-hidden rounded-full"><span class="bg-success block h-full rounded-full" :style="{ width: `${p.total ? (p.done / p.total) * 100 : 0}%` }" /></span>
                        </Link>
                    </li>
                </ul>
            </section>
            <section v-if="recent.length" class="card p-5">
                <h2>Vừa cập nhật</h2>
                <ul class="mt-2 -mb-2">
                    <li v-for="t in recent" :key="t.id">
                        <Link :href="`/w/${ws.slug}/p/${t.project.key}/${t.number}`" class="hover:bg-muted/50 -mx-2 flex min-h-10 items-center gap-2.5 rounded-lg px-2">
                            <OptionIcon :option="find(STATUSES, t.status)" /><span class="min-w-0 flex-1 truncate">{{ t.title }}</span><AvatarStack v-if="t.assignees.length" :users="t.assignees" />
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
