<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { computed, onUnmounted, ref } from 'vue';
import { find, inboxText, STATUSES } from '../lib';
import Avatar from './Avatar.vue';
import Icon from './Icon.vue';
import InviteList from './InviteList.vue';
import { lang, tr } from '../i18n';

defineOptions({ inheritAttrs: false });
const page = usePage();
const invites = computed(() => page.props.invites);
const inbox = computed(() => page.props.inbox);
const unread = computed(() => invites.value.length + inbox.value.unread);

const FILTERS = [['all', tr('Tất cả')], ['status', tr('Trạng thái')], ['assigned', tr('Giao việc')], ['comment', tr('Bình luận')]];
const filter = ref('all');
const items = computed(() => inbox.value.items.filter((i) => filter.value === 'all' || (i.type === 'mention' ? 'comment' : i.type) === filter.value));

const open = ref(false);
onUnmounted(router.on('navigate', () => (open.value = false)));
const readAll = () => router.post('/inbox/read', {}, { preserveScroll: true, preserveState: true });

const relative = new Intl.RelativeTimeFormat(lang, { numeric: 'auto' });
const ago = (value) => {
    const minutes = Math.round((new Date(value) - Date.now()) / 60000);
    if (minutes > -1) return tr('Vừa xong');
    if (minutes > -60) return relative.format(minutes, 'minute');
    return minutes > -1440 ? relative.format(Math.round(minutes / 60), 'hour') : relative.format(Math.round(minutes / 1440), 'day');
};
</script>

<template>
    <PopoverRoot v-model:open="open">
        <PopoverTrigger v-bind="$attrs" class="btn btn-ghost btn-icon data-[state=open]:bg-muted relative" :aria-label="unread ? $t('Hộp thư: :unread mục chưa đọc', { unread }) : $t('Hộp thư')" :title="$t('Hộp thư')">
            <Icon name="inbox" class="size-5!" />
            <span v-if="unread" class="bg-destructive ring-background absolute top-0.5 right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full px-1 text-[0.625rem] font-semibold text-background ring-2">{{ unread > 99 ? '99+' : unread }}</span>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent align="end" :side-offset="6" :collision-padding="12" class="menu flex w-96 max-w-[calc(100vw-1.5rem)] flex-col overflow-hidden p-0">
                <div class="flex h-11 shrink-0 items-center justify-between pr-2 pl-3.5">
                    <h2>{{ $t('Hộp thư') }}</h2>
                    <button v-if="inbox.unread" class="btn btn-ghost btn-sm" @click="readAll">{{ $t('Đánh dấu đã đọc') }}</button>
                </div>
                <div class="flex shrink-0 gap-1 border-b px-2.5 pb-2" role="group" :aria-label="$t('Lọc hộp thư')">
                    <button
                        v-for="[key, label] in FILTERS" :key type="button" :aria-pressed="filter === key" @click="filter = key"
                        class="rounded-md px-2 py-1 text-xs font-medium pointer-coarse:py-2.5" :class="filter === key ? 'bg-primary/10 text-primary' : 'text-muted-foreground hover:bg-muted'"
                    >{{ label }}</button>
                </div>
                <div class="max-h-[min(28rem,60dvh)] overflow-y-auto">
                    <InviteList v-if="invites.length && filter === 'all'" :invites="invites" class="border-b" />
                    <ul v-if="items.length" class="p-1">
                        <li v-for="i in items" :key="i.id">
                            <Link :href="i.url" class="hover:bg-muted/60 flex gap-2.5 rounded-md px-2.5 py-2 -outline-offset-2">
                                <Avatar v-if="i.actor" :user="i.actor" class="mt-0.5 size-7! shrink-0" />
                                <span v-else class="bg-muted mt-0.5 size-7 shrink-0 rounded-full" />
                                <span class="min-w-0 flex-1">
                                    <span class="block break-words"><b class="font-semibold">{{ i.actor?.name ?? $t('Ai đó') }}</b> {{ inboxText(i) }}<span v-if="i.type === 'status'" class="ml-1.5 inline-flex items-center gap-1 rounded px-1.5 text-xs/5 font-medium" :class="find(STATUSES, i.status).tint"><component :is="find(STATUSES, i.status).icon" class="size-3" :class="find(STATUSES, i.status).color" aria-hidden="true" />{{ find(STATUSES, i.status).label }}</span></span>
                                    <span v-if="i.excerpt" class="text-muted-foreground line-clamp-2 break-words">{{ i.excerpt }}</span>
                                    <span class="text-muted-foreground mt-0.5 flex gap-1.5 text-xs"><span class="truncate">{{ i.ref }} {{ i.title }}</span><span class="ml-auto shrink-0">{{ ago(i.created_at) }}</span></span>
                                </span>
                                <span class="mt-2 size-2 shrink-0 rounded-full" :class="i.unread && 'bg-primary'"><span v-if="i.unread" class="sr-only">{{ $t('Chưa đọc') }}</span></span>
                            </Link>
                        </li>
                    </ul>
                    <p v-else-if="!invites.length || filter !== 'all'" class="text-muted-foreground px-6 py-10 text-center">{{ $t('Chưa có gì ở đây. Khi việc của bạn đổi trạng thái, được giao hoặc có bình luận, bạn sẽ thấy ở đây.') }}</p>
                </div>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
