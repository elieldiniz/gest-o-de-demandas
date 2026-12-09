<?php

use App\Models\Demand;
use App\Models\DemandType;
use App\Models\ImportBatch;
use App\Models\Status;
use App\Models\User;
use App\Services\Import\ImportService;
use App\Services\Import\InvalidJiraFile;
use App\Services\Import\JiraCsvParser;
use App\Services\Import\JiraStatusMapper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed();
    Storage::fake('local');
    $this->actingAs(User::factory()->create());
});

function sample(): UploadedFile
{
    return new UploadedFile(base_path('tests/Fixtures/jira-sample.csv'), 'jira.csv', 'text/csv', null, true);
}

function csvFile(string $content, string $name = 'a.csv'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

function previewIt(?UploadedFile $f = null): array
{
    return test()->post('/importacoes/previa', ['file' => $f ?? sample()], ['Accept' => 'application/json'])->assertOk()->json();
}

// ---- Parser -------------------------------------------------------------

it('parses_semicolon_and_comma_files', function () {
    $p = new JiraCsvParser;
    expect($p->parse("Resumo;Status\nA;Aberto\n")['rows'][0]['title'])->toBe('A')
        ->and($p->parse("Resumo,Status\nB,Aberto\n")['rows'][0]['title'])->toBe('B');
});

it('strips_bom', function () {
    expect((new JiraCsvParser)->parse("\xEF\xBB\xBFResumo;Status\nA;x\n")['rows'])->toHaveCount(1);
});

it('finds_header_within_first_ten_lines', function () {
    $csv = "linha solta\noutra\nResumo;Status\nA;x\n";
    expect((new JiraCsvParser)->parse($csv)['rows'][0]['line'])->toBe(4);
});

it('rejects_file_without_resumo_column', function () {
    (new JiraCsvParser)->parse("Titulo;Status\nA;x\n");
})->throws(InvalidJiraFile::class);

it('handles_quoted_fields_with_newlines', function () {
    $r = (new JiraCsvParser)->parse("Resumo;Status\n\"a;b \"\"c\"\"\nd\";x\nZ;y\n")['rows'];
    expect($r[0]['title'])->toBe('a;b "c" d')->and($r[1]['line'])->toBe(4);
});

it('skips_rows_without_resumo', function () {
    expect((new JiraCsvParser)->parse("Resumo;Status\n;x\nA;y\n")['rows'])->toHaveCount(1);
});

it('keeps_original_line_numbers', function () {
    $rows = (new JiraCsvParser)->parse(file_get_contents(base_path('tests/Fixtures/jira-sample.csv')))['rows'];
    expect(array_column($rows, 'line'))->toBe([2, 3, 4, 7, 8]);
});

// ---- Mapper -------------------------------------------------------------

it('maps_all_known_jira_statuses_ignoring_case_and_accents', function () {
    $m = new JiraStatusMapper;
    foreach (['concluído' => 'Concluída', 'AGUARDANDO terceiros' => 'Aguardando terceiros', 'Em Andamento' => 'Em andamento', 'a fazer' => 'A fazer', 'Cancelado' => 'Cancelada', 'aberto' => 'Aberta'] as $in => $out) {
        expect($m->map($in)['name'])->toBe($out)->and($m->map($in)['unknown'])->toBeFalse();
    }
});

it('flags_unknown_status', function () {
    $r = (new JiraStatusMapper)->map('Foo');
    expect($r['unknown'])->toBeTrue()->and($r['slug'])->toBe('aberta');
});

it('blank_type_and_assignee_become_dash', function () {
    expect(DemandType::findOrCreateByName('')->name)->toBe('—');
    $res = previewIt(csvFile("Tipo de item;Resumo;Responsável;Status\n;X;;Aberto\n"));
    expect($res['rows'][0]['type'])->toBe('');
});

// ---- Prévia -------------------------------------------------------------

it('preview_does_not_persist_demands', function () {
    previewIt();
    expect(Demand::count())->toBe(0)->and(ImportBatch::count())->toBe(0);
});

it('preview_returns_token_and_summary', function () {
    $r = previewIt();
    expect($r['token'])->toBeString()
        ->and($r['summary']['total'])->toBe(5)
        ->and($r['summary']['duplicate'])->toBe(1)
        ->and($r['summary']['unknownStatus'])->toBe(1)
        ->and($r['columns']['title'])->toBeTrue();
    Storage::disk('local')->assertExists('import-tmp/'.$r['token'].'.csv');
});

it('preview_rejects_non_csv_empty_or_oversized', function () {
    $h = ['Accept' => 'application/json'];
    $this->post('/importacoes/previa', ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], $h)->assertStatus(422);
    $this->post('/importacoes/previa', ['file' => UploadedFile::fake()->createWithContent('a.csv', '')], $h)->assertStatus(422);
    config(['demandas.import.max_kb' => 1]);
    $this->post('/importacoes/previa', ['file' => csvFile("Resumo\n".str_repeat('x', 3000))], $h)->assertStatus(422);
    $this->post('/importacoes/previa', ['file' => csvFile("Titulo\nA\n")], $h)->assertStatus(422);
});

it('preview_requires_authentication', function () {
    auth()->logout();
    $this->postJson('/importacoes/previa', ['file' => sample()])->assertUnauthorized();
});

// ---- Classificação ------------------------------------------------------

it('flags_in_file_duplicates_with_origin_line', function () {
    $rows = previewIt()['rows'];
    expect($rows[0]['flag'])->toBe('new')->and($rows[1]['flag'])->toBe('dup')->and($rows[1]['dupOf'])->toBe(2);
});

it('flags_existing_demands', function () {
    $tarefa = DemandType::findOrCreateByName('Tarefa');
    Demand::factory()->create(['title' => 'corrigir LOGIN', 'demand_type_id' => $tarefa->id, 'status_id' => Status::findBySlug('em-andamento')->id]);
    $rows = previewIt()['rows'];
    expect($rows[0]['flag'])->toBe('existing')->and($rows[1]['flag'])->toBe('existing');
});

it('soft_deleted_demands_are_not_existing', function () {
    $tarefa = DemandType::findOrCreateByName('Tarefa');
    Demand::factory()->create(['title' => 'Corrigir login', 'demand_type_id' => $tarefa->id, 'status_id' => Status::findBySlug('em-andamento')->id])->delete();
    expect(previewIt()['rows'][0]['flag'])->toBe('new');
});

// ---- Seleção ------------------------------------------------------------

it('first_mode_imports_only_first_occurrence', function () {
    $t = previewIt()['token'];
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'first'])->assertCreated()->assertJson(['imported' => 4, 'skipped' => 1]);
});

it('all_mode_imports_duplicates', function () {
    $t = previewIt()['token'];
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'all'])->assertCreated()->assertJson(['imported' => 5, 'skipped' => 0]);
});

it('manual_override_beats_mode', function () {
    $t = previewIt()['token'];
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'first', 'overrides' => ['2' => false, '3' => true]])
        ->assertJson(['imported' => 4]);
    expect(Demand::where('title', 'Corrigir login')->count())->toBe(1);
});

it('override_cannot_include_existing', function () {
    $tarefa = DemandType::findOrCreateByName('Tarefa');
    Demand::factory()->create(['title' => 'Corrigir login', 'demand_type_id' => $tarefa->id, 'status_id' => Status::findBySlug('em-andamento')->id]);
    $t = previewIt()['token'];
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'all', 'overrides' => ['2' => true]])->assertJson(['imported' => 3]);
});

it('zero_selected_is_rejected', function () {
    $t = previewIt(csvFile("Resumo;Status\nA;Aberto\n"))['token'];
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'first', 'overrides' => ['2' => false]])->assertStatus(422);
    expect(ImportBatch::count())->toBe(0);
});

// ---- Commit -------------------------------------------------------------

it('commit_creates_batch_and_demands_atomically', function () {
    $t = previewIt()['token'];
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'first'])->assertCreated();
    $b = ImportBatch::first();
    expect($b->total_rows)->toBe(5)->and($b->imported_rows)->toBe(4)->and($b->skipped_rows)->toBe(1)->and(Demand::count())->toBe(4);
});

it('commit_rolls_back_on_failure', function () {
    $t = previewIt()['token'];
    \App\Models\Assignee::creating(function ($a) {
        if ($a->name === 'Bruno Souza') {
            throw new RuntimeException('boom');
        }
    });

    expect(fn () => app(ImportService::class)->commit($t, 'first', [], auth()->user()))->toThrow(RuntimeException::class);
    expect(ImportBatch::count())->toBe(0)->and(Demand::count())->toBe(0);
});

it('commit_sets_origin_and_jira_status', function () {
    $t = previewIt()['token'];
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'first']);
    $d = Demand::where('title', 'Revisar contrato')->first();
    expect($d->source_line)->toBe(7)->and($d->jira_status)->toBe('Status Estranho')->and($d->status->slug)->toBe('aberta')
        ->and($d->import_batch_id)->toBe(ImportBatch::first()->id)->and($d->created_by)->toBe(auth()->id())
        ->and($d->priority_id)->toBeNull()->and($d->due_date)->toBeNull();
});

it('commit_creates_missing_types_and_assignees', function () {
    $t = previewIt()['token'];
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'first']);
    expect(DemandType::where('name', 'Chamado')->exists())->toBeTrue()
        ->and(Demand::where('title', 'Atualizar planilha')->first()->type->name)->toBe('—')
        ->and(Demand::where('title', 'Revisar contrato')->first()->assignee_id)->toBeNull();
});

it('repeated_commit_does_not_duplicate', function () {
    $t = previewIt()['token'];
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'first'])->assertCreated();
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'first'])->assertStatus(422);
    expect(Demand::count())->toBe(4);
});

it('commit_with_expired_token_fails', function () {
    $t = previewIt()['token'];
    $this->travel(2)->hours();
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'first'])->assertStatus(422);
});

it('commit_requires_authentication', function () {
    auth()->logout();
    $this->postJson('/importacoes', ['token' => 'x', 'duplicate_mode' => 'first'])->assertUnauthorized();
});

// ---- Limpeza / fluxo completo --------------------------------------------

it('temp_file_deleted_after_commit', function () {
    $t = previewIt()['token'];
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'first']);
    Storage::disk('local')->assertMissing("import-tmp/$t.csv");
});

it('prune_command_removes_expired_files', function () {
    $t = previewIt()['token'];
    $this->travel(2)->hours();
    $this->artisan('imports:prune')->assertSuccessful();
    Storage::disk('local')->assertMissing("import-tmp/$t.csv");
});

it('full_import_flow_with_fixture', function () {
    $t = previewIt()['token'];
    $this->postJson('/importacoes', ['token' => $t, 'duplicate_mode' => 'first'])->assertCreated();
    $this->get('/demandas')->assertInertia(fn ($p) => $p->where('stats.total', 4)->where('lastImport', 'jira.csv'));

    $again = previewIt();
    expect($again['summary']['existing'])->toBe(5);
    $this->postJson('/importacoes', ['token' => $again['token'], 'duplicate_mode' => 'first'])->assertStatus(422);
});
