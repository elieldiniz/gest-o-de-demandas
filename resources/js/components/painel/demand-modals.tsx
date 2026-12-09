import { isoToBr } from '@/lib/format';
import { DemandOptions, DemandRow } from '@/types/painel';
import { router, useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';
import { PriorityBadge, StatusBadge } from './badges';
import { Button } from './buttons';
import { DateInput, SelectInput, TextArea, TextInput } from './form';
import { Modal, ModalFooter } from './modal';
import { PriorityPicker } from './priority-picker';

const body = { padding: '20px 26px', display: 'flex', flexDirection: 'column', gap: 16 } as const;

interface FormProps {
    open: boolean;
    /** Demanda em edição; null = nova demanda. */
    demand: DemandRow | null;
    options: DemandOptions;
    onClose: () => void;
}

/** Modal de cadastro/edição de demanda. */
export function DemandFormModal({ open, demand, options, onClose }: FormProps) {
    const defaultStatus = options.statuses.find((s) => s.slug === 'aberta')?.id ?? options.statuses[0]?.id ?? '';
    const empty = {
        title: '',
        description: '',
        demand_type_id: '' as number | '',
        status_id: defaultStatus as number | '',
        priority_id: null as number | null,
        assignee: '',
        requester: '',
        due_date: '',
    };
    const form = useForm(empty);

    useEffect(() => {
        if (!open) return;
        form.clearErrors();
        form.setData(
            demand
                ? {
                      title: demand.title,
                      description: demand.description ?? '',
                      demand_type_id: demand.type_id,
                      status_id: demand.status.id,
                      priority_id: demand.priority?.id ?? null,
                      assignee: demand.assignee ?? '',
                      requester: demand.requester ?? '',
                      due_date: demand.due_date ?? '',
                  }
                : empty,
        );
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, demand?.id]);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: onClose };
        if (demand) form.put(route('demandas.update', demand.id), opts);
        else form.post(route('demandas.store'), opts);
    };

    const err = form.errors;

    return (
        <Modal open={open} onClose={onClose} title={demand ? 'Editar demanda' : 'Nova demanda'} subtitle="Campos marcados com * são obrigatórios.">
            <form onSubmit={submit} noValidate>
                <div style={body}>
                    <TextInput
                        label="Título *"
                        value={form.data.title}
                        error={err.title}
                        onValueChange={(v) => form.setData('title', v)}
                        autoFocus
                        maxLength={255}
                    />
                    <TextArea
                        label="Descrição"
                        rows={3}
                        value={form.data.description}
                        error={err.description}
                        onValueChange={(v) => form.setData('description', v)}
                    />
                    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: 16 }}>
                        <SelectInput
                            label="Tipo *"
                            value={form.data.demand_type_id}
                            error={err.demand_type_id}
                            options={[{ value: '', label: 'Selecione…' }, ...options.types.map((t) => ({ value: t.id, label: t.name }))]}
                            onValueChange={(v) => form.setData('demand_type_id', v === '' ? '' : Number(v))}
                        />
                        <TextInput
                            label="Solicitante"
                            value={form.data.requester}
                            error={err.requester}
                            onValueChange={(v) => form.setData('requester', v)}
                        />
                        <TextInput
                            label="Responsável *"
                            list="assignee-options"
                            value={form.data.assignee}
                            error={err.assignee}
                            onValueChange={(v) => form.setData('assignee', v)}
                            autoComplete="off"
                        />
                        <datalist id="assignee-options">
                            {options.assignees.map((a) => (
                                <option key={a.id} value={a.name} />
                            ))}
                        </datalist>
                        <SelectInput
                            label="Status *"
                            value={form.data.status_id}
                            error={err.status_id}
                            options={options.statuses.map((s) => ({ value: s.id, label: s.name }))}
                            onValueChange={(v) => form.setData('status_id', v === '' ? '' : Number(v))}
                        />
                        <DateInput label="Prazo" value={form.data.due_date} error={err.due_date} onValueChange={(v) => form.setData('due_date', v)} />
                    </div>
                    <PriorityPicker options={options.priorities} value={form.data.priority_id} onChange={(v) => form.setData('priority_id', v)} />
                </div>
                <ModalFooter note="* obrigatório">
                    <Button variant="secondary" onClick={onClose}>
                        Cancelar
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        {form.processing ? 'Salvando…' : demand ? 'Salvar alterações' : 'Salvar demanda'}
                    </Button>
                </ModalFooter>
            </form>
        </Modal>
    );
}

/** Modal de detalhes (somente leitura). */
export function DemandViewModal({ demand, onClose, onEdit }: { demand: DemandRow | null; onClose: () => void; onEdit: (d: DemandRow) => void }) {
    if (!demand) return null;
    const fields: [string, string | null][] = [
        ['Tipo', demand.type],
        ['Responsável', demand.assignee],
        ['Solicitante', demand.requester],
        ['Prazo', demand.due_date ? isoToBr(demand.due_date) : null],
        ['Cadastro', isoToBr(demand.created_at)],
        ['Origem', demand.origin],
        ['Status no Jira', demand.jira_status],
    ];

    return (
        <Modal open onClose={onClose} title={demand.title} header={undefined} maxWidth={640}>
            <div style={body}>
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8 }}>
                    <StatusBadge item={demand.status} />
                    <PriorityBadge item={demand.priority} />
                </div>
                <dl style={{ margin: 0, display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))', gap: 14 }}>
                    {fields.map(([k, v]) => (
                        <div key={k}>
                            <dt style={{ fontSize: 12, color: '#64748B' }}>{k}</dt>
                            <dd style={{ margin: '2px 0 0', fontSize: 13.5, color: v ? '#0F172A' : '#94A3B8' }}>{v || '—'}</dd>
                        </div>
                    ))}
                </dl>
                <div>
                    <div style={{ fontSize: 12, color: '#64748B' }}>Descrição</div>
                    <p
                        style={{
                            margin: '4px 0 0',
                            fontSize: 13.5,
                            lineHeight: 1.55,
                            whiteSpace: 'pre-wrap',
                            color: demand.description ? '#0F172A' : '#94A3B8',
                        }}
                    >
                        {demand.description || 'Sem descrição.'}
                    </p>
                </div>
            </div>
            <ModalFooter note="">
                <Button variant="secondary" onClick={onClose}>
                    Fechar
                </Button>
                <Button onClick={() => onEdit(demand)}>Editar</Button>
            </ModalFooter>
        </Modal>
    );
}

/** Confirmação de exclusão (exclusão lógica). */
export function DeleteDemandModal({ demand, onClose }: { demand: DemandRow | null; onClose: () => void }) {
    const [busy, setBusy] = useState(false);
    if (!demand) return null;

    const confirm = () =>
        router.delete(route('demandas.destroy', demand.id), {
            preserveScroll: true,
            onStart: () => setBusy(true),
            onFinish: () => setBusy(false),
            onSuccess: onClose,
        });

    return (
        <Modal open onClose={onClose} title="Excluir demanda?" maxWidth={480}>
            <div style={body}>
                <p style={{ margin: 0, fontSize: 14, lineHeight: 1.55, color: '#334155' }}>
                    Tem certeza que deseja excluir “<strong>{demand.title}</strong>”? Ela deixará de aparecer na lista e nos indicadores.
                </p>
            </div>
            <ModalFooter note="">
                <Button variant="secondary" onClick={onClose}>
                    Cancelar
                </Button>
                <Button onClick={confirm} disabled={busy} style={{ background: '#E5484D' }}>
                    {busy ? 'Excluindo…' : 'Excluir'}
                </Button>
            </ModalFooter>
        </Modal>
    );
}
