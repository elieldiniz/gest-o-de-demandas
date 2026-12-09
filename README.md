# Gestão de Demandas

Painel interno para acompanhar demandas da equipe: dashboard de indicadores, lista filtrável e paginada,
cadastro/edição/exclusão (soft delete) e importação de CSV exportado do Jira com prévia e gravação atômica.

**Stack:** Laravel 12 · Inertia 2 + React 19 + TypeScript · Tailwind 4 · Vite · Pest · Vitest · SQLite/MySQL.

## Executando

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # cria status, prioridades e tipos padrão
npm run build                   # ou: npm run dev
php artisan serve
```

Acesse `/register` para criar a primeira conta (auto-cadastro aberto; perfil único).

## Configuração (`.env`)

| Variável | Padrão | Descrição |
| --- | --- | --- |
| `IMPORT_MAX_KB` | `5120` | Tamanho máximo do CSV de importação |
| `IMPORT_TMP_TTL_MINUTES` | `60` | Validade da prévia (arquivo temporário) |

O comando `imports:prune` (agendado de hora em hora; requer `php artisan schedule:work` ou cron) remove prévias vencidas.

## Testes

```bash
php artisan test      # Pest (feature/unit)
npm test              # Vitest (utilitários do front)
npm run types         # TypeScript
BASE_URL=http://localhost:8000 node e2e/smoke.mjs   # E2E (Playwright) com o app em execução
```

## Estrutura

- `app/Services/DashboardStats.php` — KPIs e agregações (feitas no banco).
- `app/Services/Import/` — `JiraCsvParser`, `JiraStatusMapper`, `ImportService` (prévia, classificação, commit).
- `app/Http/Controllers/{DemandController,ImportController}.php`.
- `resources/js/pages/demandas/index.tsx` e `resources/js/components/painel/*` — interface fiel ao protótipo em `.spec/init/design`.
- `.spec/init/` — descrição do projeto, user stories, schema e fases.

## Regras de negócio

- Duplicidade na importação: tipo + título + status normalizados (sem acento/caixa). "Já cadastrada" nunca é importada;
  duplicadas no arquivo seguem o modo escolhido (primeira ocorrência / todas) e podem ser ajustadas linha a linha.
- Exclusão é lógica (`deleted_at`); demandas excluídas somem de lista, indicadores e da checagem de duplicidade.
