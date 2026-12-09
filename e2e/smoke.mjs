// Fluxo E2E: cadastro → nova demanda → importação do CSV de exemplo.
// Uso: BASE_URL=http://localhost:8765 node e2e/smoke.mjs
import { createRequire } from 'node:module';
const { chromium } = createRequire(import.meta.url)('playwright');
import path from 'node:path';

const base = process.env.BASE_URL ?? 'http://localhost:8765';
const out = process.env.SHOT_DIR ?? '/tmp';
const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1360, height: 900 } });
const errors = [];
page.on('pageerror', (e) => errors.push(e.message));
page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));

await page.goto(`${base}/register`);
const email = `e2e${Date.now()}@example.com`;
await page.getByLabel(/nome/i).fill('Ana Lima');
await page.getByLabel(/e-?mail/i).fill(email);
await page.getByLabel(/^senha/i).fill('senha-segura-123');
await page.getByLabel(/confirm/i).fill('senha-segura-123');
await page.getByRole('button', { name: /cadastr|criar/i }).click();
await page.waitForURL('**/demandas');
await page.getByText('Nenhuma demanda cadastrada ainda').waitFor();

// Nova demanda
await page.getByRole('button', { name: 'Nova demanda' }).first().click();
await page.getByRole('button', { name: 'Salvar demanda' }).click();
await page.getByText('Informe um título para a demanda.').waitFor();
await page.getByLabel('Título *').fill('Corrigir relatório mensal');
await page.getByLabel('Tipo *').selectOption({ index: 1 });
await page.getByLabel('Responsável *').fill('Ana Lima');
await page.getByRole('button', { name: 'Salvar demanda' }).click();
await page.getByText('Demanda cadastrada').waitFor();
await page.getByRole('button', { name: 'Corrigir relatório mensal' }).waitFor();

// Importação
await page.getByRole('button', { name: 'Importar do Jira' }).first().click();
await page.locator('input[type=file]').setInputFiles('tests/Fixtures/jira-sample.csv');
await page.getByText('Mapeamento de colunas').waitFor();
await page.screenshot({ path: `${out}/import-step2.png` });
await page.getByRole('button', { name: /Importar 4 demandas/ }).click();
await page.getByText('4 demandas importadas').waitFor();
await page.getByText(/Última importação: jira-sample.csv/).waitFor();
await page.screenshot({ path: `${out}/dashboard.png`, fullPage: true });

// Excluir
await page.getByRole('button', { name: 'Excluir' }).first().click();
await page.getByRole('button', { name: 'Excluir', exact: true }).last().click();
await page.getByText('Demanda excluída').waitFor();

await browser.close();
if (errors.length) { console.error('Erros de console:', errors); process.exit(1); }
console.log('E2E OK');
