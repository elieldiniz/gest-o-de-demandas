import { Avatar } from '@/components/painel/avatar';
import { FlashToast } from '@/components/painel/flash-toast';
import { MenuLinesIcon } from '@/components/painel/icons';
import { ToastProvider } from '@/components/painel/toast';
import { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ReactNode, useEffect, useRef, useState } from 'react';

interface Props {
    children: ReactNode;
    /** Rótulo do cabeçalho: "Última importação: arquivo.csv" ou "Nenhuma importação ainda". */
    syncLabel?: string;
}

/** Layout autenticado do painel: cabeçalho branco de 60px + conteúdo de até 1320px. */
export default function PainelLayout({ children, syncLabel }: Props) {
    const { auth } = usePage<SharedData>().props;
    const [open, setOpen] = useState(false);
    const menuRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const onDown = (e: MouseEvent) => {
            if (menuRef.current && !menuRef.current.contains(e.target as Node)) setOpen(false);
        };
        const onKey = (e: KeyboardEvent) => e.key === 'Escape' && setOpen(false);
        document.addEventListener('mousedown', onDown);
        document.addEventListener('keydown', onKey);
        return () => {
            document.removeEventListener('mousedown', onDown);
            document.removeEventListener('keydown', onKey);
        };
    }, []);

    return (
        <ToastProvider>
            <div style={{ fontFamily: 'Inter, system-ui, sans-serif', color: '#0F172A', minHeight: '100vh', background: '#F7F8FA' }}>
                <header style={{ background: '#FFFFFF', borderBottom: '1px solid #EEF0F3' }}>
                    <div style={{ maxWidth: 1320, margin: '0 auto', padding: '0 24px', height: 60, display: 'flex', alignItems: 'center', gap: 12 }}>
                        <div
                            style={{
                                width: 28,
                                height: 28,
                                borderRadius: 8,
                                background: '#4F46E5',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                color: '#fff',
                            }}
                        >
                            <MenuLinesIcon size={15} />
                        </div>
                        <span style={{ fontSize: 15, fontWeight: 600, letterSpacing: '-0.01em' }}>Gestão de Demandas</span>
                        <span style={{ flex: 1 }} />
                        {syncLabel && (
                            <span className="hide-sm" style={{ fontSize: 12, color: '#64748B' }}>
                                {syncLabel}
                            </span>
                        )}
                        <div ref={menuRef} style={{ position: 'relative' }}>
                            <button
                                type="button"
                                aria-label="Menu do usuário"
                                aria-haspopup="menu"
                                aria-expanded={open}
                                onClick={() => setOpen((v) => !v)}
                                style={{ border: 0, background: 'none', padding: 0, borderRadius: 16 }}
                            >
                                <Avatar name={auth.user.name} size={32} />
                            </button>
                            {open && (
                                <div
                                    role="menu"
                                    style={{
                                        position: 'absolute',
                                        right: 0,
                                        top: 40,
                                        minWidth: 220,
                                        background: '#fff',
                                        border: '1px solid #EEF0F3',
                                        borderRadius: 12,
                                        boxShadow: '0 10px 28px rgba(15,23,42,0.12)',
                                        padding: 6,
                                        zIndex: 40,
                                    }}
                                >
                                    <div style={{ padding: '8px 10px', borderBottom: '1px solid #F1F3F5', marginBottom: 4 }}>
                                        <div style={{ fontSize: 13.5, fontWeight: 600 }}>{auth.user.name}</div>
                                        <div style={{ fontSize: 12, color: '#64748B' }}>{auth.user.email}</div>
                                    </div>
                                    <Link
                                        role="menuitem"
                                        href={route('logout')}
                                        method="post"
                                        as="button"
                                        className="btn2"
                                        style={{ width: '100%', border: 0, justifyContent: 'flex-start', height: 36 }}
                                    >
                                        Sair
                                    </Link>
                                </div>
                            )}
                        </div>
                    </div>
                </header>
                <main style={{ maxWidth: 1320, margin: '0 auto', padding: '28px 24px 56px', display: 'flex', flexDirection: 'column', gap: 24 }}>
                    <FlashToast />
                    {children}
                </main>
            </div>
        </ToastProvider>
    );
}
