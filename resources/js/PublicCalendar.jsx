import React, { useEffect, useState } from 'react';
import { api, ErrorMessage, post } from './api.jsx';
import CodeRequest from './CodeRequest.jsx';
import PhoneInput from './PhoneInput.jsx';

const monthNames = ['Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];

export default function PublicCalendar({ slug }) {
    const [month, setMonth] = useState(new Date().toISOString().slice(0, 7));
    const [data, setData] = useState(null);
    const [selectedDate, setSelectedDate] = useState(null);
    const [selectedSlot, setSelectedSlot] = useState(null);
    const [success, setSuccess] = useState('');
    const [error, setError] = useState(null);
    const [form, setForm] = useState({ first_name: '', last_name: '', phone: '', code: '' });
    const [codeSent, setCodeSent] = useState(false);

    useEffect(() => {
        api(`/public/${slug}?month=${month}`).then(result => {
            setData(result);
            if (!selectedDate || !result.slots.some(slot => slot.date === selectedDate)) setSelectedDate(result.slots[0]?.date || null);
        }).catch(setError);
    }, [slug, month, success]);

    function shiftMonth(delta) {
        const date = new Date(`${month}-01T12:00:00`);
        date.setMonth(date.getMonth() + delta);
        setMonth(date.toISOString().slice(0, 7));
        setSelectedDate(null);
    }

    async function book(event) {
        event.preventDefault();
        setError(null);
        try {
            const result = await post(`/public/${slug}/bookings`, { ...form, slot_id: selectedSlot.id });
            localStorage.setItem('client_token', result.token);
            setSuccess(result.message);
            setSelectedSlot(null);
        } catch (e) { setError(e); }
    }

    if (!data) return <div className="container py-5"><ErrorMessage error={error} /><p>Загружаем расписание…</p></div>;
    const dates = [...new Set(data.slots.map(slot => slot.date))];
    const slots = data.slots.filter(slot => slot.date === selectedDate);
    const first = new Date(`${month}-01T12:00:00`);
    const daysInMonth = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
    const blanks = (first.getDay() + 6) % 7;

    return <div className="container-fluid p-3 p-lg-5" style={{ maxWidth: 1500 }}>
        <div className="card calendar-layout bg-white">
            <section className="text-center d-flex flex-column">
                <div className="avatar">{data.admin.name.split(' ').map(word => word[0]).join('')}</div>
                <h1 className="h4">{data.admin.name}</h1><p className="text-secondary">{data.admin.business_name}</p><hr className="my-5" />
                <h2 className="h5">Это мои свободные слоты</h2><p className="text-secondary mt-3">Здесь вы можете выбрать удобное время для встречи</p>
                <a href="/client" className="btn btn-primary mt-auto">Личный кабинет клиента</a>
            </section>
            <section>
                <div className="d-flex align-items-center justify-content-between mb-4"><h2 className="h4 mb-0">{monthNames[first.getMonth()]}, {first.getFullYear()}</h2><div><button className="btn btn-sm btn-light" onClick={() => shiftMonth(-1)}>←</button><button className="btn btn-sm btn-light" onClick={() => shiftMonth(1)}>→</button></div></div>
                <div className="calendar-grid">{['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'].map(day => <div className="weekday" key={day}>{day}</div>)}{Array.from({ length: blanks }, (_, i) => <div key={`blank-${i}`} />)}{Array.from({ length: daysInMonth }, (_, i) => {
                    const date = `${month}-${String(i + 1).padStart(2, '0')}`;
                    const available = dates.includes(date);
                    return <button key={date} disabled={!available} onClick={() => setSelectedDate(date)} className={`day-button ${available ? 'available' : ''} ${selectedDate === date ? 'selected' : ''}`}>{i + 1}</button>;
                })}</div>
                <div className="border rounded p-3 mt-5 text-secondary">Ваше время: <strong>Europe/Moscow</strong><br /><span className="small">Длительность встречи - 60 минут</span></div>
            </section>
            <section><h2 className="h4 mb-4">Свободные слоты</h2>{slots.length === 0 && <p className="text-secondary">Выберите день, отмеченный зелёным.</p>}{slots.map(slot => <button className="slot-button" key={slot.id} onClick={() => { setSelectedSlot(slot); setError(null); }}>{new Date(slot.starts_at).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' })} – {new Date(slot.ends_at).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' })}{data.admin.mode === 'group' && <span className="d-block small text-secondary mt-1">Свободно мест: {slot.available}</span>}</button>)}</section>
        </div>
        {selectedSlot && <div className="modal show d-block" style={{ background: '#0005' }}><div className="modal-dialog modal-dialog-centered"><div className="modal-content p-3"><form onSubmit={book}><div className="modal-header"><h3 className="h5 modal-title">Запись на {new Date(selectedSlot.starts_at).toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' })}</h3><button type="button" className="btn-close" onClick={() => setSelectedSlot(null)} /></div><div className="modal-body"><ErrorMessage error={error} />{['first_name', 'last_name'].map(name => <div className="mb-3" key={name}><label className="form-label">{{ first_name: 'Имя', last_name: 'Фамилия' }[name]}</label><input required className="form-control" value={form[name]} onChange={e => setForm({ ...form, [name]: e.target.value })} /></div>)}<div className="mb-3"><label className="form-label">Телефон</label><PhoneInput value={form.phone} onChange={phone => setForm({ ...form, phone })} /></div><CodeRequest phone={form.phone} code={form.code} onCodeChange={code => setForm({ ...form, code })} onSentChange={setCodeSent} /></div><div className="modal-footer"><button className="btn btn-primary w-100" disabled={!codeSent}>Подтвердить запись</button></div></form></div></div></div>}
        {success && <div className="position-fixed bottom-0 end-0 m-4 alert alert-success shadow">{success} <a href="/client" className="alert-link">Открыть мои записи</a></div>}
    </div>;
}
