<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

/** Nội dung dài chỉ hiện phần đầu, kèm nút Xem thêm. Ngắn thì hiện hết và không có nút. */
const box = ref();
const content = ref();
const long = ref(false);
const open = ref(false);
const observer = new ResizeObserver(() => (long.value = content.value.offsetHeight > parseFloat(getComputedStyle(box.value).getPropertyValue('--fold'))));
onMounted(() => observer.observe(content.value));
onBeforeUnmount(() => observer.disconnect());
</script>

<template>
    <div>
        <!-- focusin: đi tới liên kết bị che bằng phím Tab thì mở ra. -->
        <div ref="box" class="overflow-hidden [--fold:144px]" :class="long && !open && 'max-h-(--fold) [mask-image:linear-gradient(#000_60%,transparent)]'" @focusin="open = true">
            <div ref="content" class="flow-root"><slot /></div>
        </div>
        <button v-if="long" type="button" class="text-primary mt-1.5 text-[0.8125rem] font-medium underline-offset-4 hover:underline" :aria-expanded="open" @click.stop="open = !open">{{ open ? $t('Thu gọn') : $t('Xem thêm') }}</button>
    </div>
</template>
