import React, { useEffect, useState } from 'react';
import { ErrorMessage, post } from './api.jsx';

export default function CodeRequest({ phone, code, onCodeChange, onSentChange }) {
    const [sent, setSent] = useState(false);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    useEffect(() => {
        setSent(false);
        onSentChange(false);
        onCodeChange('');
    }, [phone]);

    async function sendCode() {
        setLoading(true);
        setError(null);
        try {
            await post('/auth/code', { phone });
            setSent(true);
            onSentChange(true);
        } catch (e) {
            setError(e);
        } finally {
            setLoading(false);
        }
    }

    return <>
        <ErrorMessage error={error} />
        <button type="button" className="btn btn-outline-secondary w-100 mb-3" disabled={!phone.trim() || loading} onClick={sendCode}>
            {loading ? 'Отправляем…' : sent ? 'Отправить код повторно' : 'Отправить код на телефон'}
        </button>
        {sent && <div className="mb-3">
            <label className="form-label">Код из SMS - для теста 0000</label>
            <input required autoFocus inputMode="numeric" maxLength="4" className="form-control" value={code} onChange={event => onCodeChange(event.target.value)} />
        </div>}
    </>;
}
