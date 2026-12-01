// Small JSON client for the chat and live views (Inertia handles page visits).
const xsrf = () => decodeURIComponent((document.cookie.match(/XSRF-TOKEN=([^;]+)/) || [])[1] || '');

export async function http(method, url, body) {
    const isForm = body instanceof FormData;
    const res = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf(), ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}) },
        body: body ? (isForm ? body : JSON.stringify(body)) : undefined,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw Object.assign(new Error(data.message || 'خطا'), { status: res.status, data });
    return data;
}
export const get = (u) => http('GET', u);
export const post = (u, b) => http('POST', u, b);
export const patch = (u, b) => http('PATCH', u, b);
export const del = (u) => http('DELETE', u);
