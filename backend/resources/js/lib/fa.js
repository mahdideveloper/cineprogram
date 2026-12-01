const digits = '۰۱۲۳۴۵۶۷۸۹';
export const fa = (v) => (v === null || v === undefined ? '' : String(v).replace(/\d/g, (d) => digits[d]));
export const money = (v) => fa(new Intl.NumberFormat('en-US').format(Number(v || 0))) + ' تومان';
export const num = (v) => fa(new Intl.NumberFormat('en-US').format(Number(v || 0)));
const opt = (o) => new Intl.DateTimeFormat('fa-IR-u-ca-persian', o);
export const jdate = (v) => (v ? opt({ year: 'numeric', month: 'long', day: 'numeric' }).format(new Date(v)) : '');
export const jshort = (v) => (v ? opt({ month: 'short', day: 'numeric', weekday: 'short' }).format(new Date(v)) : '');
export const jdatetime = (v) => (v ? opt({ month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }).format(new Date(v)) : '');
export const time = (v) => {
    if (!v) return '';
    if (/^\d{2}:\d{2}/.test(v)) return fa(v.slice(0, 5));
    return opt({ hour: '2-digit', minute: '2-digit' }).format(new Date(v));
};
export const ago = (v) => {
    if (!v) return '';
    const s = Math.round((Date.now() - new Date(v)) / 1000);
    const rtf = new Intl.RelativeTimeFormat('fa', { numeric: 'auto' });
    if (s < 60) return 'همین الان';
    if (s < 3600) return rtf.format(-Math.round(s / 60), 'minute');
    if (s < 86400) return rtf.format(-Math.round(s / 3600), 'hour');
    return rtf.format(-Math.round(s / 86400), 'day');
};
export const statusLabel = {
    draft: 'پیش‌نویس', submitted: 'ارسال‌شده', pending: 'در انتظار', approved: 'تأییدشده', rejected: 'ردشده', returned: 'برگشتی',
    open: 'باز', in_progress: 'در حال انجام', resolved: 'حل‌شده', closed: 'بسته', waiting: 'در صف', skipped: 'ردشده از مرحله',
    scouted: 'بازدیدشده', backup: 'جایگزین', scheduled: 'زمان‌بندی‌شده', notified: 'اطلاع‌رسانی‌شده', confirmed: 'تأییدشده',
    problem: 'اعلام مشکل', en_route: 'در مسیر', arrived: 'رسیده', late: 'تأخیر', absent: 'غایب', planned: 'برنامه‌ریزی', active: 'فعال',
    published: 'منتشرشده', wrapped: 'پایان‌یافته', paid: 'پرداخت‌شده', unpaid: 'پرداخت‌نشده', trial: 'آزمایشی', grace: 'مهلت', expired: 'منقضی',
    queued: 'در صف', running: 'در حال اجرا', ready: 'آماده', failed: 'ناموفق', needed: 'لازم', sourcing: 'در حال تهیه', cancelled: 'لغو',
};
export const statusTone = (s) => ({
    approved: 'emerald', confirmed: 'emerald', arrived: 'emerald', resolved: 'emerald', paid: 'emerald', ready: 'emerald', active: 'emerald', published: 'emerald',
    rejected: 'rose', late: 'rose', absent: 'rose', failed: 'rose', problem: 'rose', expired: 'rose',
    pending: 'amber', returned: 'amber', submitted: 'amber', in_progress: 'amber', en_route: 'sky', notified: 'sky', grace: 'amber', running: 'sky', sourcing: 'amber',
}[s] || 'slate');
