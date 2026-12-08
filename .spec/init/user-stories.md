# Painel de Demandas — User Stories

<!-- inputs: project-description.md@sha256:b2b7fd639e60 -->

## Overview

O Painel de Demandas é uma aplicação web interna para a equipe acompanhar o volume, o andamento e os responsáveis das demandas (chamados, tarefas, tickets, projetos). Permite importar o CSV exportado do Jira ou cadastrar demandas manualmente, acompanhar indicadores e filtrar/atualizar a lista. O acesso exige conta; o perfil é único (sem papéis) e o auto-cadastro é aberto.

**User Types:**
- **Visitante** - pessoa sem sessão ativa; só acessa as telas de registro e login.
- **Membro da equipe** - usuário autenticado; acesso total a demandas, dashboard e importação (perfil único).

---

## 1. Autenticação

### US-1.1: Criar conta (auto-cadastro)
**As a** Visitante
**I want to** criar uma conta informando nome, e-mail e senha
**So that** eu possa acessar o painel

**Acceptance Criteria:**
- [ ] A tela de registro pede nome, e-mail, senha e confirmação de senha
- [ ] E-mail deve ser válido e único; e-mail já usado retorna erro de validação sem criar conta
- [ ] Senha tem no mínimo 8 caracteres e deve coincidir com a confirmação
- [ ] A senha é armazenada somente em hash
- [ ] Após registrar, o usuário já fica autenticado e é levado à tela de Demandas

**Expected Result:** Uma conta é criada e o usuário entra no painel.

---

### US-1.2: Entrar e sair
**As a** Visitante
**I want to** entrar com e-mail e senha e poder sair
**So that** somente a equipe acesse os dados

**Acceptance Criteria:**
- [ ] Credenciais válidas iniciam a sessão e levam à tela de Demandas
- [ ] Credenciais inválidas mostram mensagem genérica de erro, sem revelar qual campo falhou
- [ ] Tentativas de login repetidas são limitadas (bloqueio temporário após 5 falhas seguidas)
- [ ] A ação de sair encerra a sessão e retorna ao login

**Expected Result:** O usuário autentica e encerra sessão com segurança.

---

### US-1.3: Proteção das rotas do painel
**As a** Membro da equipe
**I want to** que as telas e ações de demandas exijam sessão
**So that** dados internos não sejam expostos

**Acceptance Criteria:**
- [ ] Acessar qualquer rota de demandas, dashboard ou importação sem sessão redireciona ao login
- [ ] Requisições de API/ação sem sessão retornam 401/redirecionamento e não alteram dados
- [ ] Usuário autenticado que acessa login/registro é redirecionado ao painel

**Expected Result:** Nenhum dado é acessível sem autenticação.

---

## 2. Dashboard de indicadores

### US-2.1: KPIs de demandas
**As a** Membro da equipe
**I want to** ver cartões de indicadores no topo da tela
**So that** eu entenda o volume e o andamento de relance

**Acceptance Criteria:**
- [ ] Exibe cinco KPIs: Total de demandas, Pendentes (Aberta + Em triagem + A fazer), Em andamento, Aguardando terceiros e Concluídas
- [ ] O Total mostra, no rodapé, o número de tipos e de responsáveis distintos (singular/plural corretos)
- [ ] Os demais KPIs mostram valor, barra proporcional e "% do total"
- [ ] Com total 0, barras ficam em 0% e não há divisão por zero
- [ ] Demandas excluídas (soft delete) não entram nos cálculos
- [ ] Os valores refletem todas as demandas, independentemente de busca, filtros ou aba

**Expected Result:** Os KPIs mostram números corretos e atualizados.

---

### US-2.2: Distribuição por status
**As a** Membro da equipe
**I want to** ver a distribuição das demandas por status
**So that** eu identifique gargalos

**Acceptance Criteria:**
- [ ] Mostra barras apenas dos status com ao menos uma demanda, ordenadas por quantidade decrescente
- [ ] Cada barra exibe nome, quantidade, percentual do total e a cor do status
- [ ] Exibe o total no cabeçalho do bloco
- [ ] Lista "Sem registros" com os status que têm zero demandas

**Expected Result:** O bloco "Por status" representa fielmente a contagem por status.

---

### US-2.3: Distribuição por responsável e por tipo
**As a** Membro da equipe
**I want to** ver as demandas agrupadas por responsável e por tipo
**So that** eu equilibre a carga e entenda a natureza do trabalho

**Acceptance Criteria:**
- [ ] "Por responsável" lista cada responsável com avatar de iniciais, nome, subtítulo com resumo por status e contagem
- [ ] O cabeçalho mostra a quantidade de responsáveis distintos
- [ ] Demandas sem responsável (`—`) são agrupadas sob `—`
- [ ] "Por tipo" lista cada tipo com contagem e cabeçalho com a quantidade de tipos
- [ ] Os blocos ficam consistentes com os KPIs (mesmo total)

**Expected Result:** Carga por pessoa e por tipo visível no painel.

---

### US-2.4: Estado vazio
**As a** Membro da equipe
**I want to** ver uma orientação quando não há demandas
**So that** eu saiba como começar

**Acceptance Criteria:**
- [ ] Sem demandas, exibe "Nenhuma demanda cadastrada ainda" com os botões "Importar do Jira" e "Cadastrar manualmente"
- [ ] Cada botão abre o fluxo correspondente (importação ou formulário)
- [ ] O cabeçalho mostra "Nenhuma importação ainda" enquanto não houver importação

**Expected Result:** Um painel novo guia o usuário aos dois caminhos de entrada.

---

## 3. Lista de demandas

### US-3.1: Abas da lista
**As a** Membro da equipe
**I want to** alternar entre Em aberto, Concluídas e Todas
**So that** eu foque no que importa

**Acceptance Criteria:**
- [ ] A aba padrão é "Em aberto" (status diferente de Concluída e Cancelada)
- [ ] "Concluídas" mostra somente status Concluída; "Todas" mostra todas (inclui Cancelada)
- [ ] Cada aba exibe a contagem de demandas
- [ ] Trocar de aba volta à primeira página

**Expected Result:** A lista respeita a aba selecionada.

---

### US-3.2: Busca e filtros
**As a** Membro da equipe
**I want to** buscar e filtrar demandas
**So that** eu encontre rapidamente o que procuro

**Acceptance Criteria:**
- [ ] A busca textual considera título (e demais campos textuais visíveis) sem diferenciar maiúsculas/acentos
- [ ] Filtros de Status, Responsável, Tipo e Prioridade podem ser combinados entre si e com a busca e a aba
- [ ] As opções de filtro refletem os valores existentes (status e prioridades fixos; responsáveis e tipos dinâmicos)
- [ ] "Limpar filtros" restaura todos os filtros e o resultado anterior
- [ ] Alterar busca ou filtro volta à primeira página
- [ ] O rótulo de resultado mostra quantas demandas correspondem

**Expected Result:** A lista mostra apenas demandas que satisfazem busca, filtros e aba.

---

### US-3.3: Tabela e paginação
**As a** Membro da equipe
**I want to** ver as demandas em tabela paginada
**So that** a leitura seja clara mesmo com muitos registros

**Acceptance Criteria:**
- [ ] Colunas: Título, Tipo, Responsável (iniciais + nome curto), Prioridade, Status (badge colorido), Cadastro, Prazo e Ações
- [ ] Paginação de 10 itens por página com "Anterior", "Próxima" e "página X de Y"
- [ ] "Anterior" desabilitado na primeira página e "Próxima" na última
- [ ] Ordenação padrão: mais recentes primeiro (cadastro decrescente)
- [ ] Prioridade ausente exibe indicação neutra; prazo ausente exibe `—`
- [ ] Em telas pequenas a tabela vira lista compacta, conforme o design

**Expected Result:** A lista é legível, paginada e fiel ao design.

---

### US-3.4: Estado sem resultados
**As a** Membro da equipe
**I want to** ser avisado quando nada corresponde à busca
**So that** eu saiba como voltar

**Acceptance Criteria:**
- [ ] Sem correspondências, exibe "Nenhuma demanda encontrada" e "Nada corresponde à busca e aos filtros atuais."
- [ ] O botão "Limpar busca e filtros" restaura a busca, os filtros e a lista

**Expected Result:** O usuário nunca fica diante de uma tabela vazia sem saída.

---

## 4. Cadastro de demanda

### US-4.1: Cadastrar demanda manualmente
**As a** Membro da equipe
**I want to** cadastrar uma demanda por formulário
**So that** eu registre trabalho que não veio do Jira

**Acceptance Criteria:**
- [ ] "Nova demanda" abre modal com Título*, Descrição, Tipo*, Solicitante, Responsável*, Status*, Prioridade e Prazo
- [ ] Título, Tipo, Responsável e Status são obrigatórios, com mensagens "Informe um título para a demanda." e "Informe o responsável."
- [ ] Tipo oferece a base inicial mais os tipos já existentes; Status padrão é "Aberta"; Prioridade (Baixa, Média, Alta, Urgente) é opcional
- [ ] Título e espaços em branco são aparados; título só com espaços é inválido
- [ ] Prazo aceita apenas data válida (opcional)
- [ ] A data de cadastro é atribuída automaticamente com a data de hoje
- [ ] "Cancelar" fecha o modal sem gravar

**Expected Result:** A demanda é persistida com os dados informados.

---

### US-4.2: Retorno após salvar
**As a** Membro da equipe
**I want to** ver a nova demanda logo após salvar
**So that** eu confirme o cadastro

**Acceptance Criteria:**
- [ ] A lista volta à primeira página, com busca e filtros limpos
- [ ] A aba exibida é a do status: Concluída → Concluídas; Cancelada → Todas; demais → Em aberto
- [ ] A nova demanda aparece no topo e o dashboard é atualizado
- [ ] Um toast de sucesso é exibido

**Expected Result:** O usuário vê imediatamente o item criado e os indicadores atualizados.

---

## 5. Visualizar, editar e excluir demanda

### US-5.1: Visualizar detalhes
**As a** Membro da equipe
**I want to** abrir os detalhes de uma demanda
**So that** eu consulte todas as informações

**Acceptance Criteria:**
- [ ] O modal mostra status, prioridade, título, Tipo, Responsável, Solicitante, Prazo, Cadastro, Origem, Status no Jira e Descrição
- [ ] Campos vazios são omitidos ou exibidos como `—`
- [ ] "Fechar" fecha o modal; "Editar" abre o formulário preenchido

**Expected Result:** Todos os dados da demanda são consultáveis.

---

### US-5.2: Editar demanda
**As a** Membro da equipe
**I want to** editar uma demanda existente
**So that** eu mantenha status e responsáveis atualizados

**Acceptance Criteria:**
- [ ] O formulário vem preenchido e aplica as mesmas validações do cadastro
- [ ] Ao salvar, as alterações persistem e lista e dashboard refletem a mudança (ex.: mudar para Concluída move o item para a aba Concluídas)
- [ ] Data de cadastro, origem e status original do Jira não são alterados pela edição
- [ ] Toast de sucesso é exibido; "Cancelar" descarta as alterações

**Expected Result:** A demanda é atualizada com consistência nos indicadores.

---

### US-5.3: Excluir demanda
**As a** Membro da equipe
**I want to** excluir uma demanda
**So that** registros indevidos saiam do painel

**Acceptance Criteria:**
- [ ] A exclusão exige confirmação explícita
- [ ] A exclusão é lógica (soft delete): o registro permanece no banco com marca de exclusão
- [ ] Demandas excluídas somem da lista, dos filtros e dos indicadores
- [ ] Uma demanda excluída não bloqueia a importação de outra igual (não conta como "já cadastrada")
- [ ] Toast de confirmação é exibido

**Expected Result:** A demanda deixa de aparecer sem perda física do dado.

---

### US-5.4: Destaque de prazo vencido
**As a** Membro da equipe
**I want to** ver prazos vencidos destacados
**So that** eu priorize o que está atrasado

**Acceptance Criteria:**
- [ ] Demanda em aberto com prazo anterior a hoje exibe a data com a cor de alerta do design
- [ ] Demandas Concluídas ou Canceladas não recebem destaque
- [ ] Prazo igual ou posterior a hoje usa a cor padrão

**Expected Result:** Atrasos ficam visíveis na coluna Prazo.

---

## 6. Importação do Jira

### US-6.1: Selecionar e ler o CSV
**As a** Membro da equipe
**I want to** escolher o arquivo CSV exportado do Jira
**So that** eu importe várias demandas de uma vez

**Acceptance Criteria:**
- [ ] "Importar do Jira" abre o modal na etapa 1 com seletor de arquivo e a indicação das colunas lidas (Tipo de item, Resumo, Responsável, Status)
- [ ] O separador (`;` ou `,`) é detectado automaticamente e o BOM é ignorado
- [ ] O cabeçalho é localizado nas 10 primeiras linhas pela coluna "Resumo" (sem diferenciar maiúsculas)
- [ ] Arquivo sem coluna "Resumo", vazio ou que não seja CSV é rejeitado com mensagem clara, sem avançar
- [ ] Linhas sem Resumo são ignoradas; campos entre aspas com separador/quebra de linha são lidos corretamente
- [ ] O tamanho máximo de arquivo aceito é definido e validado (limite a configurar)

**Expected Result:** O arquivo válido é lido e leva à etapa de prévia.

---

### US-6.2: Mapeamento e prévia
**As a** Membro da equipe
**I want to** conferir o mapeamento e a prévia antes de gravar
**So that** nada errado entre no sistema

**Acceptance Criteria:**
- [ ] Exibe cards-resumo por status e a tabela de mapeamento: Tipo de item→Tipo, Resumo→Título, Responsável→Responsável, Status→Status
- [ ] Informa que Descrição, Solicitante, Prioridade e Prazo ficam em branco e que a linha de origem é guardada
- [ ] Status do Jira são convertidos: Concluído→Concluída, Aguardando Terceiros→Aguardando terceiros, Em andamento→Em andamento, A fazer→A fazer, Cancelado→Cancelada, Aberto→Aberta (sem diferenciar maiúsculas/acentos)
- [ ] Status não reconhecido é sinalizado na linha da prévia e o resumo informa quantos há
- [ ] A prévia lista Incluir, Linha, Título, Status e Verificação por linha
- [ ] "Voltar" retorna à etapa 1; nada é salvo nesta etapa

**Expected Result:** O usuário revisa o que será importado, sem efeitos colaterais.

---

### US-6.3: Tratamento de duplicados
**As a** Membro da equipe
**I want to** controlar como duplicadas são tratadas
**So that** eu evite registros repetidos

**Acceptance Criteria:**
- [ ] Duplicidade = mesmo tipo + título + status (normalizados por espaços)
- [ ] Linhas que correspondem a demandas já cadastradas são marcadas "já cadastrada", desmarcadas e não podem ser incluídas
- [ ] Duplicatas dentro do arquivo são marcadas apontando a linha original
- [ ] Padrão "Importar só a primeira ocorrência"; opção "Importar todas, como estão no Jira" inclui as repetidas
- [ ] O usuário pode marcar/desmarcar linhas individuais, exceto "já cadastrada"; a escolha manual prevalece sobre o modo
- [ ] O botão de confirmar mostra a quantidade final a importar e fica desabilitado quando é zero

**Expected Result:** Somente linhas desejadas e não duplicadas são importadas.

---

### US-6.4: Confirmar e importar
**As a** Membro da equipe
**I want to** confirmar e acompanhar a importação
**So that** eu saiba que o processo terminou

**Acceptance Criteria:**
- [ ] Ao confirmar, mostra "Importando demandas…" com contagem de progresso e "Não feche esta janela."
- [ ] A importação grava em lote no servidor e é atômica: em falha nenhuma linha parcial permanece e o usuário vê erro claro
- [ ] Cada demanda importada guarda origem ("arquivo · linha N"), status original do Jira e data de cadastro de hoje; tipo vazio vira `—` e responsável vazio vira `—`
- [ ] Prioridade, prazo, solicitante e descrição ficam em branco
- [ ] Cliques repetidos em confirmar não duplicam a importação

**Expected Result:** As linhas escolhidas são gravadas de forma consistente.

---

### US-6.5: Resultado da importação
**As a** Membro da equipe
**I want to** ver o resultado da importação
**So that** eu saiba o que entrou e o que ficou de fora

**Acceptance Criteria:**
- [ ] O modal fecha e a lista vai para "Em aberto", página 1
- [ ] Toast de sucesso mostra "N demandas importadas" e quantas linhas ficaram de fora (duplicadas ou desmarcadas) ou que todas foram importadas
- [ ] O cabeçalho passa a mostrar "Última importação: <nome do arquivo>"
- [ ] Dashboard e lista refletem as novas demandas

**Expected Result:** O usuário confirma o resultado e vê os dados atualizados.

---

## Open Questions

- Responsável é texto livre ou vinculado a usuários do sistema? Assumido: texto livre.
- Limite máximo de tamanho do CSV e banco/hospedagem de produção a definir.
- Recuperação de senha (e-mail) está fora do MVP; confirmar.

## Appendix: User Story Status

| ID | Story | Priority | Status |
|----|-------|----------|--------|
| US-1.1 | Criar conta (auto-cadastro) | High | Pending |
| US-1.2 | Entrar e sair | High | Pending |
| US-1.3 | Proteção das rotas do painel | High | Pending |
| US-4.1 | Cadastrar demanda manualmente | High | Pending |
| US-4.2 | Retorno após salvar | High | Pending |
| US-3.1 | Abas da lista | High | Pending |
| US-3.3 | Tabela e paginação | High | Pending |
| US-6.1 | Selecionar e ler o CSV | High | Pending |
| US-6.2 | Mapeamento e prévia | High | Pending |
| US-6.3 | Tratamento de duplicados | High | Pending |
| US-6.4 | Confirmar e importar | High | Pending |
| US-6.5 | Resultado da importação | High | Pending |
| US-2.1 | KPIs de demandas | High | Pending |
| US-5.1 | Visualizar detalhes | Medium | Pending |
| US-5.2 | Editar demanda | High | Pending |
| US-5.3 | Excluir demanda | Medium | Pending |
| US-3.2 | Busca e filtros | High | Pending |
| US-2.2 | Distribuição por status | Medium | Pending |
| US-2.3 | Distribuição por responsável e por tipo | Medium | Pending |
| US-2.4 | Estado vazio | Medium | Pending |
| US-3.4 | Estado sem resultados | Medium | Pending |
| US-5.4 | Destaque de prazo vencido | Low | Pending |
