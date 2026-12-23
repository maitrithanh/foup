import { Monitor, Moon, Sun } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from './lib';
import { tr } from './i18n';

/** Giao diện lưu theo trình duyệt. app.blade.php áp dụng sớm để trang không nháy màu khi tải. */
export const THEMES = [
    { key: 'light', label: tr('Sáng'), icon: Sun },
    { key: 'dark', label: tr('Tối'), icon: Moon },
    { key: 'system', label: tr('Theo máy'), icon: Monitor },
];

const read = () => {
    try {
        return localStorage.getItem('theme');
    } catch {
        return null;
    }
};
export const theme = ref(['light', 'dark'].includes(read()) ? read() : 'system');

export const setTheme = (key) => {
    theme.value = key;
    if (key === 'system') delete document.documentElement.dataset.theme;
    else document.documentElement.dataset.theme = key;
    try {
        key === 'system' ? localStorage.removeItem('theme') : localStorage.setItem('theme', key);
    } catch {
        // Trình duyệt chặn lưu trữ: vẫn đổi được cho lần mở này.
    }
    toast(key === 'system' ? tr('Giao diện sẽ theo cài đặt của máy') : tr('Đã chuyển sang giao diện :value', { value: key === 'dark' ? tr('tối') : tr('sáng') }));
};
