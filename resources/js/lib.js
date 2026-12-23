import { Circle, CircleCheck, CircleDashed, CircleDot, CircleX } from '@lucide/vue';
import { ref, shallowRef } from 'vue';
import { Flag, FlagEmpty } from './priorityIcons';

const options = (map) => Object.entries(map).map(([value, [label, icon, color, solid]]) => ({ value, label, icon, color, solid }));

export const STATUSES = options({
    backlog: ['Chờ xếp lịch', CircleDashed, 'text-violet', 'bg-violet'],
    todo: ['Cần làm', Circle, 'text-info', 'bg-info'],
    in_progress: ['Đang làm', CircleDot, 'text-warning', 'bg-warning'],
    done: ['Xong', CircleCheck, 'text-success', 'bg-success'],
    cancelled: ['Đã huỷ', CircleX, 'text-muted-foreground', 'bg-muted-foreground'],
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
export const ROLE_CAN = {
    owner: 'Toàn quyền với workspace, kể cả xoá và chuyển quyền sở hữu.',
    admin: 'Quản lý người, mọi dự án và cài đặt.',
    member: 'Tạo và làm việc trong dự án chung, cùng dự án riêng tư được thêm vào.',
    guest: 'Xem và bình luận trong dự án được thêm vào.',
};
export const PROJECT_ROLE = { admin: 'Quản lý', member: 'Thành viên', viewer: 'Người xem' };
export const roleOptions = (map, keys = Object.keys(map)) => keys.map((value) => ({ value, label: map[value] }));

/** Hình vẽ tay trong public/brand/{kind}/1..16.webp. Số lớn hơn (id) thì quay vòng, nên ai cũng có hình mặc định. */
export const DRAWINGS = 16;
export const drawingIndex = (n) => ((((+n - 1) % DRAWINGS) + DRAWINGS) % DRAWINGS) + 1;
export const drawing = (kind, n) => `/brand/${kind}/${drawingIndex(n)}.webp`;

/** Câu mô tả một dòng trong hộp thư, sau tên người thực hiện. */
export const inboxText = (i) => ({ status: 'đã chuyển trạng thái', assigned: 'đã giao việc cho bạn', comment: 'đã bình luận', mention: 'đã nhắc tới bạn' })[i.type];

export const REPEATS = [['', 'Không lặp'], ['daily', 'Hằng ngày'], ['weekdays', 'Ngày làm việc'], ['weekly', 'Hằng tuần'], ['monthly', 'Hằng tháng'], ['yearly', 'Hằng năm']].map(([value, label]) => ({ value: value || 'none', label }));
export const repeatLabel = (v) => find(REPEATS, v ?? 'none').label;

/** Bỏ dấu và viết thường, để tìm “binh” ra “Bình”. */
export const plain = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase();

export const fileSize = (bytes) => (bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1024 / 1024).toLocaleString('vi', { maximumFractionDigits: 1 })} MB`);

/** Tải một tệp lên cho trình soạn thảo; trả về {url, name, image}. Lỗi thì ném Error có lời giải thích. */
export const uploadFile = async (url, file, max) => {
    if (file.size > max) throw new Error(`${file.name} vượt quá ${fileSize(max)}`);
    const body = new FormData();
    body.append('file', file);
    const token = decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
    const response = await fetch(url, { method: 'POST', body, headers: { Accept: 'application/json', 'X-XSRF-TOKEN': token } }).catch(() => null);
    if (response?.ok) return response.json();
    const reason = response?.status === 422 ? (await response.json()).message : 'Hãy thử lại.';
    throw new Error(`Chưa tải được ${file.name}. ${reason}`);
};

/** Một dòng lịch sử của việc, sau tên người sửa. */
export const eventText = ({ field, old, new: now }) => {
    const option = (list) => find(list, now)?.label;
    const pair = (add, drop) => [now && `${add} ${now}`, old && `${drop} ${old}`].filter(Boolean).join(', ');
    return {
        title: () => `đổi tên thành “${now}”`,
        description: () => 'sửa mô tả',
        status: () => `chuyển từ “${find(STATUSES, old)?.label}” sang “${option(STATUSES)}”`,
        priority: () => (now === 'none' ? 'bỏ ưu tiên' : `đặt ưu tiên “${option(PRIORITIES)}”`),
        start_date: () => (now ? `đặt ngày bắt đầu ${day(now)}` : 'bỏ ngày bắt đầu'),
        due_date: () => (now ? `đặt hạn chót ${day(now)}` : 'bỏ hạn chót'),
        repeat: () => (now ? `đặt lặp lại ${repeatLabel(now).toLowerCase()}` : 'tắt lặp lại'),
        assignees: () => pair('giao cho', 'bỏ'),
        labels: () => pair('gắn nhãn', 'gỡ nhãn'),
        files: () => pair('đính kèm', 'xoá tệp'),
    }[field]?.() ?? 'sửa việc';
};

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
