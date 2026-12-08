# Painel de Demandas — Project Description

## Overview

O **Painel de Demandas** é uma aplicação web interna para a **equipe acompanhar o volume, o andamento e os responsáveis de todas as demandas** (chamados, tarefas, tickets, projetos). Substitui o controle disperso em planilhas/exports do Jira por um painel único com **dashboard de indicadores**, **lista filtrável de demandas** e **cadastro/edição manual**.

O público é a **equipe interna autenticada** (login obrigatório). O ciclo central é: **importar o CSV exportado do Jira** (ou cadastrar manualmente) → **acompanhar KPIs e distribuição por status, responsável e tipo** → **filtrar, buscar e atualizar demandas**. A importação nunca grava nada antes da confirmação do usuário e nunca reimporta demandas já cadastradas.

**Escopo do MVP:** CRUD de demandas com busca, filtros, abas e paginação; dashboard (KPIs e gráficos por status/responsável/tipo); importação de CSV do Jira com mapeamento, prévia e tratamento de duplicados; persistência no servidor; autenticação. A interface deve ser **fiel ao protótipo** em `.spec/init/design/painel-de-demandas/` (referência visual, não código de produção; fonte Inter).

### Key Concepts

- **Demanda:** unidade de trabalho acompanhada. Campos: título (obrigatório), descrição, tipo (obrigatório), solicitante, responsável (obrigatório), status (obrigatório), prioridade (opcional), prazo (opcional, data), data de cadastro (automática), origem (ex.: `arquivo.csv · linha 12`, para demandas importadas) e status original do Jira.
- **Status:** `Aberta`, `Em triagem`, `A fazer`, `Em andamento`, `Aguardando terceiros`, `Em revisão`, `Concluída`, `Cancelada`. Cada status tem cor própria no design. Padrão no cadastro manual: `Aberta`.
- **Demanda em aberto:** qualquer status diferente de `Concluída` e `Cancelada`.
- **Pendente (KPI):** status `Aberta`, `Em triagem` ou `A fazer`.
- **Prioridade:** `Baixa`, `Média`, `Alta`, `Urgente` (opcional; vazia em demandas importadas).
- **Tipo:** classificação livre com base inicial: `Chamado`, `Tarefa`, `Tarefa | E-mail`, `Tarefa | Chat`, `Atividade de Projeto`, `Projeto`, `Subtarefa`, `Ticket CobranSaaS`, `Ticket Ibratan`; tipos novos vindos da importação passam a existir.
- **Responsável:** pessoa a quem a demanda está atribuída; exibido com iniciais (avatar) e usado em filtro e no gráfico "Por responsável". Valor vazio na importação é exibido como `—`.
- **Abas da lista:** `Em aberto` (padrão), `Concluídas`, `Todas`.
- **Importação Jira:** lê o CSV exportado do Jira (separador `;` ou `,` detectado automaticamente; BOM ignorado; cabeçalho localizado nas 10 primeiras linhas pela coluna `Resumo`). Mapeamento fixo: `Tipo de item → Tipo`, `Resumo → Título`, `Responsável → Responsável`, `Status → Status`. Descrição, solicitante, prioridade e prazo ficam em branco.
- **Mapeamento de status Jira:** `Concluído→Concluída`, `Aguardando Terceiros→Aguardando terceiros`, `Em andamento→Em andamento`, `A fazer→A fazer`, `Cancelado→Cancelada`, `Aberto→Aberta` (comparação sem diferenciar maiúsculas/acentos); status desconhecidos são sinalizados na prévia.
- **Duplicidade:** mesma combinação **tipo + título + status**. Demandas **já cadastradas nunca são reimportadas**; duplicatas dentro do próprio arquivo podem ser importadas só a primeira ocorrência (padrão) ou todas.
- **Linhas sem `Resumo`** no CSV são ignoradas.

## Tech Stack

Repositório vazio no momento da análise; stack definida com o desenvolvedor (versões a fixar no setup, usando as estáveis atuais).

| Layer | Technology |
|---|---|
| Backend | PHP / Laravel (versão estável atual) |
| Frontend | React com Inertia.js, Vite |
| Estilo | CSS fiel ao protótipo (tokens de cor, tipografia Inter, raios, sombras) |
| Banco de dados | Relacional (SQLite em dev; MySQL/PostgreSQL em produção — a confirmar) |
| Autenticação | Login por sessão do Laravel (starter kit React/Inertia) |
| Testes | Pest/PHPUnit (feature tests) |
| Design reference | `.spec/init/design/painel-de-demandas/Main.dc.html` |

## Core Workflows

### 1. Autenticação

1. Usuário acessa o sistema e é redirecionado ao login se não autenticado.
2. Entra com e-mail e senha; ao autenticar, vai para o painel de Demandas.
3. Todas as rotas do painel e da importação exigem sessão válida.

### 2. Dashboard de indicadores

Exibido no topo da tela **Demandas**, sempre calculado sobre todas as demandas:

1. **KPIs:** Total de demandas (com nº de tipos e responsáveis), Pendentes (Aberta + Em triagem + A fazer), Em andamento, Aguardando terceiros, Concluídas — cada um com valor, barra proporcional e `% do total`.
2. **Por status:** barras ordenadas por quantidade (apenas status com registros), com total e lista "Sem registros" dos status zerados.
3. **Por responsável:** avatar com iniciais, nome e subtítulo com resumo por status; contador de responsáveis.
4. **Por tipo:** distribuição por tipo com contagem.
5. **Estado vazio:** sem demandas, mostra "Nenhuma demanda cadastrada ainda" com ações *Importar do Jira* e *Cadastrar manualmente*.

### 3. Lista de demandas (busca, filtros, abas e paginação)

1. Abas `Em aberto` / `Concluídas` / `Todas` com contagem.
2. Busca textual e filtros combináveis: Status, Responsável, Tipo, Prioridade; botão *Limpar filtros*.
3. Tabela: Título, Tipo, Responsável (iniciais), Prioridade, Status (badge colorido), Cadastro, Prazo, Ações (ver/editar/excluir).
4. Paginação de **10 itens por página** (Anterior/Próxima, "página X de Y", rótulo de intervalo).
5. Sem resultado: "Nenhuma demanda encontrada" com *Limpar busca e filtros*.
6. Layout responsivo (versão compacta em telas pequenas, como no design).

### 4. Cadastrar demanda

1. *Nova demanda* abre modal. Campos: Título*, Descrição, Tipo*, Solicitante, Responsável*, Status*, Prioridade (seleção por botões), Prazo (data).
2. Validação: título, tipo, responsável e status obrigatórios (mensagens "Informe um título para a demanda." / "Informe o responsável.").
3. Ao salvar: a demanda é criada com data de cadastro de hoje, a lista vai à 1ª página limpando busca/filtros, e a aba exibida é a do status (`Concluída`→Concluídas, `Cancelada`→Todas, demais→Em aberto); toast de sucesso.

### 5. Visualizar, editar e excluir demanda

1. Ver: modal de detalhes com status, prioridade, título, campos (Tipo, Responsável, Solicitante, Prazo, Cadastro, Origem, Status no Jira) e descrição; ações *Fechar* e *Editar*.
2. Editar: mesmo formulário do cadastro, pré-preenchido; salva com as mesmas validações e toast.
3. Excluir: com confirmação; remove a demanda e atualiza dashboard e lista.
4. Prazo vencido em demanda em aberto é destacado por cor na coluna Prazo (conforme design).

### 6. Importar do Jira (CSV)

1. *Importar do Jira* abre o modal em etapas. **Etapa 1:** escolher o CSV (colunas lidas: Tipo de item, Resumo, Responsável, Status). Arquivo sem coluna `Resumo` é rejeitado com mensagem clara.
2. **Etapa 2 — Prévia:** cards-resumo por status, tabela de mapeamento de colunas, aviso dos campos que ficam em branco, e tabela de prévia (Incluir, Linha, Título, Status, Verificação) com linhas marcáveis/desmarcáveis.
3. Verificação por linha: `nova`, `duplicada no arquivo` (modo: *importar só a primeira ocorrência* — padrão — ou *todas*), `já cadastrada` (nunca importada, não marcável), status desconhecido sinalizado.
4. *Voltar* retorna à etapa 1; **nada é salvo até confirmar**. O botão de confirmar mostra a quantidade a importar.
5. **Etapa 3 — Progresso:** "Importando demandas…" com contagem e aviso "Não feche esta janela."; importação em lote no servidor.
6. Ao concluir: cada demanda guarda origem (`arquivo · linha N`) e status original do Jira; cabeçalho passa a exibir "Última importação: <arquivo>"; lista vai para *Em aberto*, página 1; toast com total importado e quantas linhas ficaram de fora (duplicadas ou desmarcadas).
7. O arquivo de exemplo do protótipo ("Jira (1).csv", base inicial de 1.545 linhas) serve como massa de teste.

## Open Questions

- Perfis/permissões: todos os usuários autenticados têm o mesmo acesso, ou há papéis (admin/membro)? Assumido: acesso único até decisão.
- Responsável é texto livre (como no protótipo e no CSV do Jira) ou vincula a usuários do sistema? Assumido: texto livre/lista derivada das demandas.
- Excluir demanda: exclusão definitiva ou lógica (soft delete)?
- Banco de produção (MySQL vs PostgreSQL) e hospedagem.
- Existe cadastro de usuários pela própria equipe (registro) ou apenas criados por um administrador?
