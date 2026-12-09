import { PriorityOption } from '@/types/painel';

interface Props {
    options: PriorityOption[];
    value: number | null;
    onChange: (value: number | null) => void;
}

/**
 * Seleção de prioridade por botões (Baixa/Média/Alta/Urgente). Opcional:
 * clicar na opção ativa limpa a seleção.
 */
export function PriorityPicker({ options, value, onChange }: Props) {
    return (
        <fieldset style={{ border: 0, padding: 0, margin: 0, minWidth: 0 }}>
            <legend style={{ fontSize: 13, fontWeight: 500, color: '#334155', padding: 0, marginBottom: 6 }}>Prioridade</legend>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, minmax(0, 1fr))', gap: 6 }}>
                {options.map((p) => {
                    const on = value === p.id;

                    return (
                        <button
                            key={p.id}
                            type="button"
                            aria-pressed={on}
                            onClick={() => onChange(on ? null : p.id)}
                            style={{
                                height: 40,
                                display: 'inline-flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                gap: 6,
                                borderRadius: 10,
                                fontSize: 13,
                                fontWeight: 500,
                                border: `1px solid ${on ? (p.color_dot ?? '#818CF8') : '#E2E8F0'}`,
                                background: on ? (p.color_bg ?? '#EEF2FF') : '#fff',
                                color: on ? (p.color_fg ?? '#3730A3') : '#334155',
                            }}
                        >
                            <span style={{ width: 6, height: 6, borderRadius: 3, background: p.color_dot ?? '#94A3B8' }} />
                            {p.name}
                        </button>
                    );
                })}
            </div>
        </fieldset>
    );
}
