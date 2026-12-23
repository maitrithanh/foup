<script setup>
import { useId } from 'vue';
defineOptions({ inheritAttrs: false });
defineProps({ label: String, error: String, hint: String });
const model = defineModel();
const id = useId();
</script>

<template>
    <div class="grid gap-2">
        <label :for="id" class="font-medium">{{ label }}</label>
        <input :id="id" v-model="model" class="field" v-bind="$attrs" :aria-invalid="!!error" :aria-describedby="error || hint ? `${id}-note` : null" />
        <p v-if="error || hint" :id="`${id}-note`" :class="error ? 'text-destructive' : 'text-muted-foreground'">{{ error || hint }}</p>
    </div>
</template>
