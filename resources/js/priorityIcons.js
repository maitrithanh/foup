import { h } from 'vue';

/** Icon ưu tiên: cùng một lá cờ, màu do nơi dùng đặt. Chưa đặt ưu tiên thì cờ chỉ có viền. */
// Tạo node mới mỗi lần vẽ: Vue không cho hai chỗ dùng chung một node.
const flag = (fill) => () =>
    h('svg', { viewBox: '0 0 16 16', fill: 'none', stroke: 'currentColor', 'stroke-width': 1.5, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [
        h('path', { d: 'M3.5 14.25V2.5h9l-2.25 3.5 2.25 3.5h-9', fill }),
    ]);

export const Flag = flag('currentColor');
export const FlagEmpty = flag('none');
