<?php

namespace App\Services\Import;

use App\Models\Status;
use App\Support\Text;

/** Converte o status do Jira para um status do painel (por slug). */
class JiraStatusMapper
{
    public const DEFAULT_SLUG = 'aberta';

    /** Nome do Jira (sem acento/caixa) → slug do painel. */
    private const MAP = [
        'concluido' => 'concluida',
        'aguardando terceiros' => 'aguardando-terceiros',
        'em andamento' => 'em-andamento',
        'a fazer' => 'a-fazer',
        'cancelado' => 'cancelada',
        'aberto' => 'aberta',
    ];


    /** @return array{id:int, slug:string, name:string, unknown:bool} */
    public function map(?string $jiraStatus): array
    {
        $key = Text::fold($jiraStatus);
        $slug = self::MAP[$key] ?? null;
        $unknown = false;

        if ($slug === null) {
            // Aceita também o nome de um status do painel (ex.: "Em triagem", "Concluída").
            $slug = collect($this->statuses())->first(fn (Status $s) => Text::fold($s->name) === $key)?->slug;
        }

        if ($slug === null) {
            $slug = self::DEFAULT_SLUG;
            // Status vazio não é "desconhecido": cai em Aberta silenciosamente.
            $unknown = $key !== '';
        }

        $status = $this->statuses()[$slug];

        return ['id' => $status->id, 'slug' => $slug, 'name' => $status->name, 'unknown' => $unknown];
    }

    /** @return array<string, Status> */
    private function statuses(): array
    {
        return $this->statuses ??= Status::query()->get()->keyBy('slug')->all();
    }

    private ?array $statuses = null;
}
