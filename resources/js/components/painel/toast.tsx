import { ToastMessage } from '@/types/painel';
import { createContext, ReactNode, useCallback, useContext, useEffect, useRef, useState } from 'react';

const DURATION_MS = 5000;

interface ToastApi {
    success: (title: string, message?: string) => void;
    error: (title: string, message?: string) => void;
}

const ToastContext = createContext<ToastApi | null>(null);

const STYLES = {
    success: { c: '#22A06B', border: '#CDEBDD', icon: '✓' },
    error: { c: '#E5484D', border: '#F8C9CB', icon: '!' },
} as const;

/** Provedor de toasts: um aviso por vez, some sozinho em 5s (como no protótipo). */
export function ToastProvider({ children }: { children: ReactNode }) {
    const [toast, setToast] = useState<ToastMessage | null>(null);
    const timer = useRef<ReturnType<typeof setTimeout>>(undefined);
    const seq = useRef(0);

    const show = useCallback((kind: ToastMessage['kind'], title: string, message?: string) => {
        clearTimeout(timer.current);
        setToast({ id: ++seq.current, kind, title, message });
        timer.current = setTimeout(() => setToast(null), DURATION_MS);
    }, []);

    useEffect(() => () => clearTimeout(timer.current), []);

    const api: ToastApi = {
        success: (title, message) => show('success', title, message),
        error: (title, message) => show('error', title, message),
    };

    const s = toast ? STYLES[toast.kind] : null;

    return (
        <ToastContext.Provider value={api}>
            {children}
            {toast && s && (
                <div className="toast" role="status" key={toast.id}>
                    <div
                        style={{
                            background: '#fff',
                            border: `1px solid ${s.border}`,
                            borderRadius: 12,
                            boxShadow: '0 10px 28px rgba(15,23,42,0.12)',
                            padding: '14px 16px',
                            display: 'flex',
                            gap: 12,
                            alignItems: 'flex-start',
                        }}
                    >
                        <span
                            style={{
                                width: 22,
                                height: 22,
                                borderRadius: 11,
                                background: s.c,
                                color: '#fff',
                                fontSize: 13,
                                fontWeight: 700,
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                flex: 'none',
                            }}
                        >
                            {s.icon}
                        </span>
                        <div style={{ flex: 1 }}>
                            <div style={{ fontSize: 13.5, fontWeight: 600 }}>{toast.title}</div>
                            {toast.message && <div style={{ fontSize: 12.5, color: '#64748B', marginTop: 2, lineHeight: 1.45 }}>{toast.message}</div>}
                        </div>
                        <button
                            className="ib"
                            type="button"
                            aria-label="Fechar aviso"
                            onClick={() => setToast(null)}
                            style={{ width: 24, height: 24, fontSize: 16 }}
                        >
                            ×
                        </button>
                    </div>
                </div>
            )}
        </ToastContext.Provider>
    );
}

export function useToast(): ToastApi {
    const ctx = useContext(ToastContext);
    if (!ctx) throw new Error('useToast deve ser usado dentro de <ToastProvider>');
    return ctx;
}
