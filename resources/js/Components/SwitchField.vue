<script setup>
import { SwitchRoot, SwitchThumb } from 'reka-ui';
import { useId } from 'vue';
defineProps({ label: String, hint: String, disabled: Boolean });
const model = defineModel({ type: Boolean });
const id = useId();
</script>

<template>
    <div class="flex items-center justify-between gap-4 rounded-lg border p-3">
        <div>
            <label :for="id" class="font-medium">{{ label }}</label>
            <p :id="`${id}-hint`" class="text-muted-foreground">{{ hint }}</p>
        </div>
        <SwitchRoot :id="id" v-model="model" :disabled :aria-describedby="`${id}-hint`" class="data-[state=checked]:bg-primary bg-muted-foreground/40 inline-flex h-5 w-9 shrink-0 items-center rounded-full p-0.5 transition-colors">
            <SwitchThumb class="bg-background block size-4 rounded-full shadow-sm transition-transform data-[state=checked]:translate-x-4" />
        </SwitchRoot>
    </div>
</template>
