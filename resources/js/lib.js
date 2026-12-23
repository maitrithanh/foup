import { router } from '@inertiajs/vue3';
import { toast as sonner } from 'vue-sonner';
import { Circle, CircleCheck, CircleDashed, CircleDot, CircleX } from '@lucide/vue';
import { shallowRef } from 'vue';
import { Flag, FlagEmpty } from './priorityIcons';
import { lang, tr } from './i18n';

const options = (map) => Object.entries(map).map(([value, [label, icon, color, solid]]) => ({ value, label, icon, color, solid }));

export const STATUSES = options({
    backlog: [tr('Chờ xếp lịch'), CircleDashed, 'text-violet', 'bg-violet'],
    todo: [tr('Cần làm'), Circle, 'text-info', 'bg-info'],
    in_progress: [tr('Đang làm'), CircleDot, 'text-warning', 'bg-warning'],
    done: [tr('Xong'), CircleCheck, 'text-success', 'bg-success'],
    cancelled: [tr('Đã huỷ'), CircleX, 'text-muted-foreground', 'bg-muted-foreground'],
});
export const PRIORITIES = options({
    urgent: [tr('Khẩn cấp'), Flag, 'text-destructive'],
    high: [tr('Cao'), Flag, 'text-warning'],
    medium: [tr('Vừa'), Flag, 'text-info'],
    low: [tr('Thấp'), Flag, 'text-muted-foreground'],
    none: [tr('Không đặt'), FlagEmpty, 'text-muted-foreground'],
});
export const find = (list, value) => list.find((o) => o.value === value);
export const userOption = (u) => ({ value: u.id, label: u.name, user: u });

export const WORKSPACE_ROLE = { owner: tr('Chủ sở hữu'), admin: tr('Quản trị'), member: tr('Thành viên'), guest: tr('Khách') };
export const ROLE_CAN = {
    owner: tr('Toàn quyền với workspace, kể cả xoá và chuyển quyền sở hữu.'),
    admin: tr('Quản lý người, mọi dự án và cài đặt.'),
    member: tr('Tạo và làm việc trong dự án chung, cùng dự án riêng tư được thêm vào.'),
    guest: tr('Xem và bình luận trong dự án được thêm vào.'),
};
export const PROJECT_ROLE = { admin: tr('Quản lý'), member: tr('Thành viên'), viewer: tr('Người xem') };
export const roleOptions = (map, keys = Object.keys(map)) => keys.map((value) => ({ value, label: map[value] }));

/** Hình vẽ tay trong public/brand/{kind}/1..16.webp. Số lớn hơn (id) thì quay vòng, nên ai cũng có hình mặc định. */
export const DRAWINGS = 16;
export const drawingIndex = (n) => ((((+n - 1) % DRAWINGS) + DRAWINGS) % DRAWINGS) + 1;
export const drawing = (kind, n) => `/brand/${kind}/${drawingIndex(n)}.webp`;

/** Câu mô tả một dòng trong hộp thư, sau tên người thực hiện. */
export const inboxText = (i) => ({ status: tr('đã chuyển trạng thái'), assigned: tr('đã giao việc cho bạn'), comment: tr('đã bình luận'), mention: tr('đã nhắc tới bạn') })[i.type];

export const REPEATS = [['', tr('Không lặp')], ['daily', tr('Hằng ngày')], ['weekdays', tr('Ngày làm việc')], ['weekly', tr('Hằng tuần')], ['monthly', tr('Hằng tháng')], ['yearly', tr('Hằng năm')]].map(([value, label]) => ({ value: value || 'none', label }));
export const repeatLabel = (v) => find(REPEATS, v ?? 'none').label;

/** Bỏ dấu và viết thường, để tìm “binh” ra “Bình”. */
export const plain = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase();

export const fileSize = (bytes) => (bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1024 / 1024).toLocaleString(lang, { maximumFractionDigits: 1 })} MB`);

/** Tải một tệp lên cho trình soạn thảo; trả về {url, name, image}. Lỗi thì ném Error có lời giải thích. */
export const uploadFile = async (url, file, max) => {
    if (file.size > max) throw new Error(tr(':name vượt quá :size', { name: file.name, size: fileSize(max) }));
    const body = new FormData();
    body.append('file', file);
    const token = decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
    const response = await fetch(url, { method: 'POST', body, headers: { Accept: 'application/json', 'X-XSRF-TOKEN': token } }).catch(() => null);
    if (response?.ok) return response.json();
    const reason = response?.status === 422 ? (await response.json()).message : tr('Hãy thử lại.');
    throw new Error(tr('Chưa tải được :name. :reason', { name: file.name, reason }));
};

/** Một dòng lịch sử của việc, sau tên người sửa. */
export const eventText = ({ field, old, new: now }) => {
    const option = (list) => find(list, now)?.label;
    const pair = (add, drop) => [now && `${add} ${now}`, old && `${drop} ${old}`].filter(Boolean).join(', ');
    return {
        title: () => tr('đổi tên thành “:now”', { now }),
        description: () => tr('sửa mô tả'),
        status: () => tr('chuyển từ “:old” sang “:new”', { old: find(STATUSES, old)?.label, new: option(STATUSES) }),
        priority: () => (now === 'none' ? tr('bỏ ưu tiên') : tr('đặt ưu tiên “:value”', { value: option(PRIORITIES) })),
        start_date: () => (now ? tr('đặt ngày bắt đầu :value', { value: day(now) }) : tr('bỏ ngày bắt đầu')),
        due_date: () => (now ? tr('đặt hạn chót :value', { value: day(now) }) : tr('bỏ hạn chót')),
        repeat: () => (now ? tr('đặt lặp lại :value', { value: repeatLabel(now).toLowerCase() }) : tr('tắt lặp lại')),
        assignees: () => pair(tr('giao cho'), tr('bỏ')),
        labels: () => pair(tr('gắn nhãn'), tr('gỡ nhãn')),
        files: () => pair(tr('đính kèm'), tr('xoá tệp')),
    }[field]?.() ?? tr('sửa việc');
};

/** Ngày hôm nay theo giờ máy, dạng YYYY-MM-DD để so sánh trực tiếp với due_date. */
export const today = () => new Date().toLocaleDateString('sv');

export const day = (value) => {
    if (!value) return '';
    const [y, m, d] = value.slice(0, 10).split('-');
    if (lang === 'en') return new Date(+y, m - 1, +d).toLocaleDateString('en', { day: 'numeric', month: 'short', ...(y !== today().slice(0, 4) && { year: 'numeric' }) });
    return y === today().slice(0, 4) ? `${+d} thg ${+m}` : `${+d} thg ${+m}, ${y}`;
};

export const isClosed = (task) => ['done', 'cancelled'].includes(task.status);
export const isOverdue = (task) => !!task.due_date && task.due_date.slice(0, 10) < today() && !isClosed(task);

/** Hộp xác nhận dùng chung, hiển thị bởi ConfirmDialog trong AppLayout. */
export const confirmation = shallowRef(null);
export const ask = (title, description, action, danger = true) =>
    new Promise((resolve) => (confirmation.value = { title, description, action, danger, resolve }));

/** Thông báo ngắn ở góc màn hình (vue-sonner). Trùng nội dung thì thay cái cũ. undo: địa chỉ khôi phục, có thì hiện nút Hoàn tác. */
export const toast = (message, type = 'success', undo) =>
    sonner[type](message, {
        id: undo ?? message,
        duration: undo ? 8000 : type === 'error' ? 7000 : 3500,
        action: undo && { label: tr('Hoàn tác'), onClick: () => router.post(undo, {}, { preserveScroll: true, preserveState: true }) },
    });

/** Cho yêu cầu chạy ngầm định kỳ: lỗi mạng hay lỗi máy chủ thì bỏ qua, lượt sau hỏi lại. */
export const quiet = { onNetworkError: () => false, onHttpException: () => false };
