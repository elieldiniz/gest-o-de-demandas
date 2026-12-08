# Painel de Demandas — Project Phases

<!-- inputs: project-description.md@sha256:b2b7fd639e60 user-stories.md@sha256:fc0aaf65f3c5 database-schema.md@sha256:5b3e1c727e2b -->

## Overview

A construção segue a estratégia **foundation-first**: primeiro a base de dados (migrations e seeders), depois os models com todos os relacionamentos, depois a base do frontend (tokens do design, layout e componentes compartilhados); só então entram os fluxos — autenticação, lista, dashboard, CRUD de demandas e importação do Jira. São **10 fases**; cada fase (com suas sub-fases) cabe em uma sessão de agente e é referenciada pelo número (`Phase 5`, `Phase 8.2`).

**Corte do MVP:** o escopo descrito (auth, dashboard, lista, CRUD, importação do Jira, persistência) é todo MVP — o MVP se completa na **Phase 9**. A Phase 10 é de endurecimento e preparo de release. O design de referência é o protótipo `.spec/init/design/painel-de-demandas/Main.dc.html` (tokens e valores nos estilos inline e no bloco `<style>`); ele cobre a tela de Demandas, os modais de cadastro/detalhe/importação e o toast. **Telas de login/registro e a confirmação de exclusão não existem no protótipo** — ver Open Questions.

**Conventions:**
- `[ ]` pending · `[x]` done in the codebase.
- Phases and sub-phases are numbered (`Phase 1`, `Phase 5.3`) for reference by AI agents.
- Business-logic tasks list the **feature tests** to generate; frontend-only tasks list validatable **acceptance criteria** and a **Design ref**.
- Stack: Laravel + Inertia + React, testes com Pest. Estado do codebase na geração deste plano: repositório vazio (nenhuma tarefa concluída).

---

## Phase 1: Fundação — Projeto e banco de dados

**Goal:** Projeto Laravel/Inertia/React rodando com todo o schema migrado e as tabelas de apoio semeadas. · **Depends on:** none · **Covers:** Tech Stack; tabelas statuses, priorities, demand_types, users, assignees, import_batches, demands

### Phase 1.1: Scaffold e configuração

- [ ] **Task:** Criar o projeto Laravel com o starter kit React/Inertia (Vite, TypeScript, Tailwind), Pest e SQLite para dev/testes.
  - **Acceptance criteria:**
    - `php artisan serve` e `npm run dev` sobem a aplicação sem erro; `npm run build` conclui.
    - `php artisan test` executa a suíte Pest (com ao menos um teste de fumaça verde).
    - Banco de testes é SQLite em memória (`RefreshDatabase`).
  - **Traces:** Tech Stack (project-description)

- [ ] **Task:** Configurar localidade e parâmetros da aplicação (`pt_BR`, fuso `America/Sao_Paulo`, `IMPORT_MAX_KB` com padrão 5120, `IMPORT_TMP_TTL_MINUTES` com padrão 60) e `.env.example`.
  - **Acceptance criteria:**
    - `config/app.php` usa `pt_BR` e o fuso definido; datas "hoje" usam esse fuso.
    - Parâmetros de importação lidos de `config/demandas.php` com os padrões acima e sobrescritíveis via `.env`.
    - `.env.example` documenta todas as variáveis novas.
  - **Traces:** US-6.1 (limite de tamanho), Tech Stack

### Phase 1.2: Migrations

- [ ] **Task:** Migrations das tabelas de apoio `statuses`, `priorities` e `demand_types` conforme o schema.
  - **Acceptance criteria:**
    - Colunas, tipos, `unique` (name, slug) e defaults (`is_open` true, `is_pending` false, `sort_order` 0, `is_active` true) idênticos ao DBML.
    - `statuses` possui `color_bg`, `color_fg`, `color_dot`, `is_open`, `is_pending`; `priorities` possui as cores; nenhuma coluna enum.
    - `migrate:fresh` executa sem erro.
  - **Feature tests:** `lookup_tables_have_expected_columns_and_unique_indexes` → inserir slug/nome duplicado em cada tabela lança exceção de unicidade.
  - **Traces:** tables statuses, priorities, demand_types

- [ ] **Task:** Migrations de `users` (nome, e-mail único, senha em hash, remember_token) e `assignees` (nome único).
  - **Acceptance criteria:**
    - `users.email` único; `assignees.name` único; timestamps presentes.
    - Tabelas de infraestrutura do Laravel (`sessions`, `password_reset_tokens`, `cache`, `jobs`) mantidas pelo framework.
  - **Feature tests:** `users_email_must_be_unique`, `assignees_name_must_be_unique` → duplicidade viola a constraint.
  - **Traces:** tables users, assignees

- [ ] **Task:** Migration de `import_batches` (user_id, file_name, file_size_bytes, total_rows, imported_rows, skipped_rows, duplicate_mode padrão `first`).
  - **Acceptance criteria:**
    - FK `user_id → users.id` não nula; contadores inteiros com default 0.
    - `duplicate_mode` com default `first` (string, não enum).
  - **Traces:** table import_batches

- [ ] **Task:** Migration de `demands` com FKs, índices e soft delete.
  - **Acceptance criteria:**
    - Colunas do DBML: title, description, demand_type_id, status_id, priority_id (nulo), assignee_id (nulo), requester, due_date (date), jira_status, import_batch_id (nulo), source_line, created_by (nulo), timestamps, `deleted_at`.
    - FKs para demand_types, statuses, priorities, assignees, import_batches e users; índices: (demand_type_id, title, status_id), status_id, assignee_id, due_date.
    - Sem `unique` na combinação tipo+título+status.
  - **Feature tests:** `demands_allow_duplicate_type_title_status` → duas demandas com mesmo tipo, título e status podem coexistir; `deleting_a_status_in_use_is_restricted` → FK impede remover status com demandas.
  - **Traces:** table demands; US-5.3 (soft delete); US-6.3

### Phase 1.3: Seeders

- [ ] **Task:** `StatusSeeder` com os oito status, flags e cores do protótipo.
  - **Acceptance criteria:**
    - Cria Aberta, Em triagem, A fazer, Em andamento, Aguardando terceiros, Em revisão, Concluída, Cancelada com `sort_order` nessa sequência.
    - `is_open` falso apenas em Concluída e Cancelada; `is_pending` verdadeiro apenas em Aberta, Em triagem e A fazer.
    - Cores (`color_bg/fg/dot`) copiadas do mapa `SC` do protótipo; seeder é idempotente (rodar duas vezes não duplica).
  - **Feature tests:** `status_seeder_creates_expected_flags` → asserta is_open/is_pending de cada status; `status_seeder_is_idempotent` → segunda execução mantém 8 linhas.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (constantes ST/SC)
  - **Traces:** table statuses; US-2.1, US-3.1

- [ ] **Task:** `PrioritySeeder` (Baixa, Média, Alta, Urgente com cores do mapa `PC`) e `DemandTypeSeeder` (nove tipos da base inicial).
  - **Acceptance criteria:**
    - Prioridades na ordem Baixa < Média < Alta < Urgente (`sort_order`).
    - Tipos: Chamado, Tarefa, Tarefa | E-mail, Tarefa | Chat, Atividade de Projeto, Projeto, Subtarefa, Ticket CobranSaaS, Ticket Ibratan; slugs únicos mesmo com `|`.
    - Seeders idempotentes e registrados no `DatabaseSeeder`.
  - **Feature tests:** `priority_seeder_creates_four_levels`, `demand_type_seeder_creates_base_types_with_unique_slugs`.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (constantes PR/PC/BASE_TIPOS)
  - **Traces:** tables priorities, demand_types; US-4.1

---

## Phase 2: Fundação — Models e relacionamentos

**Goal:** Todos os models prontos, com relacionamentos, casts, scopes e factories. · **Depends on:** Phase 1 · **Covers:** todas as tabelas; regras de aberto/pendente, duplicidade e normalização

### Phase 2.1: Models de apoio e usuários

- [ ] **Task:** Models `Status`, `Priority` e `DemandType` com `hasMany(Demand)`, casts booleanos, scopes `ordered()`/`active()` e `Status::scopeOpen/Pending`.
  - **Acceptance criteria:**
    - `Status::open()` retorna só status com `is_open`; `Status::pending()` só `is_pending`.
    - `DemandType::findOrCreateByName()` normaliza o nome (trim, espaços colapsados) e cria slug único; nome vazio resolve para o tipo `—`.
    - `$fillable` e casts definidos; relacionamento `demands()` funciona.
  - **Feature tests:** `open_scope_excludes_concluida_and_cancelada`, `pending_scope_returns_aberta_triagem_a_fazer`, `demand_type_find_or_create_normalizes_and_is_idempotent`, `blank_type_resolves_to_dash_type`.
  - **Traces:** tables statuses, priorities, demand_types; US-2.1, US-3.1, US-6.4

- [ ] **Task:** Model `Assignee` com normalização e `findOrCreateByName`; `—`/vazio resolve para `null`.
  - **Acceptance criteria:**
    - Nome é aparado e tem espaços internos colapsados; comparação reutiliza registro existente (sem diferenciar caixa).
    - Valor vazio ou `—` retorna `null` (sem criar registro).
    - `hasMany(Demand)` definido.
  - **Feature tests:** `assignee_find_or_create_reuses_existing_ignoring_case`, `blank_or_dash_assignee_resolves_to_null`.
  - **Traces:** table assignees; US-2.3, US-6.4

- [ ] **Task:** Models `User` (hasMany `importBatches`, hasMany `createdDemands`) e `ImportBatch` (belongsTo `user`, hasMany `demands`, accessor de "última importação").
  - **Acceptance criteria:**
    - `User` usa hash automático da senha (cast `hashed`).
    - `ImportBatch::latestOne()` devolve o lote mais recente (ou `null`).
    - Relacionamentos inversos consistentes.
  - **Feature tests:** `user_password_is_stored_hashed`, `import_batch_latest_returns_most_recent`.
  - **Traces:** tables users, import_batches; US-1.1, US-6.5

### Phase 2.2: Model Demand e factories

- [ ] **Task:** Model `Demand` com `SoftDeletes`, `belongsTo` (type, status, priority, assignee, importBatch, creator), casts (`due_date` date) e accessors (`origin`, `is_overdue`).
  - **Acceptance criteria:**
    - `origin` retorna `"<arquivo> · linha N"` quando houver lote e `source_line`; senão `null`.
    - `is_overdue` é verdadeiro só quando `due_date < hoje` e o status é aberto.
    - Exclusão é lógica; `withTrashed` recupera.
  - **Feature tests:** `overdue_only_for_open_demands_with_past_due_date`, `origin_accessor_formats_file_and_line`, `deleting_demand_is_soft`.
  - **Traces:** table demands; US-5.3, US-5.4, US-5.1

- [ ] **Task:** Scopes de consulta em `Demand`: `tab(open|closed|all)`, `search(q)`, `ofStatus`, `ofAssignee`, `ofType`, `ofPriority`, `newestFirst`.
  - **Acceptance criteria:**
    - `tab('open')` = status `is_open`; `closed` = só Concluída; `all` = todas as não excluídas (inclui Cancelada).
    - `search` ignora caixa e acentos e cobre título, descrição, solicitante e nome do responsável.
    - `newestFirst` ordena por `created_at` desc e `id` desc.
    - Todos os scopes desconsideram demandas excluídas.
  - **Feature tests:** `tab_scopes_split_open_closed_all`, `search_ignores_case_and_accents`, `filters_combine_with_and`, `soft_deleted_never_returned`.
  - **Traces:** US-3.1, US-3.2, US-3.3, US-5.3

- [ ] **Task:** Regra de duplicidade: `Demand::duplicateKey(typeId, title, statusId)` normalizado e `Demand::existingKeys()` (apenas não excluídas).
  - **Acceptance criteria:**
    - Chave ignora espaços extras e caixa no título; mesmo tipo+título+status gera a mesma chave.
    - Demandas excluídas logicamente não entram em `existingKeys()`.
  - **Feature tests:** `duplicate_key_normalizes_title`, `existing_keys_exclude_soft_deleted`.
  - **Traces:** US-6.3, table demands

- [ ] **Task:** Factories de todos os models (`DemandFactory` com states `open`, `completed`, `overdue`, `imported`).
  - **Acceptance criteria:**
    - Cada factory gera registros válidos respeitando FKs e unicidades.
    - `DemandFactory::imported()` cria um `ImportBatch` e preenche `source_line`/`jira_status`.
  - **Traces:** tables statuses, priorities, demand_types, users, assignees, import_batches, demands

---

## Phase 3: Fundação — Frontend (design system e layout)

**Goal:** Base visual fiel ao protótipo: tokens, layout e componentes compartilhados reutilizáveis. · **Depends on:** Phase 1 · **Covers:** design (Main.dc.html), US-3.3, US-4.1

### Phase 3.1: Tokens, fonte e layout

- [ ] **Task:** Tokens de design (cores, raios, sombras, tipografia) no Tailwind/CSS a partir do protótipo, e fonte Inter self-hosted.
  - **Acceptance criteria:**
    - Cores `#4F46E5` (botão primário), `#E2E8F0` (bordas), `#64748B` (texto secundário), `#EEF0F3`/`#FAFBFC` (superfícies), raios 8/10/14px conforme `.btn1/.btn2/.sel/.card`.
    - Inter carregada localmente (copiada de `vendor/google-fonts`, com licença) sem requisição externa; números tabulares na classe `.num`.
    - Página de demonstração/Storybook-like interna ou rota dev exibe os tokens.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (`<style>`) e `vendor/google-fonts/`
  - **Traces:** design (Painel de Demandas)

- [ ] **Task:** Layout de aplicação autenticada: cabeçalho "Gestão de Demandas", rótulo de sincronização, avatar com iniciais do usuário e área de conteúdo.
  - **Acceptance criteria:**
    - Cabeçalho idêntico ao protótipo; rótulo "Última importação: <arquivo>" ou "Nenhuma importação ainda" vem de prop do servidor.
    - O rótulo de sincronização é ocultado em telas pequenas (`hide-sm`).
    - O avatar exibe as iniciais do usuário logado e abre menu com "Sair".
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (cabeçalho)
  - **Traces:** US-2.4, US-6.5, US-1.2

### Phase 3.2: Componentes compartilhados

- [ ] **Task:** Componentes `StatusBadge` e `PriorityBadge` alimentados pelas cores dos lookups; `Avatar` com utilitário de iniciais.
  - **Acceptance criteria:**
    - Badge de status: pílula de 24px com ponto colorido usando `color_bg/fg/dot` vindos do servidor.
    - Prioridade ausente renderiza indicação neutra; `—` para responsável vazio.
    - Utilitário `initials("Ana Costa") → "AC"`; nome único usa duas primeiras letras.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (status/prioridade/avatar)
  - **Traces:** US-3.3, US-5.1, US-2.3

- [ ] **Task:** Componentes de formulário: `TextInput`, `Textarea`, `Select`, `DateInput`, `PriorityButtonGroup`, `FieldError` e botões `btn1`/`btn2`/ícone.
  - **Acceptance criteria:**
    - Estados padrão, foco, erro e desabilitado conforme o protótipo; mensagem de erro por campo.
    - `PriorityButtonGroup` permite selecionar uma das quatro prioridades ou limpar (opcional).
    - Campos têm `label` associado e navegação por teclado.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (formulário da demanda)
  - **Traces:** US-4.1, US-5.2

- [ ] **Task:** Componente `Modal` (overlay, ESC, clique fora, foco preso, `aria-modal`) e sistema de `Toast`.
  - **Acceptance criteria:**
    - ESC e clique no overlay fecham, exceto quando o modal estiver "bloqueado" (importação em andamento).
    - Foco entra no modal ao abrir e retorna ao disparador ao fechar.
    - Toast com ícone, título e mensagem, variantes `success`/`error`, fecha por botão × e some sozinho após alguns segundos.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (modais e toast)
  - **Traces:** US-4.2, US-6.5, US-5.3

- [ ] **Task:** Componentes `Pagination`, `EmptyState`, `ProgressBar` e utilitários de formatação (números pt-BR, datas dd/mm/aaaa, percentual).
  - **Acceptance criteria:**
    - `Pagination` mostra "Anterior"/"Próxima" e "página X de Y", desabilita nos extremos.
    - `EmptyState` aceita título, descrição e ações.
    - `fmt(1545) → "1.545"`; `pct(1,3) → "33%"`; `pct(x,0) → "0%"`; data ISO `2026-12-08 → "08/12/2026"`.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (paginação, estados vazios, funções `fmt`/`pct`)
  - **Traces:** US-3.3, US-3.4, US-2.4, US-2.1

---

## Phase 4: Autenticação

**Goal:** Auto-cadastro, login/logout e proteção de todas as rotas do painel. · **Depends on:** Phases 1–3 · **Covers:** Workflow 1; US-1.1, US-1.2, US-1.3

### Phase 4.1: Backend de autenticação

- [ ] **Task:** Registro de usuário (nome, e-mail, senha, confirmação) com login automático.
  - **Acceptance criteria:**
    - E-mail válido e único; senha com mínimo de 8 caracteres e igual à confirmação; erros de validação sem criar conta.
    - Senha gravada somente com hash.
    - Após registrar, usuário autenticado e redirecionado a `/demandas`.
  - **Feature tests:** `visitor_can_register_and_is_logged_in`, `register_rejects_duplicate_email`, `register_rejects_short_password`, `register_rejects_password_mismatch`, `password_is_hashed`.
  - **Traces:** US-1.1; table users; workflow 1

- [ ] **Task:** Login e logout com limitação de tentativas.
  - **Acceptance criteria:**
    - Credenciais válidas iniciam sessão e redirecionam a `/demandas`.
    - Credenciais inválidas retornam mensagem genérica sem indicar qual campo falhou.
    - Após 5 falhas seguidas (mesmo e-mail/IP) o login é bloqueado temporariamente (HTTP 429/erro de throttle).
    - Logout invalida a sessão e redireciona ao login.
  - **Feature tests:** `valid_credentials_log_in`, `invalid_credentials_show_generic_error`, `login_is_throttled_after_five_failures`, `logout_ends_session`.
  - **Traces:** US-1.2; workflow 1

- [ ] **Task:** Middleware de proteção das rotas do painel e redirecionamento de convidados/autenticados.
  - **Acceptance criteria:**
    - Qualquer rota de demandas, dashboard ou importação sem sessão redireciona ao login (requisições JSON/XHR recebem 401).
    - Usuário autenticado que acessa login/registro vai para `/demandas`; `/` redireciona para `/demandas`.
    - Nenhuma ação protegida altera dados sem sessão.
  - **Feature tests:** `guest_is_redirected_from_demands_routes`, `guest_json_request_gets_401`, `authenticated_user_is_redirected_from_login`, `guest_cannot_mutate_data`.
  - **Traces:** US-1.3; workflow 1

### Phase 4.2: Telas de autenticação

- [ ] **Task:** Telas de Registro e Login usando os tokens e componentes do design system.
  - **Acceptance criteria:**
    - Formulários com campos, erros por campo, estado de envio e link entre telas; responsivas.
    - Visual consistente com o restante do sistema (sem design específico; ver Open Questions).
    - Erros de validação e de throttle exibidos de forma legível.
  - **Design ref:** não há tela no protótipo; usar tokens de `.spec/init/design/painel-de-demandas/Main.dc.html`
  - **Traces:** US-1.1, US-1.2

- [ ] **Task:** Menu do usuário no cabeçalho com ação "Sair".
  - **Acceptance criteria:**
    - Avatar abre menu com nome/e-mail e "Sair"; acionável por teclado.
    - "Sair" encerra a sessão e leva ao login.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (avatar "AC" no cabeçalho)
  - **Traces:** US-1.2

---

## Phase 5: Lista de demandas

**Goal:** Tela de Demandas com abas, busca, filtros, tabela e paginação. · **Depends on:** Phases 2, 3, 4 · **Covers:** Workflow 3; US-3.1, US-3.2, US-3.3, US-3.4

### Phase 5.1: Backend da lista

- [ ] **Task:** Endpoint `GET /demandas` (Inertia) com parâmetros `tab`, `q`, `status`, `responsavel`, `tipo`, `prioridade`, `page` e paginação de 10 itens.
  - **Acceptance criteria:**
    - Aba padrão `abertas`; `concluidas` e `todas` conforme as regras de status.
    - Retorna 10 itens por página, ordenados por cadastro decrescente, com `total`, `page`, `lastPage`.
    - Retorna a contagem de cada aba e as opções de filtro (status e prioridades fixos; responsáveis e tipos existentes).
    - Parâmetros inválidos (aba/página desconhecida) caem para valores padrão sem erro 500.
  - **Feature tests:** `default_tab_is_open_demands`, `concluidas_tab_shows_only_concluida`, `todas_tab_includes_cancelada`, `pagination_returns_ten_per_page`, `results_are_newest_first`, `tab_counts_are_returned`, `invalid_params_fall_back_to_defaults`.
  - **Traces:** US-3.1, US-3.3; workflow 3; tables demands, statuses

- [ ] **Task:** Busca e filtros combináveis no endpoint da lista.
  - **Acceptance criteria:**
    - Busca sem diferenciar caixa/acentos em título, descrição, solicitante e responsável.
    - Filtros de status, responsável, tipo e prioridade combinam entre si, com a busca e com a aba.
    - Alterar qualquer filtro/busca reinicia na página 1 (a página só é respeitada quando enviada explicitamente).
    - O total de resultados correspondentes é retornado para o rótulo "N demandas".
    - Demandas excluídas nunca aparecem.
  - **Feature tests:** `search_matches_title_ignoring_accents_and_case`, `filters_combine_with_search_and_tab`, `filter_by_assignee_type_priority_status`, `result_count_matches_filtered_total`, `deleted_demands_excluded_from_list`.
  - **Traces:** US-3.2; tables demands, assignees, demand_types, priorities

### Phase 5.2: Tela da lista

- [ ] **Task:** Barra de abas "Em aberto / Concluídas / Todas" com contagens, busca e filtros (Status, Responsável, Tipo, Prioridade) e botão "Limpar filtros".
  - **Acceptance criteria:**
    - Abas refletem a aba ativa e exibem a contagem retornada pelo servidor.
    - Selects e busca disparam nova consulta preservando os demais parâmetros na URL (estado compartilhável).
    - "Limpar filtros" restaura busca e filtros; rótulo de resultado "N demandas" visível.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (abas, `.sel`, "Limpar filtros", `resultLabel`)
  - **Traces:** US-3.1, US-3.2

- [ ] **Task:** Tabela de demandas (Título, Tipo, Responsável, Prioridade, Status, Cadastro, Prazo, Ações) e versão compacta mobile.
  - **Acceptance criteria:**
    - Colunas e larguras conforme o protótipo (título ≈ 40%); responsável com avatar de iniciais e nome curto.
    - Prioridade ausente com indicação neutra; prazo ausente `—`; prazo vencido de demanda em aberto com cor de alerta.
    - Em telas pequenas a tabela vira lista compacta (título, status, tipo, responsável · cadastro).
    - Botões de ação (ver/editar/excluir) presentes e acessíveis por teclado.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (tabela e layout `hide-sm`)
  - **Traces:** US-3.3, US-5.4

- [ ] **Task:** Paginação e estados vazios da lista.
  - **Acceptance criteria:**
    - "Anterior" desabilitado na primeira página e "Próxima" na última; rótulo "página X de Y" e intervalo exibido.
    - Sem correspondências: "Nenhuma demanda encontrada" / "Nada corresponde à busca e aos filtros atuais." com "Limpar busca e filtros".
    - Sem nenhuma demanda cadastrada, é exibido o estado vazio da Phase 6 em vez da tabela.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (paginação e "Nenhuma demanda encontrada")
  - **Traces:** US-3.3, US-3.4

---

## Phase 6: Dashboard de indicadores

**Goal:** KPIs e distribuições por status, responsável e tipo no topo da tela. · **Depends on:** Phases 2, 3, 5 · **Covers:** Workflow 2; US-2.1, US-2.2, US-2.3, US-2.4

### Phase 6.1: Cálculo dos indicadores

- [ ] **Task:** Serviço `DashboardStats` com os cinco KPIs (Total, Pendentes, Em andamento, Aguardando terceiros, Concluídas) e rodapés.
  - **Acceptance criteria:**
    - Total conta todas as demandas não excluídas, independentemente de aba, busca ou filtros; Pendentes = status com `is_pending`.
    - Percentuais "% do total" calculados sem divisão por zero (total 0 → 0%).
    - Rodapé do Total traz nº de tipos e de responsáveis distintos, com singular/plural.
  - **Feature tests:** `kpis_count_all_non_deleted_demands`, `pending_counts_aberta_triagem_a_fazer`, `percentages_are_zero_when_empty`, `kpis_ignore_list_filters`, `footer_pluralizes_types_and_assignees`.
  - **Traces:** US-2.1; workflow 2; tables demands, statuses

- [ ] **Task:** Agregações por status, por responsável e por tipo.
  - **Acceptance criteria:**
    - Por status: apenas status com registros, ordem decrescente por quantidade, mais lista de status sem registros e total.
    - Por responsável: nome, iniciais, contagem e resumo por status; responsável nulo agrupado como `—`; total de responsáveis distintos.
    - Por tipo: tipo + contagem e total de tipos; soma de cada bloco igual ao Total dos KPIs.
  - **Feature tests:** `status_breakdown_orders_by_count_and_lists_zero_statuses`, `assignee_breakdown_groups_null_as_dash`, `type_breakdown_sums_to_total`, `stats_exclude_soft_deleted`.
  - **Traces:** US-2.2, US-2.3; tables statuses, assignees, demand_types

- [ ] **Task:** Entregar `stats` e `lastImport` nas props da página de Demandas.
  - **Acceptance criteria:**
    - `lastImport` vem do último `import_batches` (ou `null`).
    - Estatísticas são recalculadas a cada requisição (refletem criação/edição/exclusão imediatamente).
    - Consulta de estatísticas usa agregação no banco (sem carregar todas as demandas em memória).
  - **Feature tests:** `props_include_stats_and_last_import`, `stats_update_after_status_change`.
  - **Traces:** US-2.1, US-6.5; table import_batches

### Phase 6.2: Componentes do dashboard

- [ ] **Task:** Cartões de KPI (valor, barra proporcional, rodapé, cor por KPI).
  - **Acceptance criteria:**
    - Cinco cartões na ordem do protótipo com cores de fundo/destaque corretas e barra com largura proporcional (0% quando vazio).
    - Layout responsivo (grid que reduz colunas em telas menores).
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (`kpis`)
  - **Traces:** US-2.1

- [ ] **Task:** Blocos "Por status", "Por responsável" e "Por tipo".
  - **Acceptance criteria:**
    - "Por status": barras coloridas com nome, quantidade e %, total no cabeçalho e linha "Sem registros: …".
    - "Por responsável": avatar de iniciais, nome, subtítulo com resumo por status e contador.
    - "Por tipo": lista com contagem e contador de tipos; consistentes com os KPIs.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (cartões "Por status", "Por responsável", "Por tipo")
  - **Traces:** US-2.2, US-2.3

- [ ] **Task:** Estado vazio do painel e cabeçalho de página ("Demandas" + ações).
  - **Acceptance criteria:**
    - Sem demandas: "Nenhuma demanda cadastrada ainda" com botões "Importar do Jira" (abre importação) e "Cadastrar manualmente" (abre formulário).
    - Cabeçalho exibe título, subtítulo e botões "Importar do Jira" e "Nova demanda".
    - Rótulo do cabeçalho "Nenhuma importação ainda" enquanto não houver lotes.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (cabeçalho da página e estado vazio)
  - **Traces:** US-2.4

---

## Phase 7: Cadastro, edição, visualização e exclusão de demandas

**Goal:** Ciclo completo de uma demanda manual, com indicadores consistentes. · **Depends on:** Phases 2, 3, 5, 6 · **Covers:** Workflows 4 e 5; US-4.1, US-4.2, US-5.1, US-5.2, US-5.3, US-5.4

### Phase 7.1: Backend

- [ ] **Task:** `StoreDemandRequest`/`UpdateDemandRequest` e endpoint de criação.
  - **Acceptance criteria:**
    - Obrigatórios: título (aparado, não só espaços), tipo, responsável e status; mensagens "Informe um título para a demanda." e "Informe o responsável."
    - Prioridade, solicitante, descrição e prazo opcionais; prazo deve ser data válida.
    - Tipo deve existir em `demand_types`; status e prioridade devem existir; responsável resolvido via `Assignee::findOrCreateByName`.
    - `created_at` = hoje, `created_by` = usuário autenticado; status padrão "Aberta" quando não informado pela UI.
  - **Feature tests:** `create_demand_with_required_fields`, `title_is_required_and_trimmed`, `whitespace_only_title_is_invalid`, `assignee_is_required`, `invalid_due_date_is_rejected`, `unknown_type_status_priority_rejected`, `created_by_and_created_at_are_set`.
  - **Traces:** US-4.1; workflow 4; tables demands, assignees

- [ ] **Task:** Endpoint de edição.
  - **Acceptance criteria:**
    - Aplica as mesmas validações; persiste alterações e reflete em lista/KPIs.
    - `created_at`, `import_batch_id`, `source_line` e `jira_status` não são alterados pela edição.
    - Editar para Concluída move a demanda para a aba Concluídas.
    - Editar demanda excluída retorna 404.
  - **Feature tests:** `update_changes_fields_and_dashboard`, `update_preserves_created_at_and_origin`, `moving_to_concluida_appears_in_concluidas_tab`, `update_deleted_demand_returns_404`.
  - **Traces:** US-5.2; workflow 5

- [ ] **Task:** Endpoint de exclusão lógica e de detalhe.
  - **Acceptance criteria:**
    - `DELETE` marca `deleted_at` sem remover a linha; demanda some da lista, filtros e indicadores.
    - Demanda excluída não conta como "já cadastrada" na importação.
    - Detalhe retorna todos os campos (tipo, responsável, solicitante, prazo, cadastro, origem, status no Jira, descrição).
  - **Feature tests:** `delete_is_soft_and_hidden_everywhere`, `deleted_demand_does_not_block_import_duplicate`, `show_returns_all_fields_including_origin`.
  - **Traces:** US-5.3, US-5.1; workflow 5

- [ ] **Task:** Regra de retorno pós-cadastro (aba e página de destino).
  - **Acceptance criteria:**
    - Após criar: página 1, busca/filtros limpos; aba = Concluídas se status Concluída, Todas se Cancelada, senão Em aberto.
    - A resposta de criação inclui a aba de destino e dados para o toast.
  - **Feature tests:** `redirect_tab_after_create_depends_on_status`, `redirect_resets_page_and_filters`.
  - **Traces:** US-4.2; workflow 4

### Phase 7.2: Interface

- [ ] **Task:** Modal de cadastro/edição da demanda.
  - **Acceptance criteria:**
    - Campos: Título*, Descrição, Tipo*, Solicitante, Responsável* (com sugestão dos existentes), Status* (padrão Aberta), Prioridade (botões), Prazo; legenda "* obrigatório".
    - Erros de validação (cliente e servidor) por campo; "Cancelar" fecha sem gravar; botão de salvar com estado de envio.
    - No modo edição, o formulário vem preenchido e o título do modal muda.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (modal `formTitle`/formulário)
  - **Traces:** US-4.1, US-5.2

- [ ] **Task:** Modal de detalhes da demanda.
  - **Acceptance criteria:**
    - Mostra status, prioridade, título, campos (Tipo, Responsável, Solicitante, Prazo, Cadastro, Origem, Status no Jira) e descrição; campos vazios omitidos ou `—`.
    - Ações "Fechar" e "Editar" (abre o formulário preenchido).
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (modal `vw`)
  - **Traces:** US-5.1

- [ ] **Task:** Confirmação de exclusão e toasts de sucesso.
  - **Acceptance criteria:**
    - Exclusão exige confirmação explícita em modal (texto com o título da demanda; botões "Cancelar"/"Excluir").
    - Toasts de sucesso após criar, editar e excluir; lista e dashboard atualizados sem recarregar a página manualmente.
    - Prazo vencido destacado na coluna Prazo para demandas em aberto.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (toast, modal); confirmação sem design — ver Open Questions
  - **Traces:** US-5.3, US-4.2, US-5.4

---

## Phase 8: Importação do Jira — backend

**Goal:** Leitura do CSV, prévia com verificações e gravação atômica das demandas. · **Depends on:** Phases 2 e 4 · **Covers:** Workflow 6; US-6.1, US-6.2, US-6.3, US-6.4

### Phase 8.1: Leitura e mapeamento

- [ ] **Task:** `JiraCsvParser`: detecção de separador, BOM, cabeçalho, aspas e linhas vazias.
  - **Acceptance criteria:**
    - Separador `;` ou `,` detectado pela primeira linha; BOM UTF-8 removido; campos entre aspas com separador, aspas duplicadas e quebras de linha lidos corretamente.
    - Cabeçalho localizado nas 10 primeiras linhas pela coluna "Resumo" (sem diferenciar caixa); sem essa coluna → erro de arquivo inválido.
    - Colunas lidas: Tipo de item, Resumo, Responsável, Status (ausentes não quebram; ficam vazias).
    - Linhas sem Resumo ignoradas; número da linha de origem preservado (linha real do arquivo).
  - **Feature tests:** `parses_semicolon_and_comma_files`, `strips_bom`, `finds_header_within_first_ten_lines`, `rejects_file_without_resumo_column`, `handles_quoted_fields_with_newlines`, `skips_rows_without_resumo`, `keeps_original_line_numbers`.
  - **Traces:** US-6.1; workflow 6

- [ ] **Task:** `JiraStatusMapper` e normalização de tipo/responsável vazios.
  - **Acceptance criteria:**
    - Concluído→Concluída, Aguardando Terceiros→Aguardando terceiros, Em andamento→Em andamento, A fazer→A fazer, Cancelado→Cancelada, Aberto→Aberta, sem diferenciar caixa/acentos.
    - Status desconhecido é marcado como "não reconhecido" e usa `Aberta` por padrão na prévia.
    - Tipo vazio → tipo `—`; responsável vazio → `—`/nulo; valor original do Jira preservado em `jira_status`.
  - **Feature tests:** `maps_all_known_jira_statuses_ignoring_case_and_accents`, `flags_unknown_status`, `blank_type_and_assignee_become_dash`.
  - **Traces:** US-6.2, US-6.4; workflow 6

- [ ] **Task:** Endpoint de prévia `POST /importacoes/previa`: validação do arquivo e armazenamento temporário.
  - **Acceptance criteria:**
    - Aceita apenas `.csv`/`.txt` até `IMPORT_MAX_KB`; arquivo vazio, não-CSV ou grande demais retorna erro claro sem avançar.
    - Nada é gravado em `demands`/`import_batches` na prévia; o arquivo vai para armazenamento temporário com token e expira após o TTL configurado.
    - Retorna token, nome/tamanho, linhas, resumo por status, nº de status não reconhecidos e mapeamento de colunas.
  - **Feature tests:** `preview_does_not_persist_demands`, `preview_rejects_non_csv_empty_or_oversized`, `preview_requires_authentication`, `preview_returns_token_and_summary`.
  - **Traces:** US-6.1, US-6.2; workflow 6

### Phase 8.2: Duplicidade e gravação

- [ ] **Task:** Classificação de linhas: `nova`, `duplicada no arquivo` (com linha original) e `já cadastrada`.
  - **Acceptance criteria:**
    - Chave = tipo + título + status normalizados; "já cadastrada" compara com demandas **não excluídas** existentes.
    - A primeira ocorrência no arquivo é `nova`; as seguintes são `duplicada` apontando `dupOf`.
    - Linhas "já cadastrada" não podem ser incluídas.
  - **Feature tests:** `flags_existing_demands`, `flags_in_file_duplicates_with_origin_line`, `soft_deleted_demands_are_not_existing`, `existing_rows_can_never_be_included`.
  - **Traces:** US-6.3; tables demands; workflow 6

- [ ] **Task:** Regras de seleção de linhas (modo de duplicadas + sobreposição manual) e contagem final.
  - **Acceptance criteria:**
    - Modo `first` (padrão) inclui só novas; modo `all` inclui também duplicadas no arquivo.
    - Marcações manuais prevalecem sobre o modo, exceto linhas "já cadastrada".
    - A contagem a importar é retornada e o commit com contagem zero é recusado (422).
  - **Feature tests:** `first_mode_imports_only_first_occurrence`, `all_mode_imports_duplicates`, `manual_override_beats_mode`, `override_cannot_include_existing`, `zero_selected_is_rejected`.
  - **Traces:** US-6.3; workflow 6

- [ ] **Task:** Endpoint de confirmação `POST /importacoes` com gravação atômica.
  - **Acceptance criteria:**
    - Tudo ocorre numa transação: cria `import_batches` (arquivo, tamanho, total/importadas/ignoradas, modo) e as demandas em lote; falha → nada é gravado e o usuário recebe erro claro.
    - Cada demanda: `created_at` hoje, `created_by` usuário, origem (lote + `source_line`), `jira_status`; prioridade, prazo, solicitante e descrição em branco; tipo e responsável resolvidos/criados sob demanda.
    - Token é consumido: segunda chamada com o mesmo token não duplica (409/422).
    - Retorna `imported`, `skipped` e dados do lote para o toast.
  - **Feature tests:** `commit_creates_batch_and_demands_atomically`, `commit_rolls_back_on_failure`, `commit_sets_origin_and_jira_status`, `commit_creates_missing_types_and_assignees`, `repeated_commit_does_not_duplicate`, `commit_with_expired_token_fails`, `commit_requires_authentication`.
  - **Traces:** US-6.4, US-6.5; tables import_batches, demands, demand_types, assignees; workflow 6

- [ ] **Task:** Limpeza de arquivos temporários e fixture de teste.
  - **Acceptance criteria:**
    - Arquivo temporário é removido após o commit e por comando agendado quando expirado.
    - Fixture CSV de exemplo (a partir dos dados `SAMPLE` do protótipo, incluindo duplicadas, status desconhecido e linhas sem Resumo) usada pelos testes.
  - **Feature tests:** `temp_file_deleted_after_commit`, `prune_command_removes_expired_files`.
  - **Traces:** US-6.1, US-6.4; table import_batches

---

## Phase 9: Importação do Jira — interface e resultado

**Goal:** Modal de importação em três etapas e feedback final. · **Depends on:** Phases 3, 6, 7, 8 · **Covers:** Workflow 6; US-6.1 a US-6.5

### Phase 9.1: Modal em etapas

- [ ] **Task:** Etapa 1 — seleção do arquivo.
  - **Acceptance criteria:**
    - Modal "Importar do Jira" com descrição "Nada é salvo até você confirmar", seletor de arquivo e texto "Colunas lidas: Tipo de item, Resumo, Responsável e Status".
    - Erros de validação do servidor (formato, vazio, tamanho, sem coluna Resumo) exibidos no modal sem avançar.
    - Estado de carregamento durante o envio.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (modal de importação, etapa 1)
  - **Traces:** US-6.1

- [ ] **Task:** Etapa 2 — resumo, mapeamento e aviso de campos em branco.
  - **Acceptance criteria:**
    - Cards-resumo por status e métricas do arquivo; tabela de mapeamento (Tipo de item→Tipo, Resumo→Título, Responsável→Responsável, Status→Status) e rótulo de status não reconhecidos.
    - Aviso: "Descrição, Solicitante, Prioridade e Prazo não existem no arquivo e ficam em branco. A linha de origem fica guardada em cada demanda."
    - "Voltar" retorna à etapa 1 sem gravar.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (etapa 2: `m.label`, mapeamento)
  - **Traces:** US-6.2

- [ ] **Task:** Etapa 2 — tratamento de duplicadas e tabela de prévia.
  - **Acceptance criteria:**
    - Banner de duplicadas com as opções "Importar só a primeira ocorrência" (padrão) e "Importar todas, como estão no Jira".
    - Tabela Incluir/Linha/Título/Status/Verificação com checkbox por linha; "já cadastrada" desabilitada e desmarcada; texto "Desmarque linhas na prévia para não importá-las."
    - Botão de confirmar mostra a quantidade final a importar e fica desabilitado quando zero; prévia paginada ou rolável para ~1.500 linhas sem travar.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (etapa 2: `dupTitle`, tabela de prévia)
  - **Traces:** US-6.3, US-6.2

### Phase 9.2: Importação e resultado

- [ ] **Task:** Etapa 3 — progresso e confirmação.
  - **Acceptance criteria:**
    - Ao confirmar, exibe "Importando demandas…", a contagem a importar e "Não feche esta janela."; o modal fica bloqueado (sem ESC/overlay) até terminar.
    - Botão de confirmar não pode ser acionado duas vezes (sem envio duplicado).
    - Em erro do servidor, mostra mensagem clara, mantém a prévia e nada foi gravado.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (etapa de progresso `progLabel`)
  - **Traces:** US-6.4

- [ ] **Task:** Resultado: toast, retorno à lista e atualização do cabeçalho.
  - **Acceptance criteria:**
    - Modal fecha; lista vai para "Em aberto", página 1; dashboard atualizado.
    - Toast "N demandas importadas" com detalhe de linhas de fora (duplicadas/desmarcadas) ou "Todas as linhas do arquivo foram importadas."
    - Cabeçalho passa a mostrar "Última importação: <arquivo>".
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html` (toast e `syncLabel`)
  - **Traces:** US-6.5, US-2.4

- [ ] **Task:** Testes de ponta a ponta da importação com a fixture.
  - **Acceptance criteria:**
    - Fluxo completo (enviar → prévia → ajustar modo/linhas → confirmar) cobre: duplicada em modo `first` e `all`, linha já cadastrada, status desconhecido e linha sem Resumo.
    - Total importado + ignoradas = total de linhas válidas do arquivo.
  - **Feature tests:** `full_import_flow_with_fixture` → conta demandas, lote e KPIs após a importação; `reimporting_same_file_imports_nothing`.
  - **Traces:** US-6.1, US-6.2, US-6.3, US-6.4, US-6.5; workflow 6

---

## Phase 10: Endurecimento e release

**Goal:** Qualidade, performance e documentação para a primeira entrega. · **Depends on:** Phases 1–9 · **Covers:** requisitos transversais

### Phase 10.1: Qualidade e entrega

- [ ] **Task:** Testes E2E (Playwright) dos fluxos principais.
  - **Acceptance criteria:**
    - Cenários: registro → importação → filtros → cadastro → edição → exclusão.
    - Executam em CI com `--trace off` por padrão.
  - **Traces:** US-1.1, US-3.2, US-4.1, US-5.2, US-5.3, US-6.5

- [ ] **Task:** Revisão de performance e índices.
  - **Acceptance criteria:**
    - Lista e dashboard respondem em tempo adequado com ~10.000 demandas (sem N+1; verificado por teste que limita nº de queries).
    - Importação de ~1.500 linhas conclui em tempo aceitável dentro da transação.
  - **Feature tests:** `demands_index_runs_constant_number_of_queries`, `import_of_1500_rows_commits_successfully`.
  - **Traces:** US-3.3, US-2.1, US-6.4; table demands

- [ ] **Task:** Revisão de acessibilidade, responsividade e fidelidade ao design.
  - **Acceptance criteria:**
    - Contraste, foco visível, rótulos e navegação por teclado verificados nos modais e na tabela.
    - Comparação visual com o protótipo em desktop e mobile sem divergências relevantes.
  - **Design ref:** `.spec/init/design/painel-de-demandas/Main.dc.html`
  - **Traces:** design (Painel de Demandas); US-3.3

- [ ] **Task:** README e instruções de deploy.
  - **Acceptance criteria:**
    - README com setup local, variáveis de ambiente, migrations/seeders, testes, agendamento da limpeza de temporários e notas de deploy.
    - Banco de produção definido e documentado (ver Open Questions).
  - **Traces:** Tech Stack (project-description)

## Open Questions

- Telas de **login/registro** e **confirmação de exclusão** não têm design: construir com os tokens do protótipo (assumido) ou aguardar design?
- Responsável permanece como texto livre normalizado em `assignees` (assumido) ou vincula a `users`?
- Banco de produção (MySQL vs PostgreSQL) e hospedagem; limite de tamanho do CSV (padrão assumido: 5 MB).
- Recuperação de senha por e-mail fica fora do MVP (assumido).
