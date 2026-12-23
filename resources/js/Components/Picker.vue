<script setup>
import { Check, ChevronDown } from '@lucide/vue';
import { SelectContent, SelectItem, SelectItemIndicator, SelectItemText, SelectPortal, SelectRoot, SelectTrigger, SelectViewport } from 'reka-ui';
import { computed } from 'vue';
import OptionIcon from './OptionIcon.vue';

defineOptions({ inheritAttrs: false });
/** Ô chọn. variant: outline (trong form), ghost (trong nội dung), icon (chỉ hiện biểu tượng). */
const props = defineProps({ options: Array, label: String, variant: { type: String, default: 'outline' }, disabled: Boolean, placeholder: String, defaultOpen: Boolean });
const emit = defineEmits(['close']);
const model = defineModel();
const current = computed(() => props.options.find((o) => o.value === model.value));
const style = { outline: 'btn btn-outline font-normal', ghost: 'btn btn-ghost btn-sm text-foreground font-normal', icon: 'btn btn-ghost btn-sm btn-icon' };
</script>

<template>
    <SelectRoot v-model="model" :default-open="defaultOpen" :disabled @update:open="$event || emit('close')">
        <SelectTrigger :aria-label="`${label}: ${current?.label ?? placeholder}`" v-bind="$attrs" :class="[style[variant], disabled && 'disabled:opacity-100']">
            <OptionIcon v-if="current" :option="current" />
            <template v-if="variant !== 'icon'">
                <span class="truncate" :class="{ 'text-muted-foreground': !current }">{{ current?.label ?? placeholder }}</span>
                <ChevronDown v-if="!disabled && variant === 'outline'" class="ml-auto opacity-50" aria-hidden="true" />
            </template>
        </SelectTrigger>
        <SelectPortal>
            <SelectContent position="popper" :side-offset="4" align="start" class="menu">
                <SelectViewport>
                    <SelectItem v-for="o in options" :key="o.value" :value="o.value" :disabled="o.disabled" class="menu-item pr-8">
                        <OptionIcon :option="o" />
                        <SelectItemText>{{ o.label }}</SelectItemText>
                        <SelectItemIndicator class="absolute right-2"><Check /></SelectItemIndicator>
                    </SelectItem>
                </SelectViewport>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
