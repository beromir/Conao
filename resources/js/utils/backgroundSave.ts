function getXsrfToken(): string | null {
    const match = /(?:^|;\s*)XSRF-TOKEN=([^;]+)/.exec(document.cookie);
    return match ? decodeURIComponent(match[1]) : null;
}

export function backgroundRequest(method: 'POST' | 'PATCH', url: string, payload: Record<string, unknown>): void {
    const xsrf = getXsrfToken();

    void fetch(url, {
        method,
        keepalive: true,
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(xsrf ? { 'X-XSRF-TOKEN': xsrf } : {}),
        },
        body: JSON.stringify(payload),
    });
}
