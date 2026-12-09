/** Tipos compartilhados do Painel de Demandas (espelham as props do Inertia). */

export interface Colored {
    id: number;
    name: string;
    color_bg: string | null;
    color_fg: string | null;
    color_dot: string | null;
}

export type StatusOption = Colored & { slug: string; is_open: boolean };
export type PriorityOption = Colored & { slug: string };
export interface TypeOption {
    id: number;
    name: string;
}

export interface DemandRow {
    id: number;
    title: string;
    description: string | null;
    type: string | null;
    type_id: number;
    status: StatusOption;
    priority: PriorityOption | null;
    assignee: string | null;
    assignee_id: number | null;
    requester: string | null;
    due_date: string | null;
    created_at: string;
    origin: string | null;
    jira_status: string | null;
    is_overdue: boolean;
}

export interface PaginationMeta {
    page: number;
    lastPage: number;
    total: number;
    from: number;
    to: number;
    perPage: number;
}

export interface ToastMessage {
    id: number;
    kind: 'success' | 'error';
    title: string;
    message?: string;
}

export interface DemandFilters {
    tab: 'abertas' | 'concluidas' | 'todas';
    q: string;
    status: number | null;
    responsavel: number | null;
    tipo: number | null;
    prioridade: number | 'none' | null;
}

export interface DemandOptions {
    statuses: StatusOption[];
    priorities: PriorityOption[];
    assignees: { id: number; name: string }[];
    types: TypeOption[];
}

export interface TabCounts {
    abertas: number;
    concluidas: number;
    todas: number;
}

export interface DashboardStatsData {
    total: number;
    kpis: { pending: number; inProgress: number; waiting: number; completed: number };
    typeCount: number;
    assigneeCount: number;
    byStatus: { id: number; name: string; color: string | null; count: number }[];
    zeroStatuses: string[];
    byAssignee: { name: string; count: number; open: number; segments: { name: string; color: string | null; count: number }[] }[];
    byType: { name: string; count: number }[];
}

export interface ImportRow {
    line: number;
    title: string;
    type: string;
    assignee: string;
    statusJira: string;
    status: string;
    status_id: number;
    unknown: boolean;
    flag: 'new' | 'dup' | 'existing';
    dupOf: number | null;
}

export interface ImportPreview {
    token: string;
    file: { name: string; size: number };
    rows: ImportRow[];
    summary: { total: number; new: number; duplicate: number; existing: number; unknownStatus: number; byStatus: Record<string, number> };
}
