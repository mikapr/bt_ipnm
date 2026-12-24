export async function api(path, options = {}, token = null) {
    const response = await fetch(`/api${path}`, {
        signal: AbortSignal.timeout(15000),
        ...options,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
            ...options.headers,
        },
    });
    const data = await response.json();
    if (!response.ok) {
        const error = new Error(data.message || 'Что-то пошло не так');
        error.fields = data.errors;
        throw error;
    }
    return data;
}

export function post(path, body, token) {
    return api(path, { method: 'POST', body: JSON.stringify(body) }, token);
}

export function formatDate(value) {
    return new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }).format(new Date(value));
}

export function ErrorMessage({ error }) {
    if (!error) return null;
    const details = error.fields ? Object.values(error.fields).flat().join(' ') : error.message;
    return <div className="alert alert-danger py-2">{details}</div>;
}
