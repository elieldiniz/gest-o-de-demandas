<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('todas as tabelas do schema existem com as colunas esperadas', function () {
    $esperado = [
        'statuses' => ['name', 'slug', 'color_bg', 'color_fg', 'color_dot', 'is_open', 'is_pending', 'sort_order', 'is_active'],
        'priorities' => ['name', 'slug', 'color_bg', 'color_fg', 'color_dot', 'sort_order', 'is_active'],
        'demand_types' => ['name', 'slug', 'is_active'],
        'assignees' => ['name'],
        'import_batches' => ['user_id', 'file_name', 'file_size_bytes', 'total_rows', 'imported_rows', 'skipped_rows', 'duplicate_mode'],
        'demands' => [
            'title', 'description', 'demand_type_id', 'status_id', 'priority_id', 'assignee_id', 'requester',
            'due_date', 'jira_status', 'import_batch_id', 'source_line', 'created_by', 'deleted_at',
        ],
    ];

    foreach ($esperado as $tabela => $colunas) {
        expect(Schema::hasTable($tabela))->toBeTrue("tabela {$tabela} ausente");
        expect(Schema::hasColumns($tabela, $colunas))->toBeTrue("colunas ausentes em {$tabela}");
    }
});

test('tabelas de apoio exigem nome e slug únicos', function (string $tabela) {
    $agora = now();
    $linha = ['name' => 'X', 'slug' => 'x', 'created_at' => $agora, 'updated_at' => $agora];
    DB::table($tabela)->insert($linha);

    expect(fn () => DB::table($tabela)->insert($linha))->toThrow(QueryException::class);
})->with(['statuses', 'priorities', 'demand_types']);

test('email de usuário e nome de responsável são únicos', function () {
    $agora = now();
    $user = ['name' => 'A', 'email' => 'a@x.com', 'password' => 'x', 'created_at' => $agora, 'updated_at' => $agora];
    DB::table('users')->insert($user);
    expect(fn () => DB::table('users')->insert($user))->toThrow(QueryException::class);

    DB::table('assignees')->insert(['name' => 'Ana', 'created_at' => $agora, 'updated_at' => $agora]);
    expect(fn () => DB::table('assignees')->insert(['name' => 'Ana', 'created_at' => $agora, 'updated_at' => $agora]))
        ->toThrow(QueryException::class);
});

test('demandas aceitam tipo, título e status duplicados', function () {
    $this->seed();
    $agora = now();
    $linha = [
        'title' => 'Mesma demanda',
        'demand_type_id' => DB::table('demand_types')->value('id'),
        'status_id' => DB::table('statuses')->value('id'),
        'created_at' => $agora,
        'updated_at' => $agora,
    ];

    DB::table('demands')->insert($linha);
    DB::table('demands')->insert($linha);

    expect(DB::table('demands')->where('title', 'Mesma demanda')->count())->toBe(2);
});
