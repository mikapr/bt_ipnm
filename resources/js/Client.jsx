import React, { useEffect, useState } from 'react';
import { api, ErrorMessage, formatDate, post } from './api.jsx';
import CodeRequest from './CodeRequest.jsx';
import PhoneInput from './PhoneInput.jsx';

export default function Client() {
    const [token, setToken] = useState(localStorage.getItem('client_token'));
    const [phone, setPhone] = useState('');
    const [code, setCode] = useState('');
    const [codeSent, setCodeSent] = useState(false);
    const [items, setItems] = useState([]);
    const [error, setError] = useState(null);

    function load() { if (token) api('/client/appointments', {}, token).then(setItems).catch(e => { setError(e); if (e.message === 'Unauthenticated.') logout(); }); }
    useEffect(load, [token]);

    async function login(event) {
        event.preventDefault(); setError(null);
        try {
            const data = await post('/auth/login', { phone, code });
            localStorage.setItem('client_token', data.token);
            setToken(data.token);
        } catch (e) { setError(e); }
    }
    function logout() { api('/logout', { method: 'POST' }, token).finally(() => { localStorage.removeItem('client_token'); setToken(null); }); }
    async function cancel(id) {
        if (!window.confirm('Отменить эту запись?')) return;
        try { await api(`/client/appointments/${id}`, { method: 'DELETE' }, token); load(); } catch (e) { setError(e); }
    }

    if (!token) return <div className="container py-5" style={{ maxWidth: 460 }}><h1 className="h3 mb-4">Мои записи</h1><div className="card p-4"><ErrorMessage error={error} /><form onSubmit={login}><label className="form-label">Номер телефона</label><div className="mb-3"><PhoneInput value={phone} onChange={setPhone} /></div><CodeRequest phone={phone} code={code} onCodeChange={setCode} onSentChange={setCodeSent} /><button className="btn btn-primary w-100" disabled={!codeSent}>Войти</button></form><a className="btn btn-link mt-2" href="/">Кабинет администратора</a></div></div>;

    return <><nav className="navbar bg-white border-bottom"><div className="container"><a className="navbar-brand" href="/">Запись просто</a><button className="btn btn-sm btn-outline-secondary" onClick={logout}>Выйти</button></div></nav><main className="container py-4" style={{ maxWidth: 850 }}><h1 className="h3 mb-4">Мои записи</h1><ErrorMessage error={error} />{items.length === 0 && <div className="card p-5 text-center text-secondary">У вас пока нет записей.</div>}{items.map(item => <div className={`card appointment-card p-4 mb-3 ${item.status === 'cancelled' ? 'opacity-50' : ''}`} key={item.id}><div className="d-flex justify-content-between align-items-start gap-3"><div><h2 className="h5">{item.business_name || item.admin_name}</h2><p className="mb-1">{formatDate(item.starts_at)} - {new Date(item.ends_at).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' })}</p><small className="text-secondary">{item.admin_name} · {item.status === 'booked' ? 'Активна' : 'Отменена'}</small></div>{item.status === 'booked' && <button className="btn btn-outline-danger btn-sm" onClick={() => cancel(item.id)}>Отменить</button>}</div></div>)}</main></>;
}
