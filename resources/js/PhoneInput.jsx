import React from 'react';

export function formatPhone(value) {
    const digits = value.replace(/\D/g, '');
    const national = (digits.startsWith('7') || digits.startsWith('8') ? digits.slice(1) : digits).slice(0, 10);
    if (!national) return digits.startsWith('7') ? '+7' : '';
    let result = `+7 (${national.slice(0, 3)}`;
    if (national.length >= 3) result += ')';
    if (national.length > 3) result += ` ${national.slice(3, 6)}`;
    if (national.length > 6) result += `-${national.slice(6, 8)}`;
    if (national.length > 8) result += `-${national.slice(8, 10)}`;
    return result;
}

export default function PhoneInput({ value, onChange }) {
    function change(event) {
        const digits = event.target.value.replace(/\D/g, '');
        const national = (digits.startsWith('7') || digits.startsWith('8') ? digits.slice(1) : digits).slice(0, 10);
        onChange(national ? `+7${national}` : '');
    }

    return <input required type="tel" inputMode="tel" autoComplete="tel" className="form-control" placeholder="+7 (999) 123-45-67" value={formatPhone(value)} onChange={change} />;
}
