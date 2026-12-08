# Painel de Demandas — Database Schema

<!-- inputs: project-description.md@sha256:b2b7fd639e60 user-stories.md@sha256:fc0aaf65f3c5 -->

## Overview

O modelo gira em torno de **demands** (demandas), classificadas por três tabelas de apoio: **statuses**, **priorities** e **demand_types**, e atribuídas a um **assignee** (responsável, texto livre normalizado). Cada importação do Jira gera um registro em **import_batches**, ao qual as demandas importadas se ligam (origem e "Última importação"). **users** guarda as contas (perfil único, auto-cadastro).

Convenções (Laravel/Eloquent): tabelas plurais em snake_case, `id bigint`, chaves estrangeiras `<singular>_id`, `created_at`/`updated_at`, soft delete via `deleted_at` em **demands**. Nenhum enum de banco: status, prioridade e tipo são tabelas de apoio.

## Schema (DBML)

```dbml
// Lookup tables first, then domain tables.

Table statuses {
  id bigint [pk, increment]
  name varchar [unique, not null]
  slug varchar [unique, not null]
  color_bg varchar [null]
  color_fg varchar [null]
  color_dot varchar [null]
  is_open boolean [not null, default: true]
  is_pending boolean [not null, default: false]
  sort_order smallint [not null, default: 0]
  is_active boolean [not null, default: true]
  created_at timestamp
  updated_at timestamp
}

Table priorities {
  id bigint [pk, increment]
  name varchar [unique, not null]
  slug varchar [unique, not null]
  color_bg varchar [null]
  color_fg varchar [null]
  color_dot varchar [null]
  sort_order smallint [not null, default: 0]
  is_active boolean [not null, default: true]
  created_at timestamp
  updated_at timestamp
}

Table demand_types {
  id bigint [pk, increment]
  name varchar [unique, not null]
  slug varchar [unique, not null]
  is_active boolean [not null, default: true]
  created_at timestamp
  updated_at timestamp
}

Table users {
  id bigint [pk, increment]
  name varchar [not null]
  email varchar [unique, not null]
  email_verified_at timestamp [null]
  password varchar [not null]
  remember_token varchar [null]
  created_at timestamp
  updated_at timestamp
}

Table assignees {
  id bigint [pk, increment]
  name varchar [unique, not null]
  created_at timestamp
  updated_at timestamp
}

Table import_batches {
  id bigint [pk, increment]
  user_id bigint [ref: > users.id, not null]
  file_name varchar [not null]
  file_size_bytes bigint [null]
  total_rows integer [not null, default: 0]
  imported_rows integer [not null, default: 0]
  skipped_rows integer [not null, default: 0]
  duplicate_mode varchar [not null, default: 'first']
  created_at timestamp
  updated_at timestamp
}

Table demands {
  id bigint [pk, increment]
  title varchar [not null]
  description text [null]
  demand_type_id bigint [ref: > demand_types.id, not null]
  status_id bigint [ref: > statuses.id, not null]
  priority_id bigint [ref: > priorities.id, null]
  assignee_id bigint [ref: > assignees.id, null]
  requester varchar [null]
  due_date date [null]
  jira_status varchar [null]
  import_batch_id bigint [ref: > import_batches.id, null]
  source_line integer [null]
  created_by bigint [ref: > users.id, null]
  created_at timestamp
  updated_at timestamp
  deleted_at timestamp [null]

  indexes {
    (demand_type_id, title, status_id)
    status_id
    assignee_id
    due_date
  }
}
```

## Relationships

- Uma **demand** pertence a um **demand_type**, a um **status** e, opcionalmente, a uma **priority** e a um **assignee**.
- Uma **demand** pode pertencer a um **import_batch** (quando importada do Jira) e guarda a linha de origem em `source_line`.
- Um **import_batch** pertence ao **user** que executou a importação e tem muitas **demands**.
- Uma **demand** pode ter sido criada por um **user** (`created_by`; nulo em importadas legadas).
- **statuses**, **priorities** e **demand_types** têm muitas **demands**; **assignees** tem muitas **demands**.

## Lookup Table Seeds

- **statuses** (nome → is_open / is_pending): Aberta (sim/sim), Em triagem (sim/sim), A fazer (sim/sim), Em andamento (sim/não), Aguardando terceiros (sim/não), Em revisão (sim/não), Concluída (não/não), Cancelada (não/não). Com cores `color_*` conforme o protótipo.
- **priorities**: Baixa, Média, Alta, Urgente (cores conforme o protótipo).
- **demand_types** (base inicial): Chamado, Tarefa, Tarefa | E-mail, Tarefa | Chat, Atividade de Projeto, Projeto, Subtarefa, Ticket CobranSaaS, Ticket Ibratan. Tipos novos vindos de importação são criados sob demanda.

## Notes & Conventions

- **Soft delete** apenas em `demands` (US-5.3); consultas, KPIs e a checagem de duplicidade da importação desconsideram demandas excluídas.
- **Duplicidade** (tipo + título + status) é verificada pela aplicação e **não** é `unique`, pois o modo "importar todas" e a edição permitem repetições; o índice composto acelera a checagem.
- **Demanda em aberto** e **Pendente** derivam de `statuses.is_open` e `statuses.is_pending`; **abas da lista** são filtros sobre esses campos.
- **Responsável vazio** na importação (`—`) = `assignee_id` nulo; o nome é normalizado e reaproveitado em `assignees` (texto livre, sem vínculo a `users`).
- **Tipo vazio** na importação usa o tipo `—` (criado em `demand_types`).
- **Origem** exibida ("arquivo · linha N") é derivada de `import_batches.file_name` + `demands.source_line`; "Última importação" = último registro de `import_batches`.
- **Mapeamento de status do Jira** (Concluído→Concluída, etc.) vive no código/config; `jira_status` guarda o valor original.
- **Linhas sem Resumo** do CSV são ignoradas na leitura e não são persistidas.
- Tabelas de infraestrutura do Laravel (`sessions`, `password_reset_tokens`, `cache`, `jobs`) vêm do framework e não são modeladas aqui.
- Sem upload de arquivos persistido: o CSV é processado e descartado (apenas nome e tamanho ficam em `import_batches`).

## Open Questions

- Responsável como texto livre normalizado em `assignees` (assumido) ou vínculo a `users`?
- Banco de produção (MySQL vs PostgreSQL) — afeta collation para busca sem acentos.
