import { ReactNode, useEffect, useId, useRef } from 'react';
import { CloseIcon } from './icons';

const FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';

interface ModalProps {
    open: boolean;
    onClose: () => void;
    title: string;
    subtitle?: string;
    /** Largura máxima do diálogo em px (padrão 720). */
    maxWidth?: number;
    /** Quando true, ESC/overlay/× não fecham (ex.: importação em andamento). */
    locked?: boolean;
    /** Conteúdo livre do cabeçalho à esquerda do título (ícone, badges). */
    header?: ReactNode;
    children: ReactNode;
}

/**
 * Diálogo do design (.ov/.dlg): overlay escuro, foco preso, ESC e clique fora
 * fecham, e o foco volta ao elemento que abriu o modal.
 */
export function Modal({ open, onClose, title, subtitle, maxWidth = 720, locked = false, header, children }: ModalProps) {
    const dialogRef = useRef<HTMLDivElement>(null);
    const titleId = useId();

    useEffect(() => {
        if (!open) return;

        const previous = document.activeElement as HTMLElement | null;
        const dialog = dialogRef.current;
        const first = dialog?.querySelector<HTMLElement>(FOCUSABLE);
        (first ?? dialog)?.focus();

        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && !locked) {
                event.stopPropagation();
                onClose();
                return;
            }
            if (event.key !== 'Tab' || !dialog) return;

            const nodes = Array.from(dialog.querySelectorAll<HTMLElement>(FOCUSABLE));
            if (nodes.length === 0) return;
            const firstNode = nodes[0];
            const lastNode = nodes[nodes.length - 1];

            if (event.shiftKey && document.activeElement === firstNode) {
                event.preventDefault();
                lastNode.focus();
            } else if (!event.shiftKey && document.activeElement === lastNode) {
                event.preventDefault();
                firstNode.focus();
            }
        };

        document.addEventListener('keydown', onKey);
        return () => {
            document.removeEventListener('keydown', onKey);
            previous?.focus?.();
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, locked]);

    if (!open) return null;

    return (
        <div
            className="ov"
            onMouseDown={(e) => {
                if (e.target === e.currentTarget && !locked) onClose();
            }}
        >
            <div ref={dialogRef} className="dlg" role="dialog" aria-modal="true" aria-labelledby={titleId} tabIndex={-1} style={{ maxWidth }}>
                <div style={{ padding: '22px 26px 18px', display: 'flex', alignItems: 'flex-start', gap: 16, borderBottom: '1px solid #EEF0F3' }}>
                    {header}
                    <div style={{ flex: 1, minWidth: 0 }}>
                        <h2 id={titleId} style={{ margin: 0, fontSize: 17, fontWeight: 600, lineHeight: 1.4 }}>
                            {title}
                        </h2>
                        {subtitle && <p style={{ margin: '4px 0 0', fontSize: 13, color: '#64748B' }}>{subtitle}</p>}
                    </div>
                    {!locked && (
                        <button className="ib" type="button" aria-label="Fechar" onClick={onClose} style={{ width: 34, height: 34 }}>
                            <CloseIcon />
                        </button>
                    )}
                </div>
                {children}
            </div>
        </div>
    );
}

/** Rodapé padrão dos modais (fundo #FAFBFC, ações à direita). */
export function ModalFooter({ note, children }: { note?: ReactNode; children: ReactNode }) {
    return (
        <div style={{ padding: '16px 26px', borderTop: '1px solid #EEF0F3', background: '#FAFBFC', display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 10 }}>
            <span style={{ flex: '1 1 160px', fontSize: 12, color: '#64748B' }}>{note}</span>
            {children}
        </div>
    );
}
