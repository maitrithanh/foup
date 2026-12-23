import { Monitor, Moon, Sun } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from './lib';

/** Giao diện lưu theo trình duyệt. app.blade.php áp dụng sớm để trang không nháy màu khi tải. */
export const THEMES = [
    { key: 'light', label: 'Sáng', icon: Sun },
    { key: 'dark', label: 'Tối', icon: Moon },
    { key: 'system', label: 'Theo máy', icon: Monitor },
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
    toast(key === 'system' ? 'Giao diện sẽ theo cài đặt của máy' : `Đã chuyển sang giao diện ${key === 'dark' ? 'tối' : 'sáng'}`);
};
