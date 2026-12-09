/** Chamadas JSON/multipart autenticadas por sessão (cookie XSRF do Laravel). */
function xsrf(): string {
    const m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return m ? decodeURIComponent(m[1]) : '';
}

export class HttpError extends Error {
    constructor(
        message: string,
        public status: number,
    ) {
        super(message);
    }
}

export async function postJson<T>(url: string, body: FormData | object): Promise<T> {
    const isForm = body instanceof FormData;
    const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-XSRF-TOKEN': xsrf(),
            'X-Requested-With': 'XMLHttpRequest',
            ...(isForm ? {} : { 'Content-Type': 'application/json' }),
        },
        body: isForm ? body : JSON.stringify(body),
    });

    let data: { message?: string; errors?: Record<string, string[]> } = {};
    try {
        data = await res.json();
    } catch {
        /* resposta sem JSON */
    }

    if (!res.ok) {
        const first = data.errors ? Object.values(data.errors)[0]?.[0] : undefined;
        throw new HttpError(first ?? data.message ?? 'Não foi possível concluir a operação. Tente novamente.', res.status);
    }

    return data as T;
}
