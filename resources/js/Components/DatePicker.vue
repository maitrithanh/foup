<script setup>
import { parseDate } from '@internationalized/date';
import { Calendar, ChevronLeft, ChevronRight } from '@lucide/vue';
import { CalendarCell, CalendarCellTrigger, CalendarGrid, CalendarGridBody, CalendarGridHead, CalendarGridRow, CalendarHeadCell, CalendarHeader, CalendarHeading, CalendarNext, CalendarPrev, CalendarRoot, PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { ref, watch } from 'vue';
import { day } from '../lib';
import { lang } from '../i18n';

const props = defineProps({ label: String, placeholder: String, disabled: Boolean, overdue: Boolean, defaultOpen: Boolean });
const emit = defineEmits(['close']);
const model = defineModel(); // 'YYYY-MM-DD' hoặc null
const open = ref(props.defaultOpen);
watch(open, (now) => now || emit('close'));
const pick = (value) => {
    model.value = value;
    open.value = false;
};
</script>

<template>
    <PopoverRoot v-model:open="open">
        <PopoverTrigger :disabled class="btn btn-ghost btn-sm font-normal disabled:opacity-100" :title="label" :aria-label="`${label}: ${day(model) || $t('chưa đặt')}`">
            <Calendar aria-hidden="true" />
            <span :class="overdue ? 'text-destructive font-medium' : model && 'text-foreground'">{{ day(model) || placeholder || $t('Chưa đặt') }}</span>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent align="start" :side-offset="4" class="menu p-3">
                <CalendarRoot
                    v-slot="{ weekDays, grid }" :locale="lang" :week-starts-on="1" fixed-weeks initial-focus :calendar-label="label"
                    :model-value="model ? parseDate(model) : undefined" @update:model-value="pick($event?.toString() ?? null)"
                >
                    <CalendarHeader class="mb-2 flex items-center justify-between">
                        <CalendarPrev class="btn btn-ghost btn-sm btn-icon" :aria-label="$t('Tháng trước')"><ChevronLeft /></CalendarPrev>
                        <CalendarHeading class="text-sm font-medium first-letter:uppercase" />
                        <CalendarNext class="btn btn-ghost btn-sm btn-icon" :aria-label="$t('Tháng sau')"><ChevronRight /></CalendarNext>
                    </CalendarHeader>
                    <CalendarGrid v-for="month in grid" :key="month.value.toString()">
                        <CalendarGridHead>
                            <CalendarGridRow><CalendarHeadCell v-for="d in weekDays" :key="d" class="text-muted-foreground h-8 w-9 text-xs font-normal">{{ d }}</CalendarHeadCell></CalendarGridRow>
                        </CalendarGridHead>
                        <CalendarGridBody>
                            <CalendarGridRow v-for="(week, i) in month.rows" :key="i">
                                <CalendarCell v-for="d in week" :key="d.toString()" :date="d" class="p-0">
                                    <CalendarCellTrigger
                                        :day="d" :month="month.value"
                                        class="hover:bg-muted data-selected:bg-primary data-selected:text-primary-foreground data-outside-view:text-muted-foreground data-today:font-bold flex size-9 cursor-pointer items-center justify-center rounded-md tabular-nums"
                                    />
                                </CalendarCell>
                            </CalendarGridRow>
                        </CalendarGridBody>
                    </CalendarGrid>
                </CalendarRoot>
                <button v-if="model" class="btn btn-ghost btn-sm mt-2 w-full" @click="pick(null)">{{ $t('Bỏ ngày') }}</button>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
