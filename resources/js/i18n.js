const translations = JSON.parse(document.getElementById('client-translations')?.textContent || '{}');

export function t(key, parameters = {}) {
    let message = translations[key] ?? key;
    for (const [name, value] of Object.entries(parameters)) {
        message = message.replaceAll(`:${name}`, String(value));
    }
    return message;
}
