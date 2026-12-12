import { useState } from 'react';
import { useTranslations } from '../hooks/useTranslations';

export default function PasswordField({ id = 'password', value, onChange, error, autoComplete = 'current-password', minLength, hint, label }) {
    const [visible, setVisible] = useState(false);
    const t = useTranslations();
    const description = [hint ? `${id}-hint` : null, error ? `${id}-error` : null].filter(Boolean).join(' ');

    return <div className="form-field">
        <label htmlFor={id}>{t(label || (id === 'password_confirmation' ? 'Ulangi password' : 'Password'))}</label>
        <div className="password-field">
            <input id={id} name={id} type={visible ? 'text' : 'password'} value={value} onChange={onChange} required minLength={minLength} autoComplete={autoComplete} aria-invalid={!!error} aria-describedby={description || undefined}/>
            <button type="button" className="password-toggle" onClick={() => setVisible(!visible)} aria-controls={id} aria-pressed={visible}>{t(visible ? 'Sembunyikan' : 'Tampilkan')}</button>
        </div>
        {hint && <p id={`${id}-hint`} className="field-hint">{hint}</p>}
        {error && <p id={`${id}-error`} className="field-error" role="alert">{error}</p>}
    </div>;
}
