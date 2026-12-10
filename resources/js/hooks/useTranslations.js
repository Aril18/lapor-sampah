import { usePage } from '@inertiajs/react';

export function useTranslations() {
    const { translations = {} } = usePage().props;
    return (key, parameters = {}) => {
        let message = translations[key] ?? key;
        for (const [name, value] of Object.entries(parameters)) {
            message = message.replaceAll(`:${name}`, String(value));
        }
        return message;
    };
}
