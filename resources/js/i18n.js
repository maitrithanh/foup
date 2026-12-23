/**
 * Câu tiếng Việt chính là khoá dịch; lang/en.json chứa bản tiếng Anh, dùng chung với __() của Laravel.
 * Ngôn ngữ do server chọn. Đổi ngôn ngữ thì trang tải lại, nên các hằng số dịch một lần lúc nạp là đủ.
 */
export const lang = document.documentElement.lang === 'en' ? 'en' : 'vi';
const messages = lang === 'en' ? (await import('../../lang/en.json')).default : {};

/** tr('Xoá :name?', { name }). Bản dịch dạng “:count task|:count tasks” chọn theo số đầu tiên trong vars, không có số thì lấy số ít. */
export const tr = (key, vars = {}) => {
    let text = messages[key] ?? key;
    if (text.includes('|')) {
        const n = Object.values(vars).find((v) => typeof v === 'number') ?? 1;
        text = text.split('|')[n === 1 ? 0 : 1];
    }
    return text.replace(/:([a-z_]+)/g, (match, name) => vars[name] ?? match);
};

export const LANGUAGES = [
    { value: 'vi', label: 'Tiếng Việt' },
    { value: 'en', label: 'English' },
];
