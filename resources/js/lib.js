import { Circle, CircleCheck, CircleDashed, CircleDot, CircleX } from '@lucide/vue';
import { ref, shallowRef } from 'vue';
import { Flag, FlagEmpty } from './priorityIcons';

const options = (map) => Object.entries(map).map(([value, [label, icon, color, tint]]) => ({ value, label, icon, color, tint }));

export const STATUSES = options({
    backlog: ['Chờ xếp lịch', CircleDashed, 'text-violet', 'bg-violet/10'],
    todo: ['Cần làm', Circle, 'text-info', 'bg-info/10'],
    in_progress: ['Đang làm', CircleDot, 'text-warning', 'bg-warning/10'],
    done: ['Xong', CircleCheck, 'text-success', 'bg-success/10'],
    cancelled: ['Đã huỷ', CircleX, 'text-muted-foreground', 'bg-muted-foreground/10'],
});
export const PRIORITIES = options({
    urgent: ['Khẩn cấp', Flag, 'text-destructive'],
    high: ['Cao', Flag, 'text-warning'],
    medium: ['Vừa', Flag, 'text-info'],
    low: ['Thấp', Flag, 'text-muted-foreground'],
    none: ['Không đặt', FlagEmpty, 'text-muted-foreground'],
});
export const find = (list, value) => list.find((o) => o.value === value);
export const userOption = (u) => ({ value: u.id, label: u.name, user: u });

export const WORKSPACE_ROLE = { owner: 'Chủ sở hữu', admin: 'Quản trị', member: 'Thành viên', guest: 'Khách' };
export const PROJECT_ROLE = { admin: 'Quản lý', member: 'Thành viên', viewer: 'Người xem' };
export const roleOptions = (map, keys = Object.keys(map)) => keys.map((value) => ({ value, label: map[value] }));

/** Hình vẽ tay trong public/brand/{kind}/1..16.webp. Số lớn hơn (id) thì quay vòng, nên ai cũng có hình mặc định. */
export const DRAWINGS = 16;
export const drawingIndex = (n) => ((((+n - 1) % DRAWINGS) + DRAWINGS) % DRAWINGS) + 1;
export const drawing = (kind, n) => `/brand/${kind}/${drawingIndex(n)}.webp`;

/** Câu mô tả một dòng trong hộp thư, sau tên người thực hiện. */
export const inboxText = (i) => ({ status: 'đã chuyển trạng thái', assigned: 'đã giao việc cho bạn', comment: 'đã bình luận' })[i.type];

/** Ngày hôm nay theo giờ máy, dạng YYYY-MM-DD để so sánh trực tiếp với due_date. */
export const today = () => new Date().toLocaleDateString('sv');

export const day = (value) => {
    if (!value) return '';
    const [y, m, d] = value.slice(0, 10).split('-');
    return y === today().slice(0, 4) ? `${+d} thg ${+m}` : `${+d} thg ${+m}, ${y}`;
};

export const isClosed = (task) => ['done', 'cancelled'].includes(task.status);
export const isOverdue = (task) => !!task.due_date && task.due_date.slice(0, 10) < today() && !isClosed(task);

/** Hộp xác nhận dùng chung, hiển thị bởi ConfirmDialog trong AppLayout. */
export const confirmation = shallowRef(null);
export const ask = (title, description, action, danger = true) =>
    new Promise((resolve) => (confirmation.value = { title, description, action, danger, resolve }));

/** Thông báo ngắn ở góc màn hình, hiển thị bởi Toaster. Trùng nội dung thì thay cái cũ. */
export const toasts = ref([]);
let toastId = 0;
export const dismiss = (id) => (toasts.value = toasts.value.filter((t) => t.id !== id));
export const toast = (message, type = 'success') => {
    const id = ++toastId;
    toasts.value = [...toasts.value.filter((t) => t.message !== message).slice(-2), { id, message, type }];
    setTimeout(() => dismiss(id), type === 'error' ? 7000 : 3500);
};
