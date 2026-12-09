import { fmt, plural } from '@/lib/format';
import { HttpError, postJson } from '@/lib/http';
import { ImportPreview, ImportRow, StatusOption } from '@/types/painel';
import { router } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { Button } from './buttons';
import { UploadIcon } from './icons';
import { Modal, ModalFooter } from './modal';
import { useToast } from './toast';

type Step = 1 | 2 | 3;

const kb = (n: number) => `${(n / 1024).toLocaleString('pt-BR', { maximumFractionDigits: 1 })} KB`;

/** Mesma regra do servidor: manual > modo; "já cadastrada" nunca entra. */
function isIncluded(r: ImportRow, mode: 'first' | 'all', ov: Record<number, boolean>): boolean {
    if (r.flag === 'existing') return false;
    if (r.line in ov) return ov[r.line];

    return mode === 'all' || r.flag === 'new';
}

interface Props {
    open: boolean;
    statuses: StatusOption[];
    onClose: () => void;
}

/** Importação do Jira em três etapas: arquivo → prévia → gravação. */
export function ImportModal({ open, statuses, onClose }: Props) {
    const toast = useToast();
    const [step, setStep] = useState<Step>(1);
    const [preview, setPreview] = useState<ImportPreview | null>(null);
    const [mode, setMode] = useState<'first' | 'all'>('first');
    const [ov, setOv] = useState<Record<number, boolean>>({});
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        if (open) {
            setStep(1);
            setPreview(null);
            setMode('first');
            setOv({});
            setError(null);
            setLoading(false);
        }
    }, [open]);

    const colors = useMemo(() => Object.fromEntries(statuses.map((s) => [s.name, s])), [statuses]);
    const rows = preview?.rows ?? [];
    const selected = rows.filter((r) => isIncluded(r, mode, ov)).length;

    const upload = async (file: File | undefined) => {
        if (!file) return;
        setError(null);
        setLoading(true);
        try {
            const body = new FormData();
            body.append('file', file);
            setPreview(await postJson<ImportPreview>(route('importacoes.preview'), body));
            setOv({});
            setStep(2);
        } catch (e) {
            setError(e instanceof HttpError ? e.message : 'Não foi possível ler o arquivo.');
        } finally {
            setLoading(false);
        }
    };

    const confirm = async () => {
        if (!preview || loading || selected === 0) return;
        setError(null);
        setLoading(true);
        setStep(3);
        try {
            const res = await postJson<{ imported: number; skipped: number; batch: { file_name: string } }>(route('importacoes.commit'), {
                token: preview.token,
                duplicate_mode: mode,
                overrides: ov,
            });
            onClose();
            router.get('/demandas', {}, { replace: true });
            toast.success(
                plural(res.imported, 'demanda importada', 'demandas importadas'),
                res.skipped > 0
                    ? `${plural(res.skipped, 'linha ficou', 'linhas ficaram')} de fora (duplicadas ou desmarcadas).`
                    : 'Todas as linhas do arquivo foram importadas.',
            );
        } catch (e) {
            setError(e instanceof HttpError ? e.message : 'Não foi possível importar. Nada foi gravado.');
            setStep(2);
        } finally {
            setLoading(false);
        }
    };

    const locked = step === 3;
    const steps = ['Arquivo', 'Prévia', 'Importação'];
    const stats = preview
        ? [
              { label: 'Linhas lidas', value: preview.summary.total, c: '#CBD5E1' },
              { label: 'Novas', value: preview.summary.new, c: '#22A06B' },
              { label: 'Possíveis duplicadas', value: preview.summary.duplicate, c: '#E0A526' },
              { label: 'Já cadastradas', value: preview.summary.existing, c: '#94A3B8' },
          ]
        : [];
    const mapped = new Set(rows.map((r) => r.statusJira).filter(Boolean)).size;

    return (
        <Modal
            open={open}
            onClose={onClose}
            locked={locked}
            maxWidth={940}
            title="Importar do Jira"
            subtitle="Confira os registros antes de gravar. Nada é salvo até você confirmar."
            header={
                <span
                    style={{
                        width: 40,
                        height: 40,
                        borderRadius: 10,
                        background: '#EEF2FF',
                        color: '#4F46E5',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        flex: 'none',
                    }}
                >
                    <UploadIcon size={18} />
                </span>
            }
        >
            <div style={{ padding: '14px 26px', display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 10, fontSize: 13 }}>
                {steps.map((label, i) => {
                    const n = (i + 1) as Step;
                    const on = step === n;
                    const done = step > n;

                    return (
                        <span
                            key={label}
                            style={{
                                display: 'flex',
                                alignItems: 'center',
                                gap: 8,
                                color: on || done ? '#0F172A' : '#94A3B8',
                                fontWeight: on ? 600 : 500,
                            }}
                        >
                            <span
                                style={{
                                    width: 22,
                                    height: 22,
                                    borderRadius: 11,
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    justifyContent: 'center',
                                    fontSize: 12,
                                    background: on ? '#4F46E5' : done ? '#E0E7FF' : '#F1F5F9',
                                    color: on ? '#fff' : done ? '#4338CA' : '#94A3B8',
                                }}
                            >
                                {n}
                            </span>
                            {label}
                            {n < 3 && <span style={{ width: 28, height: 2, borderRadius: 1, background: done ? '#A5B4FC' : '#E2E8F0' }} />}
                        </span>
                    );
                })}
                <span style={{ flex: 1 }} />
                {preview && (
                    <span
                        style={{
                            height: 28,
                            padding: '0 10px',
                            background: '#F8FAFC',
                            border: '1px solid #EEF0F3',
                            borderRadius: 8,
                            fontSize: 12,
                            color: '#475569',
                            display: 'inline-flex',
                            alignItems: 'center',
                        }}
                    >
                        {preview.file.name} · {fmt(preview.summary.total)} linhas · {kb(preview.file.size)}
                    </span>
                )}
            </div>

            {error && (
                <div
                    role="alert"
                    style={{
                        margin: '0 26px 12px',
                        padding: '10px 14px',
                        borderRadius: 10,
                        background: '#FDECEC',
                        border: '1px solid #F8C9CB',
                        color: '#C9353B',
                        fontSize: 13,
                    }}
                >
                    {error}
                </div>
            )}

            {step === 1 && (
                <div style={{ padding: '4px 26px 26px' }}>
                    <div
                        style={{
                            border: '1.5px dashed #CBD5E1',
                            borderRadius: 14,
                            background: '#FAFBFC',
                            padding: '36px 24px',
                            display: 'flex',
                            flexDirection: 'column',
                            alignItems: 'center',
                            textAlign: 'center',
                            gap: 6,
                        }}
                    >
                        <div style={{ fontSize: 14, fontWeight: 600 }}>Selecione o CSV exportado do Jira</div>
                        <div style={{ fontSize: 12.5, color: '#64748B' }}>Colunas lidas: Tipo de item, Resumo, Responsável e Status</div>
                        <label className="btn2" style={{ marginTop: 12, cursor: loading ? 'wait' : 'pointer', opacity: loading ? 0.7 : 1 }}>
                            {loading ? 'Lendo arquivo…' : 'Escolher arquivo'}
                            <input
                                type="file"
                                accept=".csv,.txt,text/csv"
                                disabled={loading}
                                onChange={(e) => {
                                    upload(e.target.files?.[0]);
                                    e.target.value = '';
                                }}
                                style={{ position: 'absolute', width: 1, height: 1, opacity: 0 }}
                            />
                        </label>
                    </div>
                </div>
            )}

            {step === 2 && preview && (
                <>
                    <div
                        style={{
                            borderTop: '1px solid #EEF0F3',
                            background: '#FAFBFC',
                            padding: '16px 26px',
                            display: 'grid',
                            gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))',
                            gap: 12,
                        }}
                    >
                        {stats.map((m) => (
                            <div key={m.label} style={{ background: '#fff', border: '1px solid #EEF0F3', borderRadius: 12, padding: '12px 14px' }}>
                                <div style={{ fontSize: 12, color: '#64748B', display: 'flex', alignItems: 'center', gap: 6 }}>
                                    <span style={{ width: 6, height: 6, borderRadius: 3, background: m.c }} />
                                    {m.label}
                                </div>
                                <div className="num" style={{ fontSize: 22, fontWeight: 600, marginTop: 4 }}>
                                    {fmt(m.value)}
                                </div>
                            </div>
                        ))}
                    </div>
                    <div style={{ padding: '18px 26px 0', display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))', gap: 16 }}>
                        <div>
                            <h3 style={{ margin: '0 0 10px', fontSize: 13, fontWeight: 600 }}>Mapeamento de colunas</h3>
                            <div style={{ display: 'flex', flexDirection: 'column', gap: 6, fontSize: 13 }}>
                                {[
                                    ['Tipo de item', 'Tipo'],
                                    ['Resumo', 'Título'],
                                    ['Responsável', 'Responsável'],
                                    ['Status', 'Status'],
                                ].map(([a, b]) => (
                                    <div key={a} style={{ display: 'grid', gridTemplateColumns: '1fr 16px 1fr', gap: 8, alignItems: 'center' }}>
                                        <span style={{ padding: '6px 10px', background: '#F8FAFC', borderRadius: 6, color: '#475569' }}>{a}</span>
                                        <span style={{ color: '#CBD5E1' }}>→</span>
                                        <span style={{ fontWeight: 500 }}>
                                            {b}{' '}
                                            {b === 'Status' && (
                                                <span style={{ fontWeight: 400, color: '#64748B' }}>
                                                    ({mapped} valores convertidos
                                                    {preview.summary.unknownStatus
                                                        ? `, ${preview.summary.unknownStatus} sem correspondência → Aberta`
                                                        : ''}
                                                    )
                                                </span>
                                            )}
                                        </span>
                                    </div>
                                ))}
                            </div>
                            <p style={{ margin: '10px 0 0', fontSize: 12, color: '#64748B', lineHeight: 1.5 }}>
                                Descrição, Solicitante, Prioridade e Prazo não existem no arquivo e ficam em branco. A linha de origem fica guardada
                                em cada demanda.
                            </p>
                        </div>
                        {preview.summary.duplicate > 0 && (
                            <div style={{ border: '1px solid #F5E6C4', background: '#FFFDF7', borderRadius: 12, padding: '14px 16px' }}>
                                <h3 style={{ margin: '0 0 4px', fontSize: 13, fontWeight: 600 }}>
                                    {plural(preview.summary.duplicate, 'possível duplicada', 'possíveis duplicadas')}
                                </h3>
                                <p style={{ margin: '0 0 12px', fontSize: 12, color: '#64748B', lineHeight: 1.5 }}>
                                    Mesmo tipo, título e status de outra linha do arquivo. Demandas já cadastradas nunca são importadas de novo.
                                </p>
                                <div
                                    role="radiogroup"
                                    aria-label="Tratamento das duplicadas"
                                    style={{ display: 'flex', flexDirection: 'column', gap: 8, fontSize: 13 }}
                                >
                                    {(
                                        [
                                            ['first', 'Importar só a primeira ocorrência'],
                                            ['all', 'Importar todas, como estão no Jira'],
                                        ] as const
                                    ).map(([v, label]) => (
                                        <label
                                            key={v}
                                            style={{
                                                display: 'flex',
                                                gap: 10,
                                                alignItems: 'center',
                                                padding: '9px 12px',
                                                background: '#fff',
                                                borderRadius: 10,
                                                cursor: 'pointer',
                                                border: `1px solid ${mode === v ? '#A5B4FC' : '#EEF0F3'}`,
                                            }}
                                        >
                                            <input
                                                type="radio"
                                                name="dup"
                                                checked={mode === v}
                                                onChange={() => setMode(v)}
                                                style={{ accentColor: '#4F46E5', margin: 0 }}
                                            />
                                            {label}
                                        </label>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                    <div style={{ padding: '18px 26px 0' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'baseline', marginBottom: 10 }}>
                            <h3 style={{ margin: 0, fontSize: 13, fontWeight: 600 }}>Prévia</h3>
                            <span className="num" style={{ fontSize: 12, color: '#64748B' }}>
                                {fmt(rows.length)} linhas
                            </span>
                        </div>
                        <div className="tbl" style={{ border: '1px solid #EEF0F3', borderRadius: 12, overflow: 'auto', maxHeight: 300 }}>
                            <table>
                                <thead>
                                    <tr>
                                        <th style={{ width: 28 }}>
                                            <span style={{ position: 'absolute', left: -9999 }}>Incluir</span>
                                        </th>
                                        <th style={{ width: 52 }}>Linha</th>
                                        <th>Título</th>
                                        <th>Status</th>
                                        <th>Verificação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.map((r) => {
                                        const inc = isIncluded(r, mode, ov);
                                        const st = colors[r.status];
                                        const verif =
                                            r.flag === 'existing' ? 'Já cadastrada' : r.flag === 'dup' ? `Duplicada da linha ${r.dupOf}` : 'Nova';

                                        return (
                                            <tr key={r.line} style={{ background: r.flag === 'new' ? 'transparent' : '#FFFDF7' }}>
                                                <td>
                                                    <input
                                                        type="checkbox"
                                                        checked={inc}
                                                        disabled={r.flag === 'existing'}
                                                        onChange={() => setOv((o) => ({ ...o, [r.line]: !inc }))}
                                                        aria-label={`Incluir linha ${r.line}`}
                                                        style={{ accentColor: '#4F46E5' }}
                                                    />
                                                </td>
                                                <td className="num" style={{ color: '#64748B' }}>
                                                    {r.line}
                                                </td>
                                                <td style={{ color: inc ? '#0F172A' : '#94A3B8' }}>{r.title}</td>
                                                <td>
                                                    <span
                                                        style={{
                                                            display: 'inline-flex',
                                                            alignItems: 'center',
                                                            height: 22,
                                                            padding: '0 8px',
                                                            borderRadius: 6,
                                                            fontSize: 12,
                                                            fontWeight: 500,
                                                            whiteSpace: 'nowrap',
                                                            background: st?.color_bg ?? '#F1F5F9',
                                                            color: st?.color_fg ?? '#475569',
                                                        }}
                                                    >
                                                        {r.status}
                                                    </span>
                                                </td>
                                                <td
                                                    style={{
                                                        fontSize: 12.5,
                                                        whiteSpace: 'nowrap',
                                                        color: r.flag === 'new' ? '#15803D' : r.flag === 'dup' ? '#A16207' : '#64748B',
                                                        fontWeight: r.flag === 'new' ? 400 : 500,
                                                    }}
                                                >
                                                    {verif}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div style={{ marginTop: 20 }}>
                        <ModalFooter note="Desmarque linhas na prévia para não importá-las.">
                            <Button
                                variant="secondary"
                                onClick={() => {
                                    setStep(1);
                                    setPreview(null);
                                    setError(null);
                                }}
                            >
                                Voltar
                            </Button>
                            <Button onClick={confirm} disabled={selected === 0 || loading}>
                                {selected ? `Importar ${plural(selected, 'demanda', 'demandas')}` : 'Nada para importar'}
                            </Button>
                        </ModalFooter>
                    </div>
                </>
            )}

            {step === 3 && (
                <div style={{ padding: '24px 26px 30px', borderTop: '1px solid #EEF0F3' }} aria-live="polite">
                    <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 13.5, marginBottom: 10 }}>
                        <span style={{ fontWeight: 500 }}>Importando demandas…</span>
                        <span className="num" style={{ color: '#64748B' }}>
                            {fmt(selected)} {selected === 1 ? 'demanda' : 'demandas'}
                        </span>
                    </div>
                    <div style={{ height: 8, borderRadius: 4, background: '#EEF0F3', overflow: 'hidden' }}>
                        <div className="sk" style={{ height: 8, borderRadius: 4, width: '100%' }} />
                    </div>
                    <p style={{ margin: '12px 0 0', fontSize: 12.5, color: '#64748B' }}>Não feche esta janela.</p>
                </div>
            )}
        </Modal>
    );
}
