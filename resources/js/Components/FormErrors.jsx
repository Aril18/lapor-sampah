import { useTranslations } from '../hooks/useTranslations';

export default function FormErrors({ errors }) {
    const t = useTranslations();
    if (!Object.keys(errors).length) return null;
    return <div className="notice notice-error" role="alert">
        <strong>{t('Ada isian yang perlu diperiksa.')}</strong>
        <ul>{Object.entries(errors).map(([field, message]) => <li key={field}><a href={`#${field}`}>{message}</a></li>)}</ul>
    </div>;
}
