import React, { useEffect, useState } from 'react';
import { api, ErrorMessage, formatDate, post } from './api.jsx';
import CodeRequest from './CodeRequest.jsx';
import PhoneInput from './PhoneInput.jsx';

const emptyForm = { first_name: '', last_name: '', phone: '', business_name: '', code: '' };
const days = ['Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота', 'Воскресенье'];
const defaultHours = days.map((_, index) => ({ enabled: index < 5, start: '09:00', end: '18:00' }));

export default function Admin() {
    const [token, setToken] = useState(localStorage.getItem('admin_token'));
    const [user, setUser] = useState(null);
    const [register, setRegister] = useState(false);
    const [form, setForm] = useState(emptyForm);
    const [error, setError] = useState(null);
    const [loading, setLoading] = useState(false);
    const [codeSent, setCodeSent] = useState(false);

    useEffect(() => {
        if (token) api('/me', {}, token).then(data => setUser(data.user)).catch(() => {
            localStorage.removeItem('admin_token');
            setToken(null);
        });
    }, [token]);

    async function submit(event) {
        event.preventDefault();
        setLoading(true);
        setError(null);
        try {
            const data = await post(register ? '/auth/admin/register' : '/auth/login', form);
            if (data.user.role !== 'admin') throw new Error('Это кабинет администратора. Используйте другой номер.');
            localStorage.setItem('admin_token', data.token);
            setUser(data.user);
            setToken(data.token);
        } catch (e) { setError(e); } finally { setLoading(false); }
    }

    if (!user) return <AuthScreen register={register} setRegister={setRegister} form={form} setForm={setForm} submit={submit} error={error} loading={loading} codeSent={codeSent} setCodeSent={setCodeSent} />;
    return <Dashboard user={user} token={token} logout={() => { api('/logout', { method: 'POST' }, token).finally(() => { localStorage.removeItem('admin_token'); setToken(null); setUser(null); }); }} />;
}

function AuthScreen({ register, setRegister, form, setForm, submit, error, loading, codeSent, setCodeSent }) {
    const field = (name, label, required = true) => <div className="mb-3">
        <label className="form-label">{label}</label>
        <input className="form-control" value={form[name]} required={required} onChange={e => setForm({ ...form, [name]: e.target.value })} />
    </div>;
    return <div className="container py-5" style={{ maxWidth: 480 }}>
        <h1 className="h3 mb-2">Запись просто</h1>
        <p className="text-secondary mb-4">Онлайн-запись для вашего бизнеса</p>
        <div className="card p-4">
            <h2 className="h5 mb-4">{register ? 'Регистрация администратора' : 'Вход администратора'}</h2>
            <ErrorMessage error={error} />
            <form onSubmit={submit}>
                {register && <div className="row"><div className="col">{field('first_name', 'Имя')}</div><div className="col">{field('last_name', 'Фамилия')}</div></div>}
                <div className="mb-3"><label className="form-label">Номер телефона</label><PhoneInput value={form.phone} onChange={phone => setForm({ ...form, phone })} /></div>
                {register && field('business_name', 'Название бизнеса (необязательно)', false)}
                <CodeRequest phone={form.phone} code={form.code} onCodeChange={code => setForm({ ...form, code })} onSentChange={setCodeSent} />
                <button className="btn btn-primary w-100" disabled={loading || !codeSent}>{loading ? 'Подождите…' : register ? 'Создать кабинет' : 'Войти'}</button>
            </form>
            <button className="btn btn-link w-100 mt-2" onClick={() => setRegister(!register)}>{register ? 'У меня уже есть аккаунт' : 'Зарегистрироваться'}</button>
            <a href="/client" className="btn btn-link w-100 text-secondary">Я клиент</a>
        </div>
    </div>;
}

function Dashboard({ user, token, logout }) {
    const [mode, setMode] = useState(user.schedule?.mode || 'individual');
    const [capacity, setCapacity] = useState(user.schedule?.capacity || 4);
    const [hours, setHours] = useState(user.schedule?.working_hours || defaultHours);
    const [message, setMessage] = useState('');
    const [error, setError] = useState(null);
    const [appointments, setAppointments] = useState([]);
    const publicUrl = `${window.location.origin}/b/${user.slug}`;

    function loadAppointments() { api('/admin/appointments', {}, token).then(setAppointments).catch(setError); }
    useEffect(loadAppointments, []);

    async function save(event) {
        event.preventDefault();
        setError(null); setMessage('');
        try {
            await api('/admin/schedule', { method: 'PUT', body: JSON.stringify({ mode, capacity, working_hours: hours }) }, token);
            setMessage('Расписание сохранено. Слоты созданы на 8 недель.');
        } catch (e) { setError(e); }
    }

    return <>
        <nav className="navbar bg-white border-bottom"><div className="container"><span className="navbar-brand">Запись просто</span><button className="btn btn-sm btn-outline-secondary" onClick={logout}>Выйти</button></div></nav>
        <main className="container py-4">
            <h1 className="h3">Здравствуйте, {user.first_name}</h1>
            <p className="text-secondary">{user.business_name || 'Ваш бизнес'}</p>
            <div className="row g-4">
                <div className="col-lg-7"><div className="card p-4">
                    <h2 className="h5">Расписание</h2>
                    <p className="text-secondary small">Записи по 60 минут, начало каждые 30 минут.</p>
                    <ErrorMessage error={error} />{message && <div className="alert alert-success">{message}</div>}
                    <form onSubmit={save}>
                        <div className="row mb-4"><div className="col"><label className="form-label">Формат записи</label><select className="form-select" value={mode} onChange={e => setMode(e.target.value)}><option value="individual">Индивидуальный</option><option value="group">Групповой</option></select></div>{mode === 'group' && <div className="col"><label className="form-label">Максимум участников</label><input type="number" min="1" max="100" className="form-control" value={capacity} onChange={e => setCapacity(e.target.value)} /></div>}</div>
                        {days.map((day, index) => <div className="work-day" key={day}>
                            <div className="form-check"><input id={`day-${index}`} className="form-check-input" type="checkbox" checked={hours[index].enabled} onChange={e => setHours(hours.map((item, i) => i === index ? { ...item, enabled: e.target.checked } : item))} /><label htmlFor={`day-${index}`} className="form-check-label small">{day}</label></div>
                            <input aria-label={`${day}: начало`} className="form-control form-control-sm" type="time" step="1800" value={hours[index].start} disabled={!hours[index].enabled} onChange={e => setHours(hours.map((item, i) => i === index ? { ...item, start: e.target.value } : item))} />
                            <input aria-label={`${day}: конец`} className="form-control form-control-sm" type="time" step="1800" value={hours[index].end} disabled={!hours[index].enabled} onChange={e => setHours(hours.map((item, i) => i === index ? { ...item, end: e.target.value } : item))} />
                        </div>)}
                        <button className="btn btn-primary mt-3">Сохранить расписание</button>
                    </form>
                    <hr /><label className="form-label">Ссылка для клиентов</label><div className="input-group"><input className="form-control" readOnly value={publicUrl} /><a className="btn btn-outline-secondary" target="_blank" href={publicUrl}>Открыть</a></div>
                </div></div>
                <div className="col-lg-5"><div className="card p-4"><h2 className="h5 mb-3">Последние записи</h2>{appointments.length === 0 && <p className="text-secondary">Пока записей нет.</p>}{appointments.map(item => <div className="border-bottom py-3" key={item.id}><strong>{item.client.first_name} {item.client.last_name}</strong><div className="small">{formatDate(item.starts_at)}</div><div className="small text-secondary">{item.client.phone} · {item.status === 'booked' ? 'активна' : 'отменена'}</div></div>)}</div></div>
            </div>
        </main>
    </>;
}
